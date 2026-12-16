<?php
/**
 * Database connection and first-run install.
 * On the first request the tables from database/schema.sql are created and filled with
 * the starting content from database/seed.json, so a fresh database needs no manual import.
 */
declare(strict_types=1);

const SCHEMA_VERSION = '7';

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
    // Same clock for PHP and MySQL (NOW(), CURDATE()), whatever the server's own time zone is
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    ensure_installed($pdo);
    return $pdo;
}

/**
 * Creates the tables, seeds content once and applies migrations. Cheap check on every request.
 * Migrations are idempotent (they check what already exists), so a half-finished run is safe to repeat.
 */
function ensure_installed(PDO $pdo): void
{
    $current = '0';
    try {
        $current = (string)$pdo->query("SELECT value FROM meta WHERE name = 'schema_version'")->fetchColumn();
        if ($current === SCHEMA_VERSION) return;
    } catch (PDOException) {
        // meta table missing: fresh database
    }
    $pdo->query("SELECT GET_LOCK('templato_migrate', 30)");
    try {
        $sql = (string)file_get_contents(ROOT . '/database/schema.sql');
        $sql = preg_replace('/^--.*$/m', '', $sql);
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            $pdo->exec($statement);
        }
        $seeded = $pdo->query("SELECT value FROM meta WHERE name = 'seeded'")->fetchColumn();
        if (!$seeded) seed_content($pdo);
        foreach (migrations() as $version => $migrate) {
            if ((int)$current < $version) $migrate($pdo);
        }
        $pdo->prepare("REPLACE INTO meta (name, value) VALUES ('schema_version', ?)")->execute([SCHEMA_VERSION]);
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('templato_migrate')");
    }
}

function column_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $stmt->execute([$table, $column]);
    return (bool)$stmt->fetchColumn();
}

function add_column(PDO $pdo, string $table, string $column, string $definition): void
{
    if (!column_exists($pdo, $table, $column)) $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
}

/** Adds the templates listed in a JSON file ([{slug, name, data}]) to the end of the catalog, published.
    Slugs that already exist are left untouched, so edits made in the admin are kept. */
function add_templates_from_file(PDO $pdo, string $file): void
{
    $list = json_decode((string)@file_get_contents($file), true);
    if (!is_array($list)) return;
    $exists = $pdo->prepare('SELECT 1 FROM templates WHERE slug = ?');
    $insert = $pdo->prepare('INSERT INTO templates (slug, name, sort_order, published, data) VALUES (?, ?, ?, 1, ?)');
    $order = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM templates')->fetchColumn();
    foreach ($list as $t) {
        if (empty($t['slug']) || empty($t['name']) || !is_array($t['data'] ?? null)) continue;
        $exists->execute([$t['slug']]);
        if ($exists->fetchColumn()) continue;
        $order += 10;
        $insert->execute([$t['slug'], $t['name'], $order, json_enc($t['data'])]);
    }
}

/** Schema changes after version 1, keyed by the version they bring the database to */
function migrations(): array
{
    return [
        2 => function (PDO $pdo): void {
            // Users: roles and profile
            add_column($pdo, 'users', 'role', "VARCHAR(20) NOT NULL DEFAULT 'admin'");
            add_column($pdo, 'users', 'name', "VARCHAR(120) NOT NULL DEFAULT ''");
            add_column($pdo, 'users', 'email', "VARCHAR(200) NOT NULL DEFAULT ''");
            add_column($pdo, 'users', 'active', 'TINYINT(1) NOT NULL DEFAULT 1');
            // Leads (contact form messages)
            add_column($pdo, 'messages', 'status', "VARCHAR(20) NOT NULL DEFAULT 'new'");
            add_column($pdo, 'messages', 'assigned_to', 'INT UNSIGNED NULL');
            add_column($pdo, 'messages', 'phone', "VARCHAR(60) NOT NULL DEFAULT ''");
            add_column($pdo, 'messages', 'value', 'INT NULL');
            add_column($pdo, 'messages', 'source_page', "VARCHAR(255) NOT NULL DEFAULT ''");
            add_column($pdo, 'messages', 'referrer', "VARCHAR(255) NOT NULL DEFAULT ''");
            add_column($pdo, 'messages', 'utm', "VARCHAR(255) NOT NULL DEFAULT ''");
            add_column($pdo, 'messages', 'sort_pos', 'INT NOT NULL DEFAULT 0');
            add_column($pdo, 'messages', 'updated_at', 'DATETIME NULL');
            $pdo->exec("CREATE TABLE IF NOT EXISTS lead_events (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                lead_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NULL,
                type VARCHAR(20) NOT NULL,
                body TEXT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY lead (lead_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            // Statistics (cookieless page views)
            $pdo->exec("CREATE TABLE IF NOT EXISTS page_views (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                day DATE NOT NULL,
                path VARCHAR(255) NOT NULL,
                referrer_host VARCHAR(190) NOT NULL DEFAULT '',
                utm_source VARCHAR(100) NOT NULL DEFAULT '',
                utm_medium VARCHAR(100) NOT NULL DEFAULT '',
                utm_campaign VARCHAR(100) NOT NULL DEFAULT '',
                device VARCHAR(10) NOT NULL DEFAULT '',
                country CHAR(2) NOT NULL DEFAULT '',
                visitor CHAR(16) NOT NULL,
                KEY day_path (day, path),
                KEY day_visitor (day, visitor)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            // Cached API answers (Google reports) and the admin activity log
            $pdo->exec("CREATE TABLE IF NOT EXISTS cache (
                k VARCHAR(190) PRIMARY KEY,
                v LONGTEXT NOT NULL,
                expires_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS activity (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NULL,
                action VARCHAR(40) NOT NULL,
                subject VARCHAR(190) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            // Existing messages: read ones count as "in progress", unread ones as "new"
            $pdo->exec("UPDATE messages SET status = IF(is_read = 1, 'contacted', 'new'), updated_at = created_at WHERE updated_at IS NULL");
            $pdo->exec("INSERT INTO lead_events (lead_id, type, body, created_at) SELECT id, 'created', 'Kontakt formasi orqali keldi', created_at FROM messages m WHERE NOT EXISTS (SELECT 1 FROM lead_events e WHERE e.lead_id = m.id)");
        },
        3 => function (PDO $pdo): void {
            // Two-factor authentication (authenticator apps)
            add_column($pdo, 'users', 'totp_secret', 'VARCHAR(64) NULL');
            add_column($pdo, 'users', 'totp_enabled', 'TINYINT(1) NOT NULL DEFAULT 0');
            add_column($pdo, 'users', 'totp_last_step', 'BIGINT NULL');
            add_column($pdo, 'users', 'recovery_codes', 'TEXT NULL');
        },
        4 => function (PDO $pdo): void {
            // Detailed statistics: browser, OS, visits (sessions) and new vs returning visitors
            add_column($pdo, 'page_views', 'browser', "VARCHAR(20) NOT NULL DEFAULT ''");
            add_column($pdo, 'page_views', 'os', "VARCHAR(20) NOT NULL DEFAULT ''");
            add_column($pdo, 'page_views', 'vkey', "CHAR(16) NOT NULL DEFAULT ''");
            add_column($pdo, 'page_views', 'sid', "CHAR(12) NOT NULL DEFAULT ''");
            add_column($pdo, 'page_views', 'is_return', 'TINYINT(1) NOT NULL DEFAULT 0');
            try { $pdo->exec('ALTER TABLE page_views ADD KEY visitor_time (visitor, created_at)'); } catch (PDOException $e) {}
            try { $pdo->exec('ALTER TABLE page_views ADD KEY vkey_day (vkey, day)'); } catch (PDOException $e) {}
            try { $pdo->exec('ALTER TABLE page_views ADD KEY sid (sid)'); } catch (PDOException $e) {}
            // Old views get one visit per visitor and day
            $pdo->exec("UPDATE page_views SET sid = LEFT(SHA2(CONCAT(day, visitor), 256), 12) WHERE sid = ''");
        },
        5 => function (PDO $pdo): void {
            // The hero film (public/video) goes live on the home page, unless a video was already set in the admin
            $json = $pdo->query("SELECT data FROM pages WHERE name = 'home'")->fetchColumn();
            if ($json === false) return;
            $home = json_decode((string)$json, true) ?: [];
            if (!empty($home['hero']['video'])) return;
            $home['hero']['video'] = '/video/templato-hero.mp4';
            $home['hero']['image'] = '/img/home/hero/templato-hero-poster.webp';
            $pdo->prepare("UPDATE pages SET data = ? WHERE name = 'home'")->execute([json_enc($home)]);
        },
        6 => function (PDO $pdo): void {
            // New Framer templates (December 2026): added once, skipped if the slug already exists
            add_templates_from_file($pdo, ROOT . '/database/templates-2026-12.json');
        },
        7 => function (PDO $pdo): void {
            // Home "Latest templates": Cayenne, Souffle, Bergamot first, in place of Palazzo, Praline and Jewelia
            $json = $pdo->query("SELECT data FROM pages WHERE name = 'home'")->fetchColumn();
            if ($json === false) return;
            $home = json_decode((string)$json, true) ?: [];
            $new = ['cayenne', 'souffle', 'bergamot'];
            $keep = array_values(array_filter((array)($home['featured'] ?? []), fn($s) => !in_array($s, array_merge($new, ['palazzo', 'praline', 'jewelia']), true)));
            $home['featured'] = array_merge($new, $keep);
            $pdo->prepare("UPDATE pages SET data = ? WHERE name = 'home'")->execute([json_enc($home)]);
        },
    ];
}

/** Small key-value cache in the database (used for Google reports) */
function cache_get(string $key): mixed
{
    $stmt = db()->prepare('SELECT v FROM cache WHERE k = ? AND expires_at > NOW()');
    $stmt->execute([$key]);
    $v = $stmt->fetchColumn();
    return $v === false ? null : json_decode($v, true);
}

function cache_set(string $key, mixed $value, int $ttl): void
{
    db()->prepare('REPLACE INTO cache (k, v, expires_at) VALUES (?, ?, NOW() + INTERVAL ? SECOND)')->execute([$key, json_enc($value), $ttl]);
}

function cache_forget(string $prefix): void
{
    db()->prepare('DELETE FROM cache WHERE k LIKE ?')->execute([$prefix . '%']);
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
