<?php

declare(strict_types=1);

// Used by PHP's built-in server: real files (images, CSS, JS) are served as they are, everything else goes to index.php.
$path = parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if ($path !== '/' && is_file(__DIR__ . $path)) {
    return false;
}
require __DIR__ . '/index.php';
