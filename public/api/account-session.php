<?php
declare(strict_types=1);

require_once __DIR__ . '/_json.php';
require_once __DIR__ . '/_account-session.php';

header('Cache-Control: no-store');

// The first login flow is for local development with the loopback PHP server.
if (!ct_account_login_enabled()) {
    ct_json(['error' => 'Account login is coming soon.'], 503);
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

function ct_register_account(mysqli $db, string $username, string $password, mixed $email): int
{
    $email = is_string($email) ? trim($email) : '';
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        ct_json(['error' => 'Enter a valid email address up to 254 characters.'], 400);
    }
    if (!preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_-]{2,29}\z/', $username)) {
        ct_json(['error' => 'Use 3–30 letters, numbers, underscores or hyphens. Start with a letter or number.'], 400);
    }
    if (strtolower($username) === 'anonymous') {
        ct_json(['error' => 'Anonymous is reserved for guest comments. Choose another username.'], 400);
    }
    if (!preg_match('/\A.{12,128}\z/us', $password)) {
        ct_json(['error' => 'Use 12–128 characters for your password.'], 400);
    }

    // Legacy columns are required even when a new baker has no profile yet.
    try {
        $db->execute_query(
            "INSERT INTO accounts
                (email, username, display_name, slug, password, country, description, specialization,
                 salt, website, twitter, passcode, IP, creation_date, last_processed,
                 notify_mailinglist, notify_comments)
             VALUES (?, ?, ?, ?, ?, '', '', '', '', '', '', '', '', UTC_TIMESTAMP(),
                     UTC_TIMESTAMP(), 0, 0)",
            [$email, $username, $username, strtolower($username), password_hash($password, PASSWORD_ARGON2ID)]
        );
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() !== 1062) {
            throw $error;
        }
        ct_json(['error' => 'That username or email is already in use. Try another or log in.'], 409);
    }
    return (int)$db->insert_id;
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
            $action = $input['action'] ?? '';
            if (!in_array($action, ['login', 'signup'], true) || !is_string($username) || !is_string($password)) {
                ct_json(['error' => 'Enter your username and password.'], 400);
            }
            $username = trim($username);
            if ($username === '' || $password === '' || strlen($username) > 100 || strlen($password) > 1024) {
                ct_json(['error' => 'Enter a valid username and password.'], 400);
            }

            require_once __DIR__ . '/_db.php';
            $db = ct_db();
            if ($action === 'signup') {
                if (isset($_SESSION['account_id'])) {
                    ct_json(['error' => 'Log out before creating another account.'], 409);
                }
            } else {
                $account = $db->execute_query(
                    'SELECT ID, password FROM accounts WHERE username = ? AND active = 1',
                    [$username]
                )->fetch_assoc();
                if ($account === null || !str_starts_with($account['password'], '$argon2id$') ||
                    !password_verify($password, $account['password'])) {
                    ct_json(['error' => 'The username or password is incorrect.'], 401);
                }
                $id = (int)$account['ID'];
            }
            if (!session_regenerate_id(true)) {
                throw new RuntimeException('Unable to renew the account session.');
            }
            $db->begin_transaction();
            try {
                if ($action === 'signup') {
                    $id = ct_register_account($db, $username, $password, $input['email'] ?? null);
                }
                // Claim the daily coin and mark the day in one write, even across devices.
                $db->execute_query(
                    'UPDATE accounts SET coins = coins + 1, last_login = UTC_TIMESTAMP()
                     WHERE ID = ? AND active = 1 AND (last_login IS NULL OR last_login < UTC_DATE())',
                    [$id]
                );
                $awarded = $db->affected_rows === 1;
                if (!$awarded) {
                    $db->execute_query(
                        'UPDATE accounts SET last_login = UTC_TIMESTAMP()
                         WHERE ID = ? AND active = 1 AND last_login >= UTC_DATE()',
                        [$id]
                    );
                }
                $details = ct_account_details($db, $id);
                if ($details === null) {
                    $db->rollback();
                    ct_json(['error' => 'The username or password is incorrect.'], 401);
                }
                $db->commit();
            } catch (Throwable $error) {
                $db->rollback();
                throw $error;
            }
            $_SESSION = [
                'account_id' => $id,
                'expires_at' => time() + CT_ACCOUNT_SESSION_LIFETIME,
            ];
            ct_json(ct_account_payload($details) + ['dailyCoinAwarded' => $awarded]);

        default:
            header('Allow: GET, POST');
            ct_json(['error' => 'Method not allowed.'], 405);
    }
} catch (Throwable $error) {
    error_log('Cake Theater account session failed: ' . get_class($error) . ' (' . $error->getCode() . ')');
    ct_json(['error' => 'Account login is temporarily unavailable.'], 500);
}
