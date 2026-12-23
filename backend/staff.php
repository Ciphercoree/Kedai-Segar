<?php
// The private page where the shop sees its orders. It needs the staff password.
declare(strict_types=1);
require __DIR__ . '/database.php';
require __DIR__ . '/orders.php';
require __DIR__ . '/sessions.php';

ini_set('display_errors', '0');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

const TABS = ['placed' => 'New', 'ready' => 'Ready', 'collected' => 'Collected', 'cancelled' => 'Cancelled'];
const PAGES = ['orders' => 'Orders', 'products' => 'Products', 'sales' => 'Sales', 'password' => 'Password'];
const BUTTONS = ['ready' => 'Ready to collect', 'collected' => 'Collected', 'cancelled' => 'Cancel', 'placed' => 'Back to new'];

function safe($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function money(int $sen): string { return 'RM ' . number_format($sen / 100, 2, '.', ''); }
function go(string $to = 'show=placed'): never { session_write_close(); header('Location: staff.php?' . $to, true, 303); exit; }

// A table where each row has a bar. SVG is used because this page blocks inline styles.
function bars(string $title, array $rows, callable $label, callable $value): string {
    $most = max(1, ...array_values($rows ?: [0]));
    $html = '';
    foreach ($rows as $key => $n) {
        $html .= '<tr><th scope="row">' . safe($label((string) $key)) . '</th><td><svg viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true"><rect width="'
               . round($n / $most * 100, 1) . '" height="10"/></svg></td><td>' . safe($value($n)) . '</td></tr>';
    }
    return "<section><h2>$title</h2>" . ($html ? "<table class=\"bars\">$html</table>" : '<p>Nothing sold yet.</p>') . '</section>';
}

$https = ($_SERVER['HTTPS'] ?? 'off') !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_name('segar_staff');
session_set_cookie_params(['httponly' => true, 'secure' => $https, 'samesite' => 'Strict', 'path' => strtok($_SERVER['SCRIPT_NAME'], '?')]);
ini_set('session.use_strict_mode', '1');
session_set_save_handler(new DatabaseSessions());
$quiet = isset($_GET['quiet']);                // the automatic check, which must not change the login

$message = $hash = '';
$orders = $counts = $products = $sales = [];
$inside = false;
$tab = is_string($_GET['show'] ?? null) && isset(TABS[$_GET['show']]) ? $_GET['show'] : 'placed';
$page = is_string($_GET['page'] ?? null) && isset(PAGES[$_GET['page']]) ? $_GET['page'] : 'orders';

try {
    session_start(['read_and_close' => $quiet]);
    $_SESSION['form'] ??= bin2hex(random_bytes(16));
    $message = $_SESSION['message'] ?? '';
    unset($_SESSION['message']);
    $hash = staffPassword();
    // Being logged in is tied to the password, so changing it logs everyone out
    $inside = $hash !== '' && hash_equals(hash('sha256', $hash), $_SESSION['staff'] ?? '') && ($_SESSION['seen'] ?? 0) > time() - 7200;
    // The automatic check every 20 seconds does not count as being here
    if ($inside && !$quiet) $_SESSION['seen'] = time();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $do = (string) ($_POST['do'] ?? '');
        if (!is_string($_POST['form'] ?? null) || !hash_equals($_SESSION['form'], $_POST['form'])) {
            $_SESSION['message'] = 'The page was out of date. Try again.';
            go();
        }
        if ($do === 'login' && $hash !== '') {
            $db = database();
            if (tooMany($db, 'login', 8, 900)) {
                $_SESSION['message'] = 'Too many tries. Wait 15 minutes.';
                go();
            }
            addAttempt($db, 'login');          // counted first, so many tries at once do not slip past
            if (is_string($_POST['password'] ?? null) && password_verify($_POST['password'], $hash)) {
                session_regenerate_id(true);
                $_SESSION = ['form' => bin2hex(random_bytes(16)), 'staff' => hash('sha256', $hash), 'seen' => time()];
                $db->prepare('DELETE FROM attempts WHERE action = ?')->execute([attemptKey('login')]);
            } else {
                $_SESSION['message'] = 'That password is not right.';
            }
            go();
        }
        if ($inside && $do === 'logout') {
            $_SESSION = [];
            session_regenerate_id(true);
            go();
        }
        if ($inside && $do === 'status') {
            $number = (int) ($_POST['number'] ?? 0);
            $done = setStatus(database(), $number, (string) ($_POST['from'] ?? ''), (string) ($_POST['to'] ?? ''));
            $_SESSION['message'] = $done ? "Order $number moved to " . TABS[$_POST['to']] . '.' : "Order $number was not moved. It has already changed, or there is not enough stock.";
            go("show=$tab");
        }
        if ($inside && $do === 'delete') {
            $number = (int) ($_POST['number'] ?? 0);
            $_SESSION['message'] = deleteOrder(database(), $number) ? "Order $number deleted." : "Order $number could not be deleted.";
            go("show=$tab");
        }
        if ($inside && $do === 'product') {
            $sent = array_map(fn($key) => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '', ['id', 'price', 'stock', 'before']);
            $_SESSION['message'] = saveProduct(database(), ...$sent) ? 'Saved. Shoppers see it now.' : 'Not saved. Use a price like 6.50 and a whole number for stock.';
            go('page=products');
        }
        if ($inside && $do === 'password') {
            $db = database();
            [$old, $new, $again] = array_map(fn($key) => is_string($_POST[$key] ?? null) ? $_POST[$key] : '', ['old', 'new', 'again']);
            $_SESSION['message'] = match (true) {
                tooMany($db, 'login', 8, 900) => 'Too many tries. Wait 15 minutes.',
                strlen($new) < 10 || strlen($new) > 72 => 'Use 10 to 72 characters.',
                $new !== $again => 'The two new passwords are different.',
                default => '',
            };
            if ($_SESSION['message'] === '') {
                addAttempt($db, 'login');
                if (password_verify($old, $hash)) {
                    $hash = password_hash($new, PASSWORD_BCRYPT);
                    saveSetting('staff_password', $hash);
                    session_regenerate_id(true);
                    $_SESSION['staff'] = hash('sha256', $hash);      // stay logged in here, log out everywhere else
                    $_SESSION['message'] = 'Password changed.';
                } else {
                    $_SESSION['message'] = 'Your current password is not right.';
                }
            }
            go('page=password');
        }
        go();
    }

    if ($inside) {
        $db = database();
        $counts = $db->query('SELECT status, COUNT(*) FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
        if ($page === 'orders') $orders = listOrders($db, $tab);
        if ($page === 'products') $products = listProducts($db);
        if ($page === 'sales') $sales = sales($db);
    }
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    $message = 'The database is not answering. Try again in a moment.';
}
$form = '<input type="hidden" name="form" value="' . safe($_SESSION['form'] ?? '') . '">';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title><?= $inside && ($counts['placed'] ?? 0) ? '(' . $counts['placed'] . ') ' : '' ?>Kedai Segar staff</title>
  <link rel="icon" href="../frontend/img/logo.svg">
  <link rel="stylesheet" href="../frontend/css/shop.css">
  <link rel="stylesheet" href="../frontend/css/staff.css">
</head>
<body>
  <header class="top"><div class="wrap">
    <a class="logo" href="../frontend/index.html"><img src="../frontend/img/logo.svg" alt="" width="36" height="36">Kedai Segar</a>
    <?php if ($inside): ?><form method="post"><?= $form ?><button name="do" value="logout">Log out</button></form><?php endif ?>
  </div></header>

  <main class="wrap staff">
  <?php if (!$inside): ?>
    <h1>Staff login</h1>
    <?php if ($message): ?><p class="error" role="alert"><?= safe($message) ?></p><?php endif ?>
    <?php if ($hash === '' && http_response_code() === 500): ?>
    <?php elseif ($hash === ''): ?>
      <p>No staff password has been set. On your computer, run set-password.bat. On Vercel, add STAFF_PASSWORD_HASH.</p>
    <?php else: ?>
      <form method="post" class="login"><?= $form ?>
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
        <button class="main" name="do" value="login">Log in</button>
      </form>
    <?php endif ?>
  <?php else: ?>
    <nav class="groups" aria-label="Staff pages">
      <?php foreach (PAGES as $key => $label): ?><a href="staff.php?page=<?= $key ?>"<?= $key === $page ? ' aria-current="page"' : '' ?>><?= $label ?></a><?php endforeach ?>
    </nav>
    <h1><?= PAGES[$page] ?></h1>
    <p class="message" role="status"><?= safe($message) ?></p>
    <?php if ($page === 'orders'): ?>
    <div id="live">
      <nav class="groups" aria-label="Order status">
        <?php foreach (TABS as $key => $label): ?><a href="staff.php?show=<?= $key ?>"<?= $key === $tab ? ' aria-current="page"' : '' ?>><?= $label ?> <b><?= $counts[$key] ?? 0 ?></b></a><?php endforeach ?>
      </nav>
      <?php if (!$orders): ?><p class="none"><?= $tab === 'placed' ? 'No new orders. This page checks for them every 20 seconds.' : 'Nothing here.' ?></p><?php endif ?>
      <div class="tickets">
      <?php foreach ($orders as $o): ?>
        <article class="ticket">
          <h2><?= safe($o['name']) ?></h2>
          <p>Order <?= $o['number'] ?>, <time datetime="<?= safe($o['created_at']) ?>"><?= safe($o['created_at']) ?></time></p>
          <p><b>Collect: <?= safe($o['slot']) ?></b></p>
          <?php if ($o['note'] !== ''): ?><p class="ask">Note: <?= safe($o['note']) ?></p><?php endif ?>
          <ul><?php foreach ($o['lines'] as $l): ?><li><span><?= $l['qty'] ?> × <?= safe($l['name']) ?></span><span><?= money($l['price'] * $l['qty']) ?></span></li><?php endforeach ?></ul>
          <?php if ($o['discount']): ?><p class="row"><span>Discount</span><span>−<?= money($o['discount']) ?></span></p><?php endif ?>
          <p class="row total"><span>Total</span><span><?= money($o['total']) ?></span></p>
          <form method="post" action="staff.php?show=<?= $tab ?>"><?= $form ?>
            <input type="hidden" name="number" value="<?= $o['number'] ?>">
            <input type="hidden" name="from" value="<?= $o['status'] ?>">
            <input type="hidden" name="do" value="status">
            <?php foreach (NEXT[$o['status']] as $i => $to): ?><button class="<?= $i ? 'plain' : 'main' ?>" name="to" value="<?= $to ?>"<?= $to === 'cancelled' ? ' data-ask="Cancel order ' . $o['number'] . '?"' : '' ?>><?= BUTTONS[$to] ?></button><?php endforeach ?>
          </form>
          <?php if (in_array($o['status'], ['collected', 'cancelled'], true)): ?>
          <form method="post" action="staff.php?show=<?= $tab ?>"><?= $form ?>
            <input type="hidden" name="number" value="<?= $o['number'] ?>">
            <button class="plain" name="do" value="delete" data-ask="Delete order <?= $o['number'] ?> for good? This cannot be undone.">Delete</button>
          </form>
          <?php endif ?>
        </article>
      <?php endforeach ?>
      </div>
    </div>
    <?php elseif ($page === 'products'): ?>
    <p>Change a price or count the shelf. When stock is 0, the shop shows “Sold out”.</p>
    <div class="shelf">
      <?php foreach ($products as $p): ?>
      <form method="post"><?= $form ?>
        <input type="hidden" name="id" value="<?= safe($p['id']) ?>">
        <input type="hidden" name="before" value="<?= $p['stock'] ?>">
        <img src="../frontend/photos/<?= safe($p['id']) ?>.jpg" alt="" width="64" height="64">
        <h2><?= safe($p['name']) ?><small><?= $p['stock'] === 0 ? 'Sold out' : ($p['stock'] <= 5 ? 'Running low' : safe($p['unit'])) ?></small></h2>
        <label>Price (RM) <input name="price" inputmode="decimal" value="<?= number_format($p['price'] / 100, 2, '.', '') ?>" required></label>
        <label>Stock <input name="stock" inputmode="numeric" value="<?= $p['stock'] ?>" required></label>
        <button class="plain" name="do" value="product" aria-label="Save <?= safe($p['name']) ?>">Save</button>
      </form>
      <?php endforeach ?>
    </div>
    <?php elseif ($page === 'sales'): ?>
    <p>Cancelled orders are not counted. Deleted orders are gone from these figures too.</p>
    <div class="figures">
      <div><b><?= money($sales['total']) ?></b>total sales</div>
      <div><b><?= $sales['orders'] ?></b><?= $sales['orders'] === 1 ? 'order' : 'orders' ?></div>
      <div><b><?= money($sales['orders'] ? (int) round($sales['total'] / $sales['orders']) : 0) ?></b>average order</div>
    </div>
    <div class="split">
      <?= bars('Last 7 days', $sales['days'], fn($day) => date('D j M', strtotime($day)), money(...)) ?>
      <?= bars('Best sellers', $sales['best'], fn($name) => $name, strval(...)) ?>
    </div>
    <?php else: ?>
    <form method="post" class="login"><?= $form ?>
      <label for="old">Current password</label><input type="password" id="old" name="old" autocomplete="current-password" required>
      <label for="new">New password, 10 characters or more</label><input type="password" id="new" name="new" autocomplete="new-password" minlength="10" required>
      <label for="again">New password again</label><input type="password" id="again" name="again" autocomplete="new-password" minlength="10" required>
      <button class="main" name="do" value="password">Change password</button>
    </form>
    <?php endif ?>
  <?php endif ?>
  </main>
  <script src="../frontend/js/staff.js"></script>
</body>
</html>
