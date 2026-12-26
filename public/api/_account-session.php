<?php
declare(strict_types=1);

const CT_ACCOUNT_SESSION = 'ct_account_session';
const CT_ACCOUNT_SESSION_LIFETIME = 8 * 60 * 60;

function ct_account_login_enabled(): bool
{
    return PHP_SAPI === 'cli-server' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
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
