<?php
// The private page where the shop sees its orders. It needs the staff password.
declare(strict_types=1);
require __DIR__ . '/database.php';
require __DIR__ . '/orders.php';

ini_set('display_errors', '0');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

const TABS = ['placed' => 'New', 'ready' => 'Ready', 'collected' => 'Collected', 'cancelled' => 'Cancelled'];
const BUTTONS = ['ready' => 'Ready to collect', 'collected' => 'Collected', 'cancelled' => 'Cancel', 'placed' => 'Back to new'];

function safe($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function money(int $sen): string { return 'RM ' . number_format($sen / 100, 2, '.', ''); }
function go(string $tab = 'placed'): never { header('Location: staff.php?show=' . $tab, true, 303); exit; }

$https = ($_SERVER['HTTPS'] ?? 'off') !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_name('segar_staff');
session_set_cookie_params(['httponly' => true, 'secure' => $https, 'samesite' => 'Strict', 'path' => strtok($_SERVER['SCRIPT_NAME'], '?')]);
ini_set('session.use_strict_mode', '1');
session_start();
$_SESSION['form'] ??= bin2hex(random_bytes(16));

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
$hash = '';
$orders = $counts = [];
$inside = false;
$tab = isset(TABS[$_GET['show'] ?? '']) ? $_GET['show'] : 'placed';

try {
    $hash = config()['staff_password'] ?? '';
    // Being logged in is tied to the password, so changing it logs everyone out
    $inside = $hash !== '' && hash_equals(hash('sha256', $hash), $_SESSION['staff'] ?? '') && ($_SESSION['seen'] ?? 0) > time() - 7200;
    // The automatic check every 20 seconds does not count as being here
    if ($inside && !isset($_GET['quiet'])) $_SESSION['seen'] = time();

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
            $_SESSION['message'] = $done ? "Order $number moved to " . TABS[$_POST['to']] . '.' : "Order $number has already changed. This is the latest list.";
            go($tab);
        }
        if ($inside && $do === 'delete') {
            $number = (int) ($_POST['number'] ?? 0);
            $_SESSION['message'] = deleteOrder(database(), $number) ? "Order $number deleted." : "Order $number could not be deleted.";
            go($tab);
        }
        go();
    }

    if ($inside) {
        $db = database();
        $counts = $db->query('SELECT status, COUNT(*) FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
        $orders = listOrders($db, $tab);
    }
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    $message = 'The database is not answering. Check the database details in backend/config.php.';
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
    <?php if ($hash === ''): ?>
      <p>No staff password has been set. Run set-password.bat on your computer first.</p>
    <?php else: ?>
      <form method="post" class="login"><?= $form ?>
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
        <button class="main" name="do" value="login">Log in</button>
      </form>
    <?php endif ?>
  <?php else: ?>
    <h1>Orders</h1>
    <p class="message" role="status"><?= safe($message) ?></p>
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
  <?php endif ?>
  </main>
  <script src="../frontend/js/staff.js"></script>
</body>
</html>
