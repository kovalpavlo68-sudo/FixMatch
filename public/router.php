<?php

$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$requestedFile = realpath(__DIR__.$requestPath);
$publicDirectory = __DIR__.DIRECTORY_SEPARATOR;

if (
    $requestedFile !== false
    && str_starts_with($requestedFile, $publicDirectory)
    && is_file($requestedFile)
) {
    return false;
}

require __DIR__.'/index.php';
