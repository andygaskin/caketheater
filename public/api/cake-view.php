<?php

declare(strict_types=1);

require_once __DIR__ . '/_json.php';

const CT_CAKE_VIEW_SESSION_TTL = 1800;

header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    ct_json(['error' => 'Method not allowed.'], 405);
}

$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
if ($contentType !== 'application/json') {
    ct_json(['error' => 'Expected a JSON request.'], 415);
}

try {
    $body = json_decode(file_get_contents('php://input'), true, 16, JSON_THROW_ON_ERROR);
} catch (JsonException $e) {
    ct_json(['error' => 'Invalid JSON request.'], 400);
}

$cakeId = $body['cake_id'] ?? null;
if (!is_int($cakeId) || $cakeId < 1 || $cakeId > 4294967295) {
    ct_json(['error' => 'Invalid cake ID.'], 400);
}

require_once __DIR__ . '/_db.php';

function ct_record_cake_view(mysqli $db, int $cakeId, string $token, int $expiresAt, int $now): bool
{
    $db->begin_transaction();
    try {
        try {
            $db->execute_query(
                'INSERT INTO cake_view_sessions (cake_id, session_token, expires_at) VALUES (?, ?, ?)',
                [$cakeId, $token, gmdate('Y-m-d H:i:s', $expiresAt)],
            );
        } catch (mysqli_sql_exception $e) {
            // The primary key is the only unique constraint on a session record.
            if ($e->getCode() !== 1062) {
                throw $e;
            }
            $db->rollback();
            return true;
        }

        $db->execute_query(
            'UPDATE cakes c
             JOIN accounts a ON a.ID = c.user_id AND a.active = 1
             SET c.views = c.views + 1
             WHERE c.ID = ? AND c.active = 1',
            [$cakeId],
        );
        if ($db->affected_rows === 0) {
            $db->rollback();
            return false;
        }

        $db->execute_query(
            'INSERT INTO cake_views_daily (cake_id, view_date, view_count) VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE view_count = view_count + 1',
            [$cakeId, gmdate('Y-m-d', $now)],
        );
        $db->commit();
        return true;
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

try {
    session_name('ct_cake_views');
    if (!session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_path' => '/api/cake-view.php',
        'cookie_secure' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
        'cache_limiter' => '',
        'gc_maxlifetime' => CT_CAKE_VIEW_SESSION_TTL,
    ])) {
        ct_json(['error' => 'Unable to record cake view.'], 500);
    }

    $now = time();
    if (($_SESSION['expires_at'] ?? 0) <= $now) {
        $_SESSION['token'] = bin2hex(random_bytes(16));
        $_SESSION['expires_at'] = $now + CT_CAKE_VIEW_SESSION_TTL;
    }
    $token = $_SESSION['token'];
    $expiresAt = $_SESSION['expires_at'];
    if (!session_write_close()) {
        ct_json(['error' => 'Unable to record cake view.'], 500);
    }

    if (!ct_record_cake_view(ct_db(), $cakeId, $token, $expiresAt, $now)) {
        ct_json(['error' => 'Cake not found.'], 404);
    }
    http_response_code(204);
} catch (Throwable $e) {
    error_log('Cake Theater could not record a cake view. Error code: ' . $e->getCode());
    ct_json(['error' => 'Unable to record cake view.'], 500);
}
