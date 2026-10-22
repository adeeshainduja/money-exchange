<?php
// Router for PHP built-in web server
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$file = __DIR__ . $uri;

if ($uri !== '/' && file_exists($file)) {
    return false; // serve requested resource as-is
}

require_once __DIR__ . '/index.php';
