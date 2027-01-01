<?php

declare(strict_types=1);

// error_reporting(E_ALL);
// ini_set('display_errors', '1');
// ini_set('display_startup_errors', '1');

require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_json.php';

require_once __DIR__ . '/_featured.php';
header('Cache-Control: no-store');

try {
  $db = ct_db();

  $rows = ct_homepage_cakes($db);

  // Normalize keys/strings 
  $featured = array_map(static fn(array $r) => [
    'slug' => (string)$r['slug'],
    'title' => (string)$r['title'],
    'baker' => (string)$r['baker'],
    'cover_filename' => (string)$r['cover_filename'],
  ], $rows);

  ct_json($featured); //from _json.php

} catch (mysqli_sql_exception $e) {
  // consider logging $e->getMessage() somewhere secure
  ct_json(['featured' => [], 'error' => 'Unable to load featured cakes.'], 500);
}
