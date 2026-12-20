<?php

declare(strict_types=1);

require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_json.php';

try {
    $db = ct_db();
    // Local development can use the accounts table before importing cakes.
    $localDevelopment = PHP_SAPI === 'cli-server'
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    $cakeRequirement = $localDevelopment ? '' : "
          AND EXISTS (
              SELECT 1 FROM cakes c WHERE c.user_id = a.ID AND c.active = 1
          )";
    $rows = $db->execute_query("
        SELECT a.username, a.organization, a.city, a.state, a.country, a.account_type
        FROM accounts a
        WHERE a.active = 1
          AND TRIM(a.username) <> ''
          AND TRIM(a.organization) <> ''
          {$cakeRequirement}
    ")->fetch_all(MYSQLI_ASSOC);

    $bakers = [];
    foreach ($rows as $row) {
        $name = trim(html_entity_decode($row['organization'], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (preg_match('/[^\s\p{Z}]/u', $name) !== 1) {
            continue;
        }

        $bakers[] = [
            'username' => $row['username'],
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
