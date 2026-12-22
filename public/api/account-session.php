<?php
declare(strict_types=1);

require_once __DIR__ . '/_json.php';

const CT_ACCOUNT_SESSION = 'ct_account_session';
const CT_ACCOUNT_SESSION_LIFETIME = 8 * 60 * 60;

header('Cache-Control: no-store');

// The first login flow is for local development with the loopback PHP server.
if (PHP_SAPI !== 'cli-server' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    ct_json(['error' => 'Account login is coming soon.'], 503);
}

function ct_account_start_session(): void
{
    $sessionDirectory = dirname(__DIR__, 2) . '/.data/account-sessions';
    if (!is_dir($sessionDirectory) && !mkdir($sessionDirectory, 0700, true) && !is_dir($sessionDirectory)) {
        throw new RuntimeException('Unable to create the account session directory.');
    }
    session_name(CT_ACCOUNT_SESSION);
    if (!session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'save_path' => $sessionDirectory,
        'gc_maxlifetime' => CT_ACCOUNT_SESSION_LIFETIME,
        'cookie_path' => '/api/',
        'cookie_secure' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ])) {
        throw new RuntimeException('Unable to open the account session.');
    }
}

function ct_account_end_session(): void
{
    $_SESSION = [];
    if (!session_destroy()) {
        throw new RuntimeException('Unable to destroy the account session.');
    }
    setcookie(CT_ACCOUNT_SESSION, '', [
        'expires' => 1,
        'path' => '/api/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function ct_account_details(mysqli $db, int $id): ?array
{
    $row = $db->execute_query(
        'SELECT username, slug, display_name, coins, country, organization, description, specialization
         FROM accounts WHERE ID = ? AND active = 1',
        [$id]
    )->fetch_assoc();
    if (!$row) {
        return null;
    }

    // The local login database can contain just the accounts table.
    $badges = null;
    try {
        $badges = (int)$db->execute_query(
            "SELECT COUNT(*) FROM accounts_badges WHERE account_id = ? AND active = 'Y'",
            [$id]
        )->fetch_row()[0];
    } catch (mysqli_sql_exception $error) {
        if (!in_array($error->getCode(), [1142, 1146], true)) {
            throw $error;
        }
    }

    return [
        'username' => $row['username'],
        'slug' => $row['slug'],
        'displayName' => $row['display_name'],
        'coins' => (int)$row['coins'],
        'badges' => $badges,
        'country' => $row['country'],
        'organization' => $row['organization'],
        'description' => $row['description'],
        'specialization' => $row['specialization'],
    ];
}

function ct_account_payload(?array $account): array
{
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    return [
        'account' => $account,
        'csrfToken' => $_SESSION['csrf_token'],
    ];
}

try {
    switch ($_SERVER['REQUEST_METHOD'] ?? '') {
        case 'GET':
            ct_account_start_session();
            $account = null;
            if (isset($_SESSION['account_id'])) {
                if (($_SESSION['expires_at'] ?? 0) > time()) {
                    require_once __DIR__ . '/_db.php';
                    $account = ct_account_details(ct_db(), $_SESSION['account_id']);
                }
                if ($account === null) {
                    $_SESSION = [];
                }
            }
            ct_json(ct_account_payload($account));

        case 'POST':
            $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
            if ($contentType !== 'application/json') {
                ct_json(['error' => 'Expected a JSON request.'], 415);
            }

            ct_account_start_session();
            if (!isset($_SESSION['csrf_token']) ||
                !hash_equals($_SESSION['csrf_token'], $_SERVER['HTTP_X_CT_CSRF_TOKEN'] ?? '')) {
                ct_json(['error' => 'Refresh the page and try again.'], 403);
            }

            $body = (string)file_get_contents('php://input', false, null, 0, 8193);
            if (strlen($body) > 8192) {
                ct_json(['error' => 'Request is too large.'], 413);
            }
            $input = json_decode($body, true);
            if (($input['action'] ?? '') === 'logout') {
                ct_account_end_session();
                ct_json(['account' => null]);
            }

            $username = $input['username'] ?? null;
            $password = $input['password'] ?? null;
            if (($input['action'] ?? '') !== 'login' || !is_string($username) || !is_string($password)) {
                ct_json(['error' => 'Enter your username and password.'], 400);
            }
            $username = trim($username);
            if ($username === '' || $password === '' || strlen($username) > 100 || strlen($password) > 1024) {
                ct_json(['error' => 'Enter a valid username and password.'], 400);
            }

            require_once __DIR__ . '/_db.php';
            $db = ct_db();
            $account = $db->execute_query(
                'SELECT ID, password FROM accounts WHERE username = ? AND active = 1',
                [$username]
            )->fetch_assoc();
            if ($account === null || !str_starts_with($account['password'], '$argon2id$') ||
                !password_verify($password, $account['password'])) {
                ct_json(['error' => 'The username or password is incorrect.'], 401);
            }
            $details = ct_account_details($db, (int)$account['ID']);
            if ($details === null) {
                ct_json(['error' => 'The username or password is incorrect.'], 401);
            }
            if (!session_regenerate_id(true)) {
                throw new RuntimeException('Unable to renew the account session.');
            }
            $db->execute_query(
                'UPDATE accounts SET last_login = UTC_TIMESTAMP() WHERE ID = ? AND active = 1',
                [(int)$account['ID']]
            );
            $_SESSION = [
                'account_id' => (int)$account['ID'],
                'expires_at' => time() + CT_ACCOUNT_SESSION_LIFETIME,
            ];
            ct_json(ct_account_payload($details));

        default:
            header('Allow: GET, POST');
            ct_json(['error' => 'Method not allowed.'], 405);
    }
} catch (Throwable $error) {
    error_log('Cake Theater account session failed: ' . get_class($error) . ' (' . $error->getCode() . ')');
    ct_json(['error' => 'Account login is temporarily unavailable.'], 500);
}
