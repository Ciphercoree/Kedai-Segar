<?php
// Opens the database, and creates the tables on the first visit.
//   On Vercel:            Postgres, using the DATABASE_URL setting
//   On your own computer: one SQLite file in the data folder

function database(): PDO {
    static $db = null;                         // one connection for the whole request
    if ($db) return $db;

    $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 8];
    $url = getenv('DATABASE_URL_UNPOOLED') ?: getenv('DATABASE_URL');
    if ($url) {
        $db = openPostgres($url, $options);
    } elseif (getenv('VERCEL')) {
        throw new RuntimeException('DATABASE_URL is not set.');
    } else {
        $db = new PDO('sqlite:' . (getenv('SEGAR_DB') ?: __DIR__ . '/data/shop.sqlite'), null, null, $options);
        $db->exec('PRAGMA foreign_keys = ON');
    }
    if (!isReady($db)) createTables($db, (bool) $url);
    return $db;
}

function openPostgres(string $url, array $options): PDO {
    $part = parse_url($url);
    parse_str($part['query'] ?? '', $query);
    $dsn = "pgsql:host={$part['host']};port=" . ($part['port'] ?? 5432) . ';dbname=' . ltrim($part['path'], '/')
         . ';sslmode=' . ($query['sslmode'] ?? 'require');
    // Neon needs its endpoint name when the Postgres library is an older one
    if (str_ends_with($part['host'], '.neon.tech')) $dsn .= ";options='endpoint=" . explode('.', $part['host'])[0] . "'";
    return new PDO($dsn, rawurldecode($part['user']), rawurldecode($part['pass'] ?? ''), $options);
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
function createTables(PDO $db, bool $postgres): void {
    $db->exec($postgres ? 'BEGIN' : 'BEGIN IMMEDIATE');
    if ($postgres) $db->query('SELECT pg_advisory_xact_lock(1001)')->fetchAll();
    if (!$db->query($postgres ? "SELECT to_regclass('products')" : "SELECT name FROM sqlite_master WHERE name = 'products'")->fetchColumn()) {
        foreach ([$postgres ? 'schema.pgsql.sql' : 'schema.sql', 'products.sql'] as $file) {
            $sql = preg_replace('/--.*$/m', '', file_get_contents(__DIR__ . '/' . $file));
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) $db->exec($statement);
        }
    }
    $db->exec('COMMIT');
}

// ----- Settings -----
function setting(string $name): ?string {
    $find = database()->prepare('SELECT value FROM settings WHERE name = ?');
    $find->execute([$name]);
    return $find->fetchColumn() ?: null;
}
function saveSetting(string $name, string $value): void {
    database()->prepare('INSERT INTO settings (name, value) VALUES (?, ?) ON CONFLICT (name) DO UPDATE SET value = excluded.value')->execute([$name, $value]);
}

// The staff password, scrambled. One changed on the staff page wins over the first one.
function staffPassword(): string {
    $file = getenv('SEGAR_CONFIG') ?: __DIR__ . '/config.php';
    $config = is_file($file) ? require $file : [];
    return setting('staff_password') ?? (getenv('STAFF_PASSWORD_HASH') ?: ($config['staff_password'] ?? ''));
}

// Vercel puts the visitor's address in this header. Elsewhere the header could be faked, so it is ignored.
function visitorAddress(): string {
    return getenv('VERCEL') ? ($_SERVER['HTTP_X_VERCEL_FORWARDED_FOR'] ?? '') : ($_SERVER['REMOTE_ADDR'] ?? '');
}

// Has this visitor done something too often? Addresses are stored scrambled.
function attemptKey(string $action): string {
    return $action . ':' . substr(hash('sha256', visitorAddress()), 0, 32);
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
