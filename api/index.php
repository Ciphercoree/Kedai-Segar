<?php
// Vercel runs only files in the api folder, so this one passes each visit to the backend.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if ($path === '/backend/staff.php') {
    $_SERVER['SCRIPT_NAME'] = $path;
    require __DIR__ . '/../backend/staff.php';
} elseif (str_starts_with($path, '/backend/api.php')) {
    $_SERVER['PATH_INFO'] = substr($path, strlen('/backend/api.php'));
    require __DIR__ . '/../backend/api.php';
} else {
    http_response_code(404);
    echo 'Not found';
}
