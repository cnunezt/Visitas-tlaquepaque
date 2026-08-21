<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if (str_starts_with($path, '/data/') || $path === '/lib.php' || $path === '/router.php') {
    http_response_code(404); echo 'No encontrado'; exit;
}
$file = __DIR__ . $path;
if ($path !== '/' && is_file($file)) return false;
require __DIR__ . '/index.php';
