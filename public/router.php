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
// Only serve known public assets; never serve the database or source files.
if (in_array($path, ['/style.css', '/app.js'], true)) {
    return false;
}
http_response_code(404);
echo 'Page not found';
return true;
