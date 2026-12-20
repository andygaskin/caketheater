<?php

declare(strict_types=1);

require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_json.php';

$username = $_GET['username'] ?? '';
if (!is_string($username) || !preg_match('/\A[^\/\p{C}]{1,25}\z/u', $username)) {
    ct_json(['profile' => null, 'error' => 'Baker not found.'], 404);
}

try {
    $db = ct_db();
    $account = $db->execute_query("
        SELECT ID, username, display_name, country, organization, description, specialization
        FROM accounts
        WHERE username = ? AND active = 1
    ", [$username])->fetch_assoc();

    if (!$account) {
        ct_json(['profile' => null, 'error' => 'Baker not found.'], 404);
    }

    // The local database can serve profiles before cakes and images are imported.
    $localDevelopment = PHP_SAPI === 'cli-server'
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    $cakes = $localDevelopment ? [] : $db->execute_query("
        SELECT c.slug, c.title, (
            SELECT ci.filename
            FROM cake_images ci
            WHERE ci.cake_id = c.ID AND ci.active = 1 AND ci.filename <> ''
            ORDER BY (ci.ID = c.cover_image_id) DESC, ci.sort_order ASC, ci.ID ASC
            LIMIT 1
        ) AS cover_filename
        FROM cakes c
        WHERE c.user_id = ? AND c.active = 1
        ORDER BY c.created_at DESC, c.ID DESC
    ", [(int)$account['ID']])->fetch_all(MYSQLI_ASSOC);

    unset($account['ID']);
    $account['description'] ??= '';
    $account['specialization'] ??= '';
    ct_json(['profile' => $account, 'cakes' => $cakes]);
} catch (mysqli_sql_exception $e) {
    ct_json(['profile' => null, 'error' => 'Unable to load this profile.'], 500);
}
