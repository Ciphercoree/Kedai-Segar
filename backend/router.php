<?php
// Used by start.bat. Serves the frontend, api.php and staff.php, and nothing else.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if ($path === '/' || $path === '/frontend') { header('Location: /frontend/index.html'); return true; }
if (str_starts_with($path, '/backend/api.php')) {
    $_SERVER['PATH_INFO'] = substr($path, strlen('/backend/api.php'));
    require __DIR__ . '/api.php';
    return true;
}
if ($path === '/backend/staff.php') return false;
$root = realpath(__DIR__ . '/../frontend');
$file = realpath(__DIR__ . '/..' . $path);
if ($file && is_file($file) && str_starts_with($file, $root . DIRECTORY_SEPARATOR)) return false;
http_response_code(404);
echo 'Not found';
return true;
