<?php
/**
 * Database connection and first-run install.
 * On the first request the tables from database/schema.sql are created and filled with
 * the starting content from database/seed.json, so a fresh database needs no manual import.
 */
declare(strict_types=1);

const SCHEMA_VERSION = '1';

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = config('db');
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], (int)($c['port'] ?? 3306), $c['name']);
    try {
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        error_log('Templato DB connection failed: ' . $e->getMessage());
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Could not connect to the database. Check the 'db' settings in config.php.";
        exit;
    }
    ensure_installed($pdo);
    return $pdo;
}

/** Creates the tables and seeds content once. Cheap check on every request. */
function ensure_installed(PDO $pdo): void
{
    try {
        $v = $pdo->query("SELECT value FROM meta WHERE name = 'schema_version'")->fetchColumn();
        if ($v === SCHEMA_VERSION) return;
    } catch (PDOException) {
        // meta table missing: fresh database
    }
    $sql = (string)file_get_contents(ROOT . '/database/schema.sql');
    $sql = preg_replace('/^--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        $pdo->exec($statement);
    }
    $seeded = $pdo->query("SELECT value FROM meta WHERE name = 'seeded'")->fetchColumn();
    if (!$seeded) seed_content($pdo);
    $pdo->prepare("REPLACE INTO meta (name, value) VALUES ('schema_version', ?)")->execute([SCHEMA_VERSION]);
}

function seed_content(PDO $pdo): void
{
    $seed = json_decode((string)file_get_contents(ROOT . '/database/seed.json'), true);
    $pdo->beginTransaction();
    $t = $pdo->prepare('INSERT IGNORE INTO templates (slug, name, sort_order, data) VALUES (?, ?, ?, ?)');
    foreach ($seed['templates'] as $row) {
        $t->execute([$row['slug'], $row['name'], $row['sort_order'], json_encode($row['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    }
    $a = $pdo->prepare('INSERT IGNORE INTO articles (slug, title, category, date, data) VALUES (?, ?, ?, ?, ?)');
    foreach ($seed['articles'] as $row) {
        $a->execute([$row['slug'], $row['title'], $row['category'], $row['date'], json_encode($row['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    }
    $p = $pdo->prepare('INSERT IGNORE INTO pages (name, data) VALUES (?, ?)');
    foreach ($seed['pages'] as $name => $data) {
        $p->execute([$name, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    }
    $pdo->exec("REPLACE INTO meta (name, value) VALUES ('seeded', '1')");
    $pdo->commit();
}

function json_enc(mixed $data): string
{
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
