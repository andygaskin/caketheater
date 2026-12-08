<?php

declare(strict_types=1);

require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_json.php';

try {
    $db = ct_db();
    $rows = $db->execute_query("
        SELECT c.slug, c.title, (
            SELECT ci.filename
            FROM cake_images ci
            WHERE ci.cake_id = c.ID AND ci.active = 1 AND ci.filename <> ''
            ORDER BY (ci.ID = c.cover_image_id) DESC, ci.sort_order ASC, ci.ID ASC
            LIMIT 1
        ) AS cover_filename
        FROM (
            SELECT cake_id, SUM(view_count) AS view_count
            FROM cake_views_daily
            WHERE view_date BETWEEN DATE_SUB(UTC_DATE(), INTERVAL 27 DAY) AND UTC_DATE()
            GROUP BY cake_id
            HAVING SUM(view_count) > 0
        ) AS ranked
        JOIN cakes c ON c.ID = ranked.cake_id AND c.active = 1
        JOIN accounts a ON a.ID = c.user_id AND a.active = 1
        ORDER BY ranked.view_count DESC, c.ID ASC
        LIMIT 10
    ")->fetch_all(MYSQLI_ASSOC);

    ct_json(['cakes' => $rows]);
} catch (mysqli_sql_exception $e) {
    ct_json(['error' => 'Unable to load popular cakes.'], 500);
}
