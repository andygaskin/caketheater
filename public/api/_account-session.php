<?php
declare(strict_types=1);

const CT_ACCOUNT_SESSION = 'ct_account_session';
const CT_ACCOUNT_SESSION_LIFETIME = 8 * 60 * 60;

function ct_local_accounts(): bool
{
    return PHP_SAPI === 'cli-server' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

function ct_account_login_enabled(): bool
{
    return ct_local_accounts() || in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['on', '1'], true);
}

// Public reads must never create a guest session or cache an owner's hidden cakes.
function ct_cake_viewer_id(mysqli $db): ?int
{
    if (!ct_account_login_enabled()) {
        return null;
    }
    header('Cache-Control: private, no-store');
    if (!isset($_COOKIE[CT_ACCOUNT_SESSION])) {
        return null;
    }
    ct_account_start_session();
    $id = ($_SESSION['expires_at'] ?? 0) > time() ? ($_SESSION['account_id'] ?? null) : null;
    session_write_close();
    return ct_local_accounts() || ct_is_admin($db, $id) ? $id : null;
}

function ct_is_admin(mysqli $db, ?int $id): bool
{
    return $id !== null && (bool)$db->execute_query(
        "SELECT 1 FROM accounts WHERE ID = ? AND active = 1 AND role = 'admin'", [$id]
    )->fetch_row();
}

// Lock the IP bucket first, then the admin bucket, before password verification.
function ct_limit_admin_login(mysqli $db, ?int $accountId): void
{
    $keys = ['ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown')];
    if ($accountId !== null) {
        $keys[] = 'account:' . $accountId;
    }
    $db->begin_transaction();
    try {
        foreach ($keys as $key) {
            $hash = hash('sha256', $key);
            $db->execute_query(
                'INSERT INTO account_login_limits (bucket_hash, attempts, last_attempt)
                 VALUES (UNHEX(?), JSON_ARRAY(), UNIX_TIMESTAMP())
                 ON DUPLICATE KEY UPDATE last_attempt = last_attempt', [$hash]
            );
            $raw = $db->execute_query(
                'SELECT attempts FROM account_login_limits WHERE bucket_hash = UNHEX(?) FOR UPDATE',
                [$hash]
            )->fetch_row()[0];
            $now = time();
            $times = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
            $times = array_values(array_filter($times, static fn($t) => $t > $now - 900));
            if (count($times) >= 10) {
                $db->rollback();
                header('Retry-After: ' . ($times[0] + 900 - $now));
                ct_json(['error' => 'Too many login attempts. Try again in 15 minutes.'], 429);
            }
            $times[] = $now;
            $db->execute_query(
                'UPDATE account_login_limits SET attempts = ?, last_attempt = ? WHERE bucket_hash = UNHEX(?)',
                [json_encode($times, JSON_THROW_ON_ERROR), $now, $hash]
            );
        }
        $db->commit();
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
    $db->execute_query('DELETE FROM account_login_limits WHERE last_attempt <= ? LIMIT 100', [time() - 900]);
}

function ct_account_start_session(): void
{
    session_name(CT_ACCOUNT_SESSION);
    if (!session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'gc_maxlifetime' => CT_ACCOUNT_SESSION_LIFETIME,
        'cookie_path' => '/api/',
        'cookie_secure' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ])) {
        throw new RuntimeException('Unable to open the account session.');
    }
}
