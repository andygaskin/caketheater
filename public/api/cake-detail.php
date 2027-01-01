<?php

declare(strict_types=1);

require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_json.php';
require_once __DIR__ . '/_cake-categories.php';
require_once __DIR__ . '/_account-session.php';

try {
    $db = ct_db();
    $viewerId = ct_cake_viewer_id($db);
    $admin = ct_is_admin($db, $viewerId);

    // Validate/normalize slug input
    $slug = isset($_GET['slug']) ? trim((string)$_GET['slug']) : '';
    if ($slug === '' || strlen($slug) > 255) {
        ct_json(['cake' => null, 'error' => 'Missing or invalid slug.'], 400);
        exit;
    }

    //  returns 1 row per image (or a single row with NULL image fields if none)
    // Cover image is forced to be first via ORDER BY expression.
    $sql = "
        SELECT
            c.ID                AS cake_id,
            c.active            AS cake_active,
            c.slug              AS cake_slug,
            c.title             AS cake_title,
            c.description       AS cake_description,
            c.ct_summary        AS cake_summary,
            c.created_at        AS cake_created_at,
            c.cover_image_id    AS cake_cover_image_id,

            a.ID                AS baker_id,
            a.display_name      AS baker_display_name,
            a.account_type      AS baker_account_type,
            a.country           AS baker_country,
            a.username          AS baker_username,
            a.slug              AS baker_slug,

            ci.ID               AS image_id,
            ci.filename         AS image_filename,
            ci.description      AS image_description,
            ci.sort_order       AS image_sort_order
        FROM cakes c
        JOIN accounts a
            ON a.ID = c.user_id
        LEFT JOIN cake_images ci
            ON ci.cake_id = c.ID
           AND ci.active = ?
        WHERE c.slug = ?
          AND (c.active = 1 OR (c.active = 0 AND (c.user_id = ? OR ? = 1)))
          AND a.active = ?
        ORDER BY
            (ci.ID = c.cover_image_id) DESC,
            ci.sort_order ASC,
            ci.ID ASC
        LIMIT 500
    ";

    $active = 1;
    $result = $db->execute_query($sql, [$active, $slug, $viewerId, (int)$admin, $active]);
    $rows = $result->fetch_all(MYSQLI_ASSOC);

    if (!$rows) {
        ct_json(['cake' => null, 'error' => 'Cake not found.'], 404);
        exit;
    }

    // Base cake/baker details come from first row
    $first = $rows[0];
    $bakerId = (int)$first['baker_id'];
    $cakeCount = $db->execute_query(
        "SELECT COUNT(*) FROM cakes WHERE user_id = ? AND active = 1",
        [$bakerId]
    )->fetch_row()[0];
    $badges = $db->execute_query("
        SELECT ab.ID AS id, b.title AS name
        FROM accounts_badges ab
        JOIN badges b ON b.ID = ab.badge_id
        WHERE ab.account_id = ? AND ab.active = 'Y'
        ORDER BY ab.award_date, ab.ID
    ", [$bakerId])->fetch_all(MYSQLI_ASSOC);

    //normalize
    $cake = [
        'id' => (int)$first['cake_id'],
        'active' => (bool)$first['cake_active'],
        'slug' => (string)$first['cake_slug'],
        'title' => (string)$first['cake_title'],
        'description' => $first['cake_description'] !== null ? (string)$first['cake_description'] : '',
        'ct_summary' => (string)($first['cake_summary'] ?? ''),
        'created_at' => (string)$first['cake_created_at'],
        'cover_image_id' => (int)$first['cake_cover_image_id'],
        'baker' => [
            'display_name' => (string)$first['baker_display_name'],
            'premium' => (int)$first['baker_account_type'] === 1,
            'country' => (string)$first['baker_country'],
            'username' => (string)$first['baker_username'],
            'slug' => (string)$first['baker_slug'],
            'cake_count' => (int)$cakeCount,
            'badges' => $badges,
        ],
        'images' => [],
        'categories' => [],
    ];

    // Collect images 
    foreach ($rows as $r) {
        if ($r['image_id'] === null) {
            continue; // cake exists but has no active images
        }


        $cake['images'][] = [
            'id' => (int)$r['image_id'],
            'filename' => (string)$r['image_filename'],
            'description' => $r['image_description'] !== null ? (string)$r['image_description'] : '',
            'sort_order' => (int)$r['image_sort_order'],
            'is_cover' => ((int)$r['image_id'] === (int)$cake['cover_image_id']),
        ];
    }


    $cake['categories'] = ct_cake_categories($db, $cake['id']);
    if ($admin) {
        require_once __DIR__ . '/_featured.php';
        $cake['featured'] = ct_on_homepage($db, $cake['id']);
    }

    $sqlComments = "
        SELECT cm.ID AS comment_id, cm.comment_text, cm.created_at AS comment_created_at,
               COALESCE(a.display_name, 'Anonymous') AS author_name,
               a.slug AS account_slug
        FROM comments cm
        LEFT JOIN accounts a ON a.ID = cm.account_id AND a.active = 1
        WHERE cm.cake_id = ? AND cm.active = 1
        ORDER BY cm.created_at ASC, cm.ID ASC
    ";
    $commentRows = $db->execute_query($sqlComments, [$cake['id']])
        ->fetch_all(MYSQLI_ASSOC);

    $cake['comments'] = array_map(static fn(array $row) => [
        'id' => (int)$row['comment_id'],
        'body' => (string)$row['comment_text'],
        'created_at' => (string)$row['comment_created_at'],
        'author' => [
            'display_name' => (string)$row['author_name'],
            'slug' => $row['account_slug'] !== null ? (string)$row['account_slug'] : null,
        ],
    ], $commentRows);

    ct_json(['cake' => $cake]);
} catch (mysqli_sql_exception $e) {
    ct_json(['cake' => null, 'error' => 'Unable to load cake.'], 500);
}
