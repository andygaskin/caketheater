<?php

declare(strict_types=1);

function ct_cake_categories(mysqli $db, int $cakeId): array
{
    $result = $db->execute_query("
        SELECT g.slug AS `group`, c.slug, c.name
        FROM cake_category cc
        JOIN categories c ON c.id = cc.category_id AND c.active = 1
        JOIN category_groups g ON g.id = c.group_id AND g.active = 1
        WHERE cc.cake_id = ?
        ORDER BY g.sort_order ASC, c.sort_order ASC, c.name ASC
    ", [$cakeId]);

    return $result->fetch_all(MYSQLI_ASSOC);
}
