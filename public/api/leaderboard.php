<?php

declare(strict_types=1);

require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_json.php';

try {
    $db = ct_db();
    $rows = $db->execute_query("
        SELECT ranked.username, ranked.slug, ranked.display_name, ranked.city, ranked.state,
               ranked.country, ranked.score,
               (
                   SELECT COUNT(*)
                   FROM accounts_badges ab
                   WHERE ab.account_id = ranked.ID AND ab.active = 'Y'
               ) AS badge_count
        FROM (
            SELECT ID, username, slug, display_name, city, state, country, score
            FROM accounts
            WHERE active = 1 AND TRIM(username) <> '' AND score > 0
            ORDER BY score DESC, ID ASC
            LIMIT 10
        ) AS ranked
        ORDER BY ranked.score DESC, ranked.ID ASC
    ")->fetch_all(MYSQLI_ASSOC);

    $topScore = (float)($rows[0]['score'] ?? 0);
    $bakers = [];
    foreach ($rows as $row) {
        $name = trim(html_entity_decode($row['display_name'], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $bakers[] = [
            'username' => $row['username'],
            'slug' => $row['slug'],
            'name' => $name !== '' ? $name : $row['username'],
            'city' => trim(html_entity_decode((string)$row['city'], ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            'state' => strtoupper(trim((string)$row['state'])),
            'country' => strtoupper(trim($row['country'])),
            'badge_count' => (int)$row['badge_count'],
            'bar_width' => round(100 * (float)$row['score'] / $topScore, 2),
        ];
    }

    ct_json(['bakers' => $bakers]);
} catch (mysqli_sql_exception $e) {
    ct_json(['error' => 'Unable to load the leaderboard.'], 500);
}
