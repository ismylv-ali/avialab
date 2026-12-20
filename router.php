<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$staticFile = __DIR__ . DIRECTORY_SEPARATOR . ltrim($path, '/\\');

if ($path !== '/' && is_file($staticFile)) {
    return false;
}

require __DIR__ . DIRECTORY_SEPARATOR . 'index.php';
