<?php
// Local XAMPP configuration. Update these values to match your MySQL setup.
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'fleur_db');
define('DB_USER', 'root');
define('DB_PASS', '');
// Detect the application's URL path from its actual location under the web root.
// This prevents broken asset/API links if the project folder is renamed or nested.
$projectRoot = realpath(dirname(__DIR__));
$documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$baseUrlOverride = getenv('FLEUR_BASE_URL');

if (is_string($baseUrlOverride) && $baseUrlOverride !== '') {
    $baseUrl = '/' . trim($baseUrlOverride, '/');
    if ($baseUrl === '/') $baseUrl = '';
} elseif ($projectRoot && $documentRoot) {
    $docRoot = rtrim($documentRoot, DIRECTORY_SEPARATOR);
    if ($projectRoot === $docRoot) {
        $baseUrl = '';
    } elseif (str_starts_with($projectRoot, $docRoot . DIRECTORY_SEPARATOR)) {
        $relativePath = substr($projectRoot, strlen($docRoot) + 1);
        $baseUrl = '/' . str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);
    } else {
        // Fallback for the default XAMPP folder name.
        $baseUrl = '/Fleur_Prototype';
    }
} else {
    $baseUrl = '/Fleur_Prototype';
}

define('BASE_URL', rtrim($baseUrl, '/'));
define('APP_NAME', 'Fleur');
date_default_timezone_set('Asia/Manila');

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}
