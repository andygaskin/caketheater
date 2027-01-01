<?php

declare(strict_types=1);

require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_json.php';

try {
    $db = ct_db();
    $rows = $db->execute_query("
        SELECT a.username, a.slug, a.display_name, a.organization, a.city, a.state, a.country, a.account_type
        FROM accounts a
        WHERE a.active = 1
          AND TRIM(a.username) <> ''
          AND a.directory_enabled = 1
          AND EXISTS (
              SELECT 1 FROM cakes c WHERE c.user_id = a.ID AND c.active = 1
          )
    ")->fetch_all(MYSQLI_ASSOC);

    $bakers = [];
    foreach ($rows as $row) {
        $name = trim(html_entity_decode((string)$row['organization'], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (preg_match('/[^\s\p{Z}]/u', $name) !== 1) {
            $name = trim($row['display_name']);
            if ($name === '') {
                $name = $row['username'];
            }
        }

        $bakers[] = [
            'username' => $row['username'],
            'slug' => $row['slug'],
            'name' => $name,
            'country' => strtoupper(trim($row['country'])),
            'city' => trim(html_entity_decode((string)$row['city'], ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            'state' => strtoupper(trim((string)$row['state'])),
            'premium' => (int)$row['account_type'] === 1,
        ];
    }

    ct_json(['bakers' => $bakers]);
} catch (mysqli_sql_exception $e) {
    ct_json(['error' => 'Unable to load the baker directory.'], 500);
}
