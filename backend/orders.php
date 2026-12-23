<?php
// Taking, reading and cancelling orders.

const SLOTS = ['Morning, 9 to 12', 'Afternoon, 12 to 5', 'Evening, 5 to 9'];
const PROMO = ['code' => 'SEGAR10', 'percent' => 10, 'minimum' => 3000];

function createOrder(PDO $db, array $input): array {
    $name = cleanText($input['name'] ?? null, 24);
    if ($name === '') fail(400, 'Enter a name for the order.');
    $slot = $input['slot'] ?? null;
    if (!in_array($slot, SLOTS, true)) fail(400, 'Choose a collection time.');
    $wanted = $input['lines'] ?? null;
    if (!is_array($wanted) || count($wanted) < 1 || count($wanted) > 200) fail(400, 'The order has no items.');

    // Look up every price here. A price sent by the browser is used only for a shopper's own item.
    $find = $db->prepare('SELECT id, name, price FROM products WHERE id = ?');
    $lines = [];
    $items = $subtotal = 0;
    foreach ($wanted as $line) {
        $qty = $line['qty'] ?? null;
        if (!is_int($qty) || $qty < 1 || $qty > 99) fail(400, 'Each item needs a quantity from 1 to 99.');

        if (isset($line['id'])) {
            if (!is_string($line['id'])) fail(400, 'An item is not valid.');
            $find->execute([$line['id']]);
            $product = $find->fetch();
            if (!$product) fail(409, 'A product is no longer sold. Check your basket and try again.');
        } else {
            $product = ['id' => null, 'name' => cleanText($line['name'] ?? null, 40), 'price' => $line['price'] ?? null];
            if ($product['name'] === '' || !is_int($product['price']) || $product['price'] < 0 || $product['price'] > 1000000) {
                fail(400, 'One of your own items is not valid.');
            }
        }
        $lines[] = $product + ['qty' => $qty];
        $items += $qty;
        $subtotal += $product['price'] * $qty;
    }

    $usesPromo = ($input['promo'] ?? '') === PROMO['code'] && $subtotal >= PROMO['minimum'];
    $discount = $usesPromo ? (int) round($subtotal * PROMO['percent'] / 100) : 0;
    $total = $subtotal - $discount;
    if (($input['total'] ?? null) !== $total) fail(409, 'A price has changed. Check the new total and place the order again.');

    $token = bin2hex(random_bytes(16));
    $db->beginTransaction();                   // save the whole order, or none of it
    $db->prepare('INSERT INTO orders (token_hash, name, slot, items, subtotal, discount, total, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
       ->execute([hash('sha256', $token), $name, $slot, $items, $subtotal, $discount, $total, gmdate('Y-m-d\TH:i:s\Z')]);
    $number = (int) $db->lastInsertId();
    $add = $db->prepare('INSERT INTO order_lines (order_number, product_id, name, price, qty) VALUES (?, ?, ?, ?, ?)');
    foreach ($lines as $l) $add->execute([$number, $l['id'], $l['name'], $l['price'], $l['qty']]);
    $db->commit();

    return readOrder($db, $number, $token) + ['token' => $token];
}

// The token is given only to the shopper who placed the order
function readOrder(PDO $db, int $number, string $token): array {
    $find = $db->prepare('SELECT * FROM orders WHERE number = ?');
    $find->execute([$number]);
    $order = $find->fetch();
    if (!$order || !hash_equals($order['token_hash'], hash('sha256', $token))) fail(404, 'We could not find that order.');

    $find = $db->prepare('SELECT product_id AS id, name, price, qty FROM order_lines WHERE order_number = ? ORDER BY id');
    $find->execute([$number]);
    $order['lines'] = $find->fetchAll();
    $order['time'] = $order['created_at'];
    unset($order['token_hash'], $order['created_at']);
    return $order;
}

function cancelOrder(PDO $db, int $number, string $token): array {
    readOrder($db, $number, $token);           // stops here if the token is wrong
    $db->prepare("UPDATE orders SET status = 'cancelled' WHERE number = ?")->execute([$number]);
    return readOrder($db, $number, $token);
}

function cleanText($value, int $limit): string {
    if (!is_string($value) || !preg_match('//u', $value)) return '';
    $value = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $value));
    preg_match('/^.{0,' . $limit . '}/us', $value, $found);
    return $found[0];
}
