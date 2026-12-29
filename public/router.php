<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if (str_starts_with($path, '/api/')) {
    require __DIR__ . '/api.php';
    return true;
}
if ($path === '/') {
    require __DIR__ . '/index.php';
    return true;
}
// only these 2 files are public. dont serve anything else (db, source etc)
if (in_array($path, ['/style.css', '/app.js'], true)) {
    return false;
}
http_response_code(404);
echo 'Page not found';
return true;
