<?php
declare(strict_types=1);

require_once __DIR__ . '/_json.php';
require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_account-session.php';

header('Cache-Control: private, no-store');

// Guests and members share the same 30 writes per IP per clock minute.
function ct_limit_reactions(mysqli $db): void
{
    $now = time();
    $start = $now - $now % 60;
    $hash = hash('sha256', $start . ':' . $_SERVER['REMOTE_ADDR']);

    // Hold the row lock through the read so concurrent requests get distinct counts.
    $db->begin_transaction();
    try {
        $db->execute_query(
            'INSERT INTO cake_reaction_limits (minute_start, address_hash, request_count)
             VALUES (?, UNHEX(?), 1)
             ON DUPLICATE KEY UPDATE request_count = LEAST(request_count + 1, 31)',
            [$start, $hash]
        );
        $count = (int)$db->execute_query(
            'SELECT request_count FROM cake_reaction_limits WHERE minute_start = ? AND address_hash = UNHEX(?)',
            [$start, $hash]
        )->fetch_row()[0];
        $db->commit();
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }

    if ($count > 30) {
        header('Retry-After: ' . max(1, $start + 60 - time()));
        ct_json(['error' => 'Please wait a minute before reacting again.'], 429);
    }
    if ($count === 1) {
        // Bounded cleanup on traffic, leaving the previous minute for in-flight requests.
        $db->execute_query('DELETE FROM cake_reaction_limits WHERE minute_start < ? LIMIT 100', [$start - 60]);
    }
}

function ct_reaction_member(mysqli $db): ?int
{
    if (!ct_account_login_enabled() || !isset($_COOKIE[CT_ACCOUNT_SESSION])) {
        return null;
    }
    ct_account_start_session();
    $id = ($_SESSION['expires_at'] ?? 0) > time() ? ($_SESSION['account_id'] ?? null) : null;
    session_write_close();
    if (!$id || !$db->execute_query('SELECT ID FROM accounts WHERE ID = ? AND active = 1', [$id])->num_rows) {
        return null;
    }
    return (int)$id;
}

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if (!in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        ct_json(['error' => 'Method not allowed.'], 405);
    }
    $cakeId = filter_var($_GET['cake_id'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]);
    if (!$cakeId) {
        ct_json(['error' => 'Invalid cake.'], 400);
    }
    $db = ct_db();
    if ($method === 'POST') {
        if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin' ||
            ($_SERVER['HTTP_X_CT_REACTION'] ?? '') !== '1' ||
            strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
            ct_json(['error' => 'Invalid reaction request.'], 403);
        }
        ct_limit_reactions($db);
        $body = file_get_contents('php://input', false, null, 0, 1025);
        $input = strlen($body) <= 1024 ? json_decode($body, true) : null;
        if (!is_array($input) || !array_key_exists('reactionId', $input) ||
            ($input['reactionId'] !== null && !is_int($input['reactionId']))) {
            ct_json(['error' => 'Invalid reaction.'], 400);
        }
    }

    if (!$db->execute_query(
        'SELECT c.ID FROM cakes c JOIN accounts a ON a.ID = c.user_id
         WHERE c.ID = ? AND c.active = 1 AND a.active = 1', [$cakeId]
    )->num_rows) {
        ct_json(['error' => 'Cake not found.'], 404);
    }
    $member = ct_reaction_member($db);
    $allowed = $member !== null || getenv('CT_GUEST_REACTIONS') !== '0';
    $cookie = $_COOKIE['ct_visitor'] ?? '';
    $token = !$member && is_string($cookie) && preg_match('/^[a-f0-9]{64}$/D', $cookie)
        ? hash('sha256', $cookie) : null;

    if ($method === 'POST') {
        if (!$allowed) {
            ct_json(['error' => 'Guest reactions are disabled.'], 403);
        }
        if (($input['member'] ?? null) !== ($member !== null)) {
            ct_json(['error' => 'Your login changed. Refresh the page before reacting.'], 409);
        }
        $reaction = $input['reactionId'];
        if ($reaction === null) {
            $db->execute_query(
                'DELETE FROM cake_reactions WHERE cake_id = ? AND (account_id = ? OR visitor_token = UNHEX(?))',
                [$cakeId, $member, $token]
            );
        } else {
            if (!$db->execute_query('SELECT ID FROM reaction_types WHERE ID = ? AND active = 1', [$reaction])->num_rows) {
                ct_json(['error' => 'Unknown reaction.'], 400);
            }
            $newGuest = !$member && !$token;
            if ($newGuest) {
                $cookie = bin2hex(random_bytes(32));
                $token = hash('sha256', $cookie);
            }
            $db->execute_query(
                'INSERT INTO cake_reactions (cake_id, reaction_id, account_id, visitor_token)
                 VALUES (?, ?, ?, UNHEX(?)) ON DUPLICATE KEY UPDATE reaction_id = ?',
                [$cakeId, $reaction, $member, $token, $reaction]
            );
            if ($newGuest) {
                setcookie('ct_visitor', $cookie, [
                    'expires' => time() + 365 * 86400, 'path' => '/api/',
                    'secure' => true, 'httponly' => true, 'samesite' => 'Lax',
                ]);
            }
        }
    }

    $rows = $db->execute_query(
        'SELECT t.ID, t.emoji, t.label, COUNT(r.ID) AS total,
                MAX(r.account_id = ? OR r.visitor_token = UNHEX(?)) AS selected
         FROM reaction_types t
         LEFT JOIN cake_reactions r ON r.reaction_id = t.ID AND r.cake_id = ?
         WHERE t.active = 1 GROUP BY t.ID ORDER BY t.sort_order, t.ID',
        [$member, $token, $cakeId]
    );
    $reactions = [];
    foreach ($rows as $row) {
        $reactions[] = [
            'id' => (int)$row['ID'], 'emoji' => $row['emoji'], 'label' => $row['label'],
            'count' => (int)$row['total'], 'selected' => (bool)$row['selected'],
        ];
    }
    ct_json(['member' => $member !== null, 'canReact' => $allowed, 'reactions' => $reactions]);
} catch (Throwable $error) {
    error_log('Cake Theater reactions failed: ' . get_class($error) . ' (' . $error->getCode() . ')');
    ct_json(['error' => 'Reactions are temporarily unavailable.'], 500);
}
