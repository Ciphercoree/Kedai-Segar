<?php
// Taking, reading and cancelling orders.

const SLOTS = ['Morning, 9 to 12', 'Afternoon, 12 to 5', 'Evening, 5 to 9'];
const PROMO = ['code' => 'SEGAR10', 'percent' => 10, 'minimum' => 3000];

function createOrder(PDO $db, array $input): array {
    $name = cleanText($input['name'] ?? null, 24);
    if ($name === '') fail(400, 'Enter a name for the order.');
    $slot = $input['slot'] ?? null;
    if (!in_array($slot, SLOTS, true)) fail(400, 'Choose a collection time.');
    $note = cleanText($input['note'] ?? '', 140);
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

    // A whole class may share one address, so the limit is generous
    if (tooMany($db, 'order', 60, 600)) fail(429, 'The shop is very busy. Try again in a few minutes.');
    addAttempt($db, 'order');

    $token = bin2hex(random_bytes(16));
    $db->beginTransaction();                   // save the whole order, or none of it
    $short = takeStock($db, $lines);
    if ($short) { $db->rollBack(); fail(409, $short); }
    $db->prepare('INSERT INTO orders (token_hash, name, slot, note, items, subtotal, discount, total, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
       ->execute([hash('sha256', $token), $name, $slot, $note, $items, $subtotal, $discount, $total, gmdate('Y-m-d\TH:i:s\Z')]);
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
    setStatus($db, $number, 'placed', 'cancelled');
    $order = readOrder($db, $number, $token);
    if ($order['status'] !== 'cancelled') fail(409, 'This order is already packed, so it cannot be cancelled here. Ask the shop.');
    return $order;
}

// Take products off the shelf. Returns a message if there are not enough.
// "stock >= ?" means two shoppers can never both get the last one.
function takeStock(PDO $db, array $lines): ?string {
    usort($lines, fn($a, $b) => strcmp((string) $a['id'], (string) $b['id']));   // same order every time, so two orders cannot block each other
    $take = $db->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
    foreach ($lines as $line) {
        if ($line['id'] === null) continue;    // a shopper's own item
        $take->execute([$line['qty'], $line['id'], $line['qty']]);
        if ($take->rowCount() === 1) continue;
        $find = $db->prepare('SELECT stock FROM products WHERE id = ?');
        $find->execute([$line['id']]);
        $left = (int) $find->fetchColumn();
        return $left ? "Only $left left of {$line['name']}. Change your basket and try again." : "{$line['name']} is sold out. Remove it and try again.";
    }
    return null;
}
function returnStock(PDO $db, array $lines): void {
    usort($lines, fn($a, $b) => strcmp((string) $a['id'], (string) $b['id']));
    $give = $db->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
    foreach ($lines as $line) if ($line['id'] !== null) $give->execute([$line['qty'], $line['id']]);
}

function cleanText($value, int $limit): string {
    if (!is_string($value) || !preg_match('//u', $value)) return '';
    $value = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $value));
    preg_match('/^.{0,' . $limit . '}/us', $value, $found);
    return $found[0];
}

// ----- For the staff page -----

// From each status, the ones it may change to
const NEXT = [
    'placed'    => ['ready', 'cancelled'],
    'ready'     => ['collected', 'placed'],
    'collected' => ['ready'],
    'cancelled' => ['placed'],
];

function setStatus(PDO $db, int $number, string $from, string $to): bool {
    if (!in_array($to, NEXT[$from] ?? [], true)) return false;
    $db->beginTransaction();
    // "AND status" makes this fail safely if the order changed a moment ago
    $change = $db->prepare('UPDATE orders SET status = ? WHERE number = ? AND status = ?');
    $change->execute([$to, $number, $from]);
    $done = $change->rowCount() === 1;
    if ($done && ($to === 'cancelled' || $from === 'cancelled')) {
        $find = $db->prepare('SELECT product_id AS id, name, qty FROM order_lines WHERE order_number = ?');
        $find->execute([$number]);
        if ($to === 'cancelled') returnStock($db, $find->fetchAll());
        elseif (takeStock($db, $find->fetchAll())) $done = false;      // no longer enough to bring it back
    }
    $done ? $db->commit() : $db->rollBack();
    return $done;
}

function deleteOrder(PDO $db, int $number): bool {
    $db->beginTransaction();
    $find = $db->prepare("SELECT 1 FROM orders WHERE number = ? AND status IN ('collected', 'cancelled')");
    $find->execute([$number]);
    $found = (bool) $find->fetchColumn();
    if ($found) {
        $db->prepare('DELETE FROM order_lines WHERE order_number = ?')->execute([$number]);
        $db->prepare('DELETE FROM orders WHERE number = ?')->execute([$number]);
    }
    $db->commit();
    return $found;
}

function listOrders(PDO $db, string $status): array {
    // Oldest first while there is work to do, newest first for finished orders
    $direction = in_array($status, ['placed', 'ready'], true) ? 'ASC' : 'DESC';
    $find = $db->prepare("SELECT * FROM orders WHERE status = ? ORDER BY number $direction LIMIT 200");
    $find->execute([$status]);
    $orders = $find->fetchAll();
    $lines = $db->prepare('SELECT name, price, qty FROM order_lines WHERE order_number = ? ORDER BY id');
    foreach ($orders as &$order) {
        $lines->execute([$order['number']]);
        $order['lines'] = $lines->fetchAll();
    }
    return $orders;
}

// ----- Products and sales, for the staff page -----
function listProducts(PDO $db): array {
    return $db->query('SELECT id, name, price, unit, category AS "group", colour, stock FROM products ORDER BY position')->fetchAll();
}

// $before is the stock the staff member saw, so an order placed meanwhile is not lost
function saveProduct(PDO $db, string $id, string $price, string $stock, string $before): bool {
    if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $price)) return false;
    foreach ([$stock, $before] as $n) if (!preg_match('/^\d{1,5}$/', $n)) return false;
    $change = (int) $stock - (int) $before;
    $save = $db->prepare('UPDATE products SET price = ?, stock = stock + ? WHERE id = ? AND stock + ? >= 0');
    $save->execute([(int) round((float) $price * 100), $change, $id, $change]);
    return $save->rowCount() === 1;
}

function sales(PDO $db): array {
    $zone = new DateTimeZone('Asia/Kuala_Lumpur');
    $days = [];
    for ($i = 6; $i >= 0; $i--) $days[(new DateTime("-$i days", $zone))->format('Y-m-d')] = 0;

    $all = $db->query("SELECT COUNT(*) AS orders, COALESCE(SUM(total), 0) AS total FROM orders WHERE status <> 'cancelled'")->fetch();
    $recent = $db->prepare("SELECT created_at, total FROM orders WHERE status <> 'cancelled' AND created_at >= ?");
    $recent->execute([gmdate('Y-m-d\TH:i:s\Z', time() - 8 * 86400)]);
    foreach ($recent as $order) {
        $day = (new DateTime($order['created_at']))->setTimezone($zone)->format('Y-m-d');
        if (isset($days[$day])) $days[$day] += $order['total'];
    }
    $best = $db->query("SELECT l.name, SUM(l.qty) AS sold FROM order_lines l JOIN orders o ON o.number = l.order_number
        WHERE o.status <> 'cancelled' GROUP BY l.name ORDER BY sold DESC, l.name LIMIT 8")->fetchAll(PDO::FETCH_KEY_PAIR);
    return ['orders' => (int) $all['orders'], 'total' => (int) $all['total'], 'days' => $days, 'best' => $best];
}
