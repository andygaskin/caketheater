<?php

declare(strict_types=1);

require_once __DIR__ . '/_json.php';

function ct_summary_config(): array
{
    $secretsPath = __DIR__ . '/_summary-secrets.php';
    if (!is_file($secretsPath)) {
        // Also accept the original location above the web root.
        $secretsPath = dirname(__DIR__, 2) . '/caketheater-summary-secrets.php';
    }
    $secrets = [];
    $hasSecretsFile = is_file($secretsPath);
    if ($hasSecretsFile) {
        if (!is_readable($secretsPath)) {
            ct_json(['error' => 'Summary admin is disabled. PHP cannot read the summary secrets file.'], 500);
        }

        // Discard output if the private file was saved without its opening PHP tag.
        ob_start();
        try {
            $secrets = require $secretsPath;
        } catch (Throwable $e) {
            $secrets = null;
        } finally {
            ob_end_clean();
        }
        if (!is_array($secrets)) {
            error_log('Cake Theater could not load its private summary configuration.');
            ct_json(['error' => 'Summary admin configuration could not be loaded.'], 500);
        }
    }
    return [$secrets, $hasSecretsFile];
}

function ct_summary_secret(string $name, array $secrets): string
{
    $environmentValue = getenv($name);
    if ($environmentValue !== false && $environmentValue !== '') {
        return $environmentValue;
    }

    $fileValue = $secrets[$name] ?? '';
    return is_string($fileValue) ? $fileValue : '';
}

function ct_summary_is_blank(?string $text): bool
{
    return preg_match('/[^\s\p{Z}]/u', $text ?? '') === 0;
}

function ct_summary_is_valid(string $text): bool
{
    $words = preg_match_all('/[^\s\p{Z}]+/u', $text);
    return $words !== false && $words > 0 && $words < 100;
}

function ct_summary_photo(mysqli $db, array $cake): ?string
{
    $images = $db->execute_query("
        SELECT filename FROM cake_images
        WHERE cake_id = ? AND active = 1
        ORDER BY (ID = ?) DESC, sort_order ASC, ID ASC
    ", [(int)$cake['id'], (int)$cake['cover_image_id']]);

    while ($image = $images->fetch_assoc()) {
        $filename = (string)$image['filename'];
        if (!preg_match('/\A[A-Za-z0-9_-]+\z/', $filename)) {
            continue;
        }

        $path = __DIR__ . '/../cake_images/' . $filename . '_medium.jpg';
        if (
            is_file($path) && is_readable($path) && filesize($path) <= 4 * 1024 * 1024
            && file_get_contents($path, false, null, 0, 3) === "\xFF\xD8\xFF"
        ) {
            return $filename;
        }
    }

    return null;
}

function ct_summary_image(mysqli $db, array $cake): string
{
    $filename = ct_summary_photo($db, $cake);
    if ($filename !== null) {
        $bytes = file_get_contents(__DIR__ . '/../cake_images/' . $filename . '_medium.jpg', false, null, 0, 4 * 1024 * 1024 + 1);
        if (
            $bytes !== false && strlen($bytes) <= 4 * 1024 * 1024
            && str_starts_with($bytes, "\xFF\xD8\xFF")
        ) {
            return 'data:image/jpeg;base64,' . base64_encode($bytes);
        }
    }
    ct_json(['error' => 'No usable medium JPEG was found for this cake.'], 422);
}

function ct_summary_request(string $image, string $title, array $tags): array
{
    $prompt = <<<'PROMPT'
Write a short gallery description for Cake Theater based on the attached
cake photo and any context supplied by the baker.

Use the voice of a professional cake decorator with a playful streak.
Write with warmth, precision, and a touch of whimsy. Let the cake's design
inspire the playful language. A dinosaur can peek over the top tier, and
piped vines can wind around the base. Keep the tone polished and let the
design set the mood. An elegant wedding cake might call for a lighter
touch than a cake covered in cartoon monsters.

The writing should be professional level, high-quality. Avoid generic or vague phrases. Writing should be whimsical,
tactile, warm,hand-made, celebratory. 

Open with the most distinctive visible detail. Use specific decorating
terms when they fit, such as piped rosettes, a scalloped border, or a
sculpted topper. Choose the details that make this particular cake
memorable, such as its silhouette, colors, tiers, textures, or theme.

Use the cake title and baker-provided categories to clarify the theme
when they help. Ground the description in the photo and avoid overly-repeating
the title verbatim. Mention a holiday or occasion only if the baker
supplied it or if it is obvious (like if a clear inscription names it). If a material or technique
is uncertain, describe how it looks. Leave out guesses about flavors, fillings, and ingredients.

Close with a brief, punchy, positive, encouraging observation or opinion about what works well in the
design. Almost a professional review. Associate the praise to a visible choice and its effect. Keep the praise warm and whimsical.

Try to limit the use of words "cheeky", "mischief", "wink", and "fun". Find suitable synonyms. You have a rich vocabulary!

Write two or three sentences, under 100 words and at most 600 characters. Return only the finished description in plain text.
PROMPT;

    $content = [['type' => 'input_image', 'image_url' => $image, 'detail' => 'auto']];
    $title = trim($title);
    if ($title !== '') {
        $content[] = ['type' => 'input_text', 'text' => 'Cake title: ' . $title];
    }
    if ($tags) {
        $content[] = [
            'type' => 'input_text',
            'text' => 'Baker-provided categories: ' . implode(', ', $tags),
        ];
    }

    return [
        'model' => 'gpt-6.3-astra',
        'instructions' => $prompt,
        'input' => [['role' => 'user', 'content' => $content]],
        'reasoning' => ['effort' => 'medium'],
        'max_output_tokens' => 2000,
        'store' => false,
    ];
}

function ct_summary_generate(string $key, string $image, string $title, array $tags): string
{
    $request = curl_init('https://api.openai.com/v1/responses');
    curl_setopt_array($request, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key, 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(ct_summary_request($image, $title, $tags), JSON_THROW_ON_ERROR),
    ]);

    $rawResponse = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    if ($rawResponse === false || $status !== 200) {
        error_log('Cake Theater summary request failed (HTTP ' . $status . ', cURL ' . curl_errno($request) . ').');
        ct_json(['error' => 'OpenAI could not generate a summary. Please try again.'], 502);
    }

    $summary = ct_summary_text(json_decode($rawResponse, true));
    if ($summary === null) {
        ct_json(['error' => 'OpenAI did not return a usable summary. Please try again.'], 502);
    }
    return $summary;
}

function ct_summary_text(?array $response): ?string
{
    $parts = [];
    if (($response['status'] ?? null) === 'completed') {
        foreach ($response['output'] ?? [] as $item) {
            if ($item['type'] !== 'message' || $item['role'] !== 'assistant') {
                continue;
            }
            foreach ($item['content'] as $part) {
                if ($part['type'] === 'output_text') {
                    $parts[] = $part['text'];
                }
            }
        }
    }

    $summary = trim(implode("\n", $parts));
    return ct_summary_is_valid($summary) ? $summary : null;
}
