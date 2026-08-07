<?php
// router.php - Routing script for the PHP built-in development server

declare(strict_types=1);

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (preg_match('#^/register/?$#', $uri)) {
    require __DIR__ . '/register.php';
    exit;
}
if (preg_match('#^/login/?$#', $uri)) {
    require __DIR__ . '/login.php';
    exit;
}
if (preg_match('#^/forgot-password/?$#', $uri)) {
    require __DIR__ . '/forgot-password.php';
    exit;
}

if (file_exists(__DIR__ . $uri) && !is_dir(__DIR__ . $uri)) {
    return false;
}

require __DIR__ . '/index.php';
?>
