<?php
declare(strict_types=1);

// Re-featuring a cake moves it to the front of the eligible pool.
function ct_homepage_cakes(mysqli $db): array
{
    return $db->query("
        SELECT c.ID AS id, c.slug, c.title, a.display_name AS baker, ci.filename AS cover_filename
        FROM featured_cakes f
        JOIN cakes c ON c.ID = f.cake_id AND c.active = 1
        JOIN accounts a ON a.ID = c.user_id AND a.active = 1
        JOIN cake_images ci ON ci.ID = c.cover_image_id AND ci.cake_id = c.ID
            AND ci.active = 1 AND ci.filename <> ''
        WHERE f.active = 1
        ORDER BY f.featured_at DESC, f.id DESC
        LIMIT 4
    ")->fetch_all(MYSQLI_ASSOC);
}

function ct_on_homepage(mysqli $db, int $cakeId): bool
{
    return in_array($cakeId, array_map('intval', array_column(ct_homepage_cakes($db), 'id')), true);
}
