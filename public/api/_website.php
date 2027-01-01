<?php
declare(strict_types=1);

// Legacy profiles often store just a domain or a domain and path.
function ct_website_url(string $value): ?string
{
    $url = trim($value);
    if ($url === '' || preg_match('/[\x00-\x20\x7f]/', $url) || str_contains($url, '\\')) {
        return null;
    }
    if (!preg_match('~^https?://~i', $url)) {
        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) {
            return null;
        }
        $url = 'https://' . $url;
    }
    if (strlen($url) > 250 || !filter_var($url, FILTER_VALIDATE_URL) ||
        parse_url($url, PHP_URL_USER) !== null ||
        !str_contains((string)parse_url($url, PHP_URL_HOST), '.')) {
        return null;
    }
    return $url;
}
