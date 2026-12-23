<?php
// The backend's front door. It reads the address and calls the right function.
//   GET  /products
//   POST /orders
//   GET  /orders/1001            needs the X-Order-Token header
//   POST /orders/1001/cancel     needs the X-Order-Token header
declare(strict_types=1);
require __DIR__ . '/database.php';
require __DIR__ . '/orders.php';

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function send($data, int $code = 200): never {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function fail(int $code, string $message): never {
    send(['message' => $message], $code);
}

// JSON only: another website cannot send this type without permission
function readBody(): array {
    if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) fail(415, 'Send JSON.');
    $text = file_get_contents('php://input', false, null, 0, 50001);
    if (strlen($text) > 50000) fail(413, 'The request is too large.');
    $data = json_decode($text, true);
    if (!is_array($data)) fail(400, 'The JSON is not valid.');
    return $data;
}

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $path = rtrim($_SERVER['PATH_INFO'] ?? '', '/');
    $token = $_SERVER['HTTP_X_ORDER_TOKEN'] ?? '';

    if ($path === '/products') {
        if ($method !== 'GET') fail(405, 'Use GET.');
        send(database()->query('SELECT id, name, price, unit, category AS "group", colour FROM products ORDER BY position')->fetchAll());
    }
    if ($path === '/orders') {
        if ($method !== 'POST') fail(405, 'Use POST.');
        $input = readBody();
        send(createOrder(database(), $input), 201);
    }
    if (preg_match('#^/orders/(\d{1,9})(/cancel)?$#', $path, $part)) {
        $cancel = isset($part[2]);
        if ($method !== ($cancel ? 'POST' : 'GET')) fail(405, $cancel ? 'Use POST.' : 'Use GET.');
        if ($cancel) readBody();
        send($cancel ? cancelOrder(database(), (int) $part[1], $token) : readOrder(database(), (int) $part[1], $token));
    }
    fail(404, 'There is nothing at this address.');
} catch (Throwable $error) {
    error_log((string) $error);                // details go to the server log, not to visitors
    fail(500, 'The shop has a problem. Try again in a moment.');
}
