<?php

declare(strict_types=1);

require_once __DIR__ . '/_json.php';

header('Cache-Control: no-store');

require_once __DIR__ . '/_summary-generator.php';
[$secrets, $hasSecretsFile] = ct_summary_config();

$passphrase = ct_summary_secret('CT_SUMMARY_ADMIN_SECRET', $secrets);
if ($passphrase === '') {
    $error = $hasSecretsFile
        ? 'Summary admin is disabled. CT_SUMMARY_ADMIN_SECRET is empty or missing.'
        : 'Summary admin is disabled. PHP could not find the summary secrets file.';
    ct_json(['error' => $error], 404);
}

const CT_SUMMARY_SESSION = 'ct_summary_admin';
const CT_SUMMARY_SESSION_TTL = 3600;

function ct_summary_start_session(): void
{
    session_name(CT_SUMMARY_SESSION);
    if (!session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_path' => '/api/cake-summary.php',
        'cookie_secure' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
    ])) {
        ct_json(['error' => 'Unable to start the summary admin session.'], 500);
    }
}

function ct_summary_is_admin(string $secretHash): bool
{
    if (!isset($_COOKIE[CT_SUMMARY_SESSION])) {
        return false;
    }

    ct_summary_start_session();
    $allowed = ($_SESSION['expires_at'] ?? 0) > time()
        && hash_equals($secretHash, $_SESSION['secret_hash'] ?? '');
    session_write_close();
    return $allowed;
}

function ct_summary_save(mysqli $db, array $cake, string $summary): bool
{
    if ($summary === $cake['ct_summary']) {
        return true;
    }
    // Compare the original values so a concurrent edit or save wins.
    $db->execute_query("
        UPDATE cakes c
        JOIN accounts a ON a.ID = c.user_id AND a.active = 1
        SET c.ct_summary = ?
        WHERE c.ID = ? AND c.active = 1
          AND BINARY c.description <=> BINARY ?
          AND BINARY c.ct_summary <=> BINARY ?
    ", [$summary, (int)$cake['id'], $cake['description'], $cake['ct_summary']]);
    return $db->affected_rows === 1;
}

$secretHash = hash('sha256', $passphrase);
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    ct_json(['authorized' => ct_summary_is_admin($secretHash)]);
}
if ($method !== 'POST') {
    header('Allow: GET, POST');
    ct_json(['error' => 'Method not allowed.'], 405);
}

// Browsers must preflight cross-origin requests bearing this header.
if (($_SERVER['HTTP_X_CT_SUMMARY_ADMIN'] ?? '') !== '1'
    || strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json'
) {
    ct_json(['error' => 'Invalid summary admin request.'], 403);
}

$body = file_get_contents('php://input', false, null, 0, 8193);
if ($body === false || strlen($body) > 8192) {
    ct_json(['error' => 'Invalid request size.'], 400);
}
$input = json_decode($body, true);
if (!is_array($input)) {
    ct_json(['error' => 'Invalid JSON request.'], 400);
}

$action = $input['action'] ?? '';
if ($action === 'login') {
    $submitted = $input['passphrase'] ?? null;
    if (!is_string($submitted) || !hash_equals($secretHash, hash('sha256', $submitted))) {
        ct_json(['error' => 'Incorrect admin passphrase.'], 401);
    }

    ct_summary_start_session();
    if (!session_regenerate_id(true)) {
        ct_json(['error' => 'Unable to create the summary admin session.'], 500);
    }
    $_SESSION = ['expires_at' => time() + CT_SUMMARY_SESSION_TTL, 'secret_hash' => $secretHash];
    session_write_close();
    ct_json(['authorized' => true]);
}

if (!ct_summary_is_admin($secretHash)) {
    ct_json(['error' => 'Log in to use the summary tools.'], 401);
}
if ($action === 'logout') {
    ct_summary_start_session();
    $_SESSION = [];
    session_destroy();
    setcookie(CT_SUMMARY_SESSION, '', [
        'expires' => time() - 3600,
        'path' => '/api/cake-summary.php',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    ct_json(['authorized' => false]);
}
if (!is_string($action) || !str_starts_with($action, 'batch_')) {
    ct_json(['error' => 'Unknown summary action.'], 400);
}

try {
    require_once __DIR__ . '/_db.php';
    require_once __DIR__ . '/_cake-categories.php';
    require_once __DIR__ . '/_summary-batches.php';

    ct_summary_batch_action(ct_db(), $action, $input, ct_summary_secret('OPENAI_API_KEY', $secrets));
} catch (Throwable $e) {
    error_log('Cake Theater summary failed (' . get_class($e) . ', code ' . $e->getCode() . ').');
    ct_json(['error' => 'Unable to complete the summary request.'], 500);
}
