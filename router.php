<?php

/**
 * PHP built-in server router.
 * Usage: php -S localhost:3001 router.php
 *
 * Serves existing files as-is; otherwise routes to the front controller.
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$file = __DIR__ . $uri;

if ($uri !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
