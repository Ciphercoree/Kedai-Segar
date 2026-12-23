<?php
// Opens the database, and creates the tables on the first visit.

// config.php is written by prepare-upload.bat or set-password.bat. It is never put on GitHub.
function config(): array {
    $file = getenv('SEGAR_CONFIG') ?: __DIR__ . '/config.php';
    return is_file($file) ? require $file : [];
}

function database(): PDO {
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ];
    $host = config()['database'] ?? null;
    if ($host) {                               // a web host: MySQL or MariaDB
        $db = new PDO("mysql:host={$host['host']};dbname={$host['name']};charset=utf8mb4", $host['user'], $host['password'], $options);
    } else {                                   // your own computer: one SQLite file
        $db = new PDO('sqlite:' . (getenv('SEGAR_DB') ?: __DIR__ . '/data/shop.sqlite'), null, null, $options);
        $db->exec('PRAGMA foreign_keys = ON');
    }
    if (!isReady($db)) createTables($db, (bool) $host);
    return $db;
}

function isReady(PDO $db): bool {
    try {
        return (bool) $db->query('SELECT COUNT(*) FROM products')->fetchColumn();
    } catch (PDOException) {
        return false;                          // the table is not there yet
    }
}

// The lock lets only one visitor create the tables. The products go in last,
// so a shop with products is a shop that is ready.
function createTables(PDO $db, bool $mysql): void {
    if ($mysql) $db->query("SELECT GET_LOCK('segar_setup', 10)")->fetchAll();
    else $db->exec('BEGIN IMMEDIATE');
    if (!isReady($db)) {
        foreach ([$mysql ? 'schema.mysql.sql' : 'schema.sql', 'products.sql'] as $file) {
            $sql = preg_replace('/--.*$/m', '', file_get_contents(__DIR__ . '/' . $file));
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) $db->exec($statement);
        }
    }
    if ($mysql) $db->query("SELECT RELEASE_LOCK('segar_setup')")->fetchAll();
    else $db->exec('COMMIT');
}

// Has this visitor done something too often? Addresses are stored scrambled.
function attemptKey(string $action): string {
    return $action . ':' . substr(hash('sha256', $_SERVER['REMOTE_ADDR'] ?? ''), 0, 32);
}
function tooMany(PDO $db, string $action, int $limit, int $seconds): bool {
    $db->prepare('DELETE FROM attempts WHERE at < ?')->execute([time() - 3600]);
    $count = $db->prepare('SELECT COUNT(*) FROM attempts WHERE action = ? AND at > ?');
    $count->execute([attemptKey($action), time() - $seconds]);
    return $count->fetchColumn() >= $limit;
}
function addAttempt(PDO $db, string $action): void {
    $db->prepare('INSERT INTO attempts (action, at) VALUES (?, ?)')->execute([attemptKey($action), time()]);
}
