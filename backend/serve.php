<?php
/**
 * Router script for built-in PHP server (Production/Review mode)
 * Usage: php -S 0.0.0.0:8000 -t backend/public backend/serve.php
 */

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)
);

$publicDir = __DIR__ . '/public';
$filePath = $publicDir . $uri;

error_log("Serve.php Request: " . $_SERVER['REQUEST_METHOD'] . " " . $uri);

// 1. Static Files: If it exists, let PHP serve it.
if ($uri !== '/' && file_exists($filePath) && is_file($filePath)) {
    return false;
}

// 2. API & Device Routes
// Forward these to the backend entry point.
if (
    strpos($uri, '/api/') === 0 ||
    strpos($uri, '/iclock/') === 0
) {
    // We must set the script filename to index.php so specific framework logic might work,
    // though our custom router usually just relies on request URI.
    $_SERVER['SCRIPT_FILENAME'] = $publicDir . '/index.php';
    require_once $publicDir . '/index.php';
    exit;
}

// 3. SPA Fallback
// For any other route (e.g. /dashboard, /users), serve the frontend index.html
// This allows Vue Router to take over.
readfile($publicDir . '/index.html');
