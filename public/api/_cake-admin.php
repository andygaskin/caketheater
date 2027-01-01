<?php
declare(strict_types=1);

function ct_cake_admin_action(mysqli $db, int $actorId, array $input): array
{
    if (!ct_is_admin($db, $actorId)) {
        ct_json(['error' => 'Administrator access required.'], 403);
    }
    $id = $input['cakeId'] ?? null;
    if (!is_int($id) || $id < 1) {
        ct_json(['error' => 'Invalid cake.'], 400);
    }
    $generate = $input['action'] === 'generateSummary';
    if (!$generate) {
        $db->begin_transaction();
    }
    try {
        $cake = $db->execute_query(
            "SELECT c.ID AS id, c.title, c.cover_image_id, c.active, ci.filename
             FROM cakes c JOIN accounts a ON a.ID = c.user_id AND a.active = 1
             LEFT JOIN cake_images ci ON ci.ID = c.cover_image_id AND ci.cake_id = c.ID AND ci.active = 1
             WHERE c.ID = ?" . ($generate ? '' : ' FOR UPDATE'), [$id]
        )->fetch_assoc();
        if (!$cake) {
            ct_json(['error' => 'Cake not found.'], 404);
        }
        if ($generate) {
            require_once __DIR__ . '/_summary-generator.php';
            require_once __DIR__ . '/_cake-categories.php';
            [$secrets] = ct_summary_config();
            $key = ct_summary_secret('OPENAI_API_KEY', $secrets);
            if ($key === '' || !function_exists('curl_init')) {
                ct_json(['error' => 'Summary generation requires an OpenAI API key and PHP cURL.'], 503);
            }
            $tags = array_column(ct_cake_categories($db, $id), 'name');
            $image = ct_summary_image($db, $cake);
            return ['summary' => ct_summary_generate($key, $image, $cake['title'], $tags)];
        }
        $enabled = $input['enabled'] ?? null;
        if (!is_bool($enabled)) {
            ct_json(['error' => 'Invalid setting.'], 400);
        }
        if ($input['action'] === 'setFeatured') {
            if ($enabled) {
                if (!$cake['active'] || !$cake['filename']) {
                    ct_json(['error' => 'Featuring requires a public cake with a cover photo.'], 422);
                }
                require_once __DIR__ . '/_featured.php';
                if (!ct_on_homepage($db, $id)) {
                    $db->execute_query(
                        'INSERT INTO featured_cakes (cake_id) VALUES (?)
                         ON DUPLICATE KEY UPDATE active = 1, featured_at = CURRENT_TIMESTAMP(6)',
                        [$id]
                    );
                }
            } else {
                $db->execute_query('UPDATE featured_cakes SET active = 0 WHERE cake_id = ? AND active = 1', [$id]);
            }
        } else {
            ct_json(['error' => 'Unknown action.'], 400);
        }
        $db->commit();
        return ['saved' => true];
    } catch (Throwable $error) {
        if (!$generate) {
            $db->rollback();
        }
        throw $error;
    }
}
