<?php
// Opens the database, and creates it from schema.sql the first time.
function database(): PDO {
    $file = getenv('SEGAR_DB') ?: __DIR__ . '/data/shop.sqlite';
    $db = new PDO('sqlite:' . $file, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $db->exec('PRAGMA foreign_keys = ON');

    if (!hasTables($db)) {
        $db->exec('BEGIN IMMEDIATE');          // only one visitor may create it
        if (!hasTables($db)) $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
        $db->exec('COMMIT');
    }
    return $db;
}

function hasTables(PDO $db): bool {
    return (bool) $db->query("SELECT 1 FROM sqlite_master WHERE name = 'products'")->fetchColumn();
}
