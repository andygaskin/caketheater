<?php

declare(strict_types=1);

require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_json.php';
require_once __DIR__ . '/_website.php';
require_once __DIR__ . '/_account-session.php';

$slug = $_GET['slug'] ?? '';
if (!is_string($slug) || !preg_match('/\A[^\/\p{C}]{1,50}\z/u', $slug)) {
    ct_json(['profile' => null, 'error' => 'Baker not found.'], 404);
}

try {
    $db = ct_db();
    $viewerId = ct_cake_viewer_id($db);
    $account = $db->execute_query("
        SELECT ID, slug, display_name, account_type, country,
               IF(directory_enabled = 1, organization, NULL) AS organization,
               description, specialization, website
        FROM accounts
        WHERE slug = ? AND active = 1
    ", [$slug])->fetch_assoc();

    if (!$account) {
        ct_json(['profile' => null, 'error' => 'Baker not found.'], 404);
    }

    $cakes = $db->execute_query("
        SELECT c.slug, c.title, c.active, (
            SELECT ci.filename
            FROM cake_images ci
            WHERE ci.cake_id = c.ID AND ci.active = 1 AND ci.filename <> ''
            ORDER BY (ci.ID = c.cover_image_id) DESC, ci.sort_order ASC, ci.ID ASC
            LIMIT 1
        ) AS cover_filename
        FROM cakes c
        WHERE c.user_id = ? AND (c.active = 1 OR (c.active = 0 AND c.user_id = ?))
        ORDER BY c.created_at DESC, c.ID DESC
    ", [(int)$account['ID'], $viewerId])->fetch_all(MYSQLI_ASSOC);
    foreach ($cakes as $index => $cake) {
        $cakes[$index]['active'] = (bool)$cake['active'];
    }

    $account['premium'] = (int)$account['account_type'] === 1;
    $account['website'] = $account['premium'] ? ct_website_url((string)$account['website']) : null;
    unset($account['ID'], $account['account_type']);
    $account['description'] ??= '';
    $account['specialization'] ??= '';
    ct_json(['profile' => $account, 'cakes' => $cakes]);
} catch (mysqli_sql_exception $e) {
    ct_json(['profile' => null, 'error' => 'Unable to load this profile.'], 500);
}
