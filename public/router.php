<?php
declare(strict_types=1);

// Router for PHP's built-in server. In production Apache/nginx serves static
// files directly and rewrites everything else to index.php.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';

if (str_contains($path, '..') || str_contains($path, "\0")) {
    require __DIR__ . '/index.php';
    return true;
}

$file = __DIR__ . $path;
if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
return true;
