<?php
/**
 * Built-in, cookieless statistics.
 * Each page view stores the path, referrer host, UTM tags, device, browser, OS, country (looked up
 * locally, see geoip.php), a visit id and two hashes: a daily visitor hash (daily-rotated salt + IP +
 * browser) and a long-term key (permanent secret + IP + browser) used only to tell new and returning
 * visitors apart. Neither can be turned back into an IP; the IP is never stored and no cookie is set.
 */
declare(strict_types=1);

const BOT_UA = '/bot|crawl|spider|slurp|mediapartners|facebookexternalhit|embedly|preview|headless|lighthouse|pagespeed|pingdom|uptime|monitor|curl|wget|python|httpclient|java\/|go-http|okhttp|axios|node-fetch|scrapy|semrush|ahrefs|yandex(?!browser)|bingpreview/i';

function track_view(string $path): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || preg_match(BOT_UA, $ua)) return;
    if (!empty($_COOKIE['tpl_staff'])) return; // logged-in staff are not visitors
    $purpose = strtolower(($_SERVER['HTTP_SEC_PURPOSE'] ?? '') . ($_SERVER['HTTP_PURPOSE'] ?? '') . ($_SERVER['HTTP_X_MOZ'] ?? ''));
    if (str_contains($purpose, 'prefetch') || str_contains($purpose, 'prerender')) return;

    try {
        $day = date('Y-m-d');
        $visitor = substr(hash('sha256', daily_salt($day) . '|' . client_ip() . '|' . $ua), 0, 16);
        $ref = '';
        $refUrl = (string)($_SERVER['HTTP_REFERER'] ?? '');
        if ($refUrl !== '') {
            $host = strtolower((string)parse_url($refUrl, PHP_URL_HOST));
            $own = strtolower((string)parse_url(site_url(), PHP_URL_HOST));
            $host = preg_replace('/^(www\.|m\.|l\.|lm\.)/', '', $host);
            if ($host !== '' && $host !== preg_replace('/^www\./', '', $own) && $host !== strtolower((string)($_SERVER['HTTP_HOST'] ?? ''))) $ref = substr($host, 0, 190);
        }
        $utm = fn(string $k) => mb_substr(trim((string)($_GET[$k] ?? '')), 0, 100);
        $device = preg_match('/iPad|Tablet|Android(?!.*Mobile)/i', $ua) ? 'tablet' : (preg_match('/Mobi|iPhone|Android/i', $ua) ? 'mobile' : 'desktop');
        $country = strtoupper(substr((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? $_SERVER['GEOIP_COUNTRY_CODE'] ?? ''), 0, 2));
        if (!preg_match('/^[A-Z]{2}$/', $country) || $country === 'XX') $country = geo_country(client_ip());
        [$browser, $os] = ua_parse($ua);
        // Long-term key (same person on later days) from a permanent secret: lets us tell new and returning
        // visitors apart without a cookie; it cannot be turned back into an IP either.
        $vkey = substr(hash('sha256', stats_secret() . '|' . client_ip() . '|' . $ua), 0, 16);
        // A visit continues while the same visitor opens pages less than 30 minutes apart
        $last = db()->prepare('SELECT sid, is_return FROM page_views WHERE visitor = ? AND created_at > (NOW() - INTERVAL 30 MINUTE) ORDER BY id DESC LIMIT 1');
        $last->execute([$visitor]);
        $prev = $last->fetch();
        if ($prev && $prev['sid'] !== '') {
            [$sid, $return] = [$prev['sid'], (int)$prev['is_return']];
        } else {
            $sid = bin2hex(random_bytes(6));
            $seen = db()->prepare('SELECT 1 FROM page_views WHERE vkey = ? AND created_at < (NOW() - INTERVAL 30 MINUTE) LIMIT 1');
            $seen->execute([$vkey]);
            $return = $seen->fetchColumn() ? 1 : 0;
        }
        db()->prepare('INSERT INTO page_views (day, path, referrer_host, utm_source, utm_medium, utm_campaign, device, country, visitor, browser, os, vkey, sid, is_return) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$day, mb_substr($path, 0, 255), $ref, $utm('utm_source'), $utm('utm_medium'), $utm('utm_campaign'), $device, $country, $visitor, $browser, $os, $vkey, $sid, $return]);
        if (random_int(1, 500) === 1) db()->exec('DELETE FROM page_views WHERE day < (CURDATE() - INTERVAL 400 DAY)');
    } catch (Throwable $e) {
        error_log('Templato stats: ' . $e->getMessage()); // statistics must never break a page
    }
}

/** Browser and operating system names from the user agent */
function ua_parse(string $ua): array
{
    $browser = match (true) {
        (bool)preg_match('/YaBrowser/i', $ua) => 'Yandex Browser',
        (bool)preg_match('/Edg(e|A|iOS)?\//i', $ua) => 'Edge',
        (bool)preg_match('/OPR\/|Opera/i', $ua) => 'Opera',
        (bool)preg_match('/SamsungBrowser/i', $ua) => 'Samsung Internet',
        (bool)preg_match('/Telegram/i', $ua) => 'Telegram',
        (bool)preg_match('/Instagram/i', $ua) => 'Instagram',
        (bool)preg_match('/FBAN|FBAV/i', $ua) => 'Facebook',
        (bool)preg_match('/Firefox|FxiOS/i', $ua) => 'Firefox',
        (bool)preg_match('/Chrome|CriOS/i', $ua) => 'Chrome',
        (bool)preg_match('/Safari/i', $ua) => 'Safari',
        default => 'Boshqa',
    };
    $os = match (true) {
        (bool)preg_match('/iPhone|iPad|iPod/i', $ua) => 'iOS',
        (bool)preg_match('/Android/i', $ua) => 'Android',
        (bool)preg_match('/Windows/i', $ua) => 'Windows',
        (bool)preg_match('/Mac OS X|Macintosh/i', $ua) => 'macOS',
        (bool)preg_match('/CrOS/i', $ua) => 'ChromeOS',
        (bool)preg_match('/Linux/i', $ua) => 'Linux',
        default => 'Boshqa',
    };
    return [$browser, $os];
}

/** Permanent random secret for the long-term visitor key */
function stats_secret(): string
{
    static $s = null;
    if ($s !== null) return $s;
    $stmt = db()->prepare("SELECT value FROM meta WHERE name = 'stats_secret'");
    $stmt->execute();
    $s = (string)$stmt->fetchColumn();
    if ($s === '') {
        db()->prepare("INSERT IGNORE INTO meta (name, value) VALUES ('stats_secret', ?)")->execute([bin2hex(random_bytes(16))]);
        $stmt->execute();
        $s = (string)$stmt->fetchColumn();
    }
    return $s;
}

function daily_salt(string $day): string
{
    $key = 'salt_' . $day;
    $stmt = db()->prepare('SELECT value FROM meta WHERE name = ?');
    $stmt->execute([$key]);
    $salt = $stmt->fetchColumn();
    if ($salt) return (string)$salt;
    $salt = bin2hex(random_bytes(16));
    db()->prepare('INSERT IGNORE INTO meta (name, value) VALUES (?, ?)')->execute([$key, $salt]);
    db()->prepare("DELETE FROM meta WHERE name LIKE 'salt\\_%' AND name < ?")->execute(['salt_' . date('Y-m-d', strtotime('-2 days'))]);
    $stmt->execute([$key]);
    return (string)$stmt->fetchColumn();
}

/* ---------------- Queries for the admin ---------------- */

/** Visitors are counted per day (the hash changes daily), then summed over the range */
function stats_totals(string $from, string $to): array
{
    $stmt = db()->prepare('SELECT COUNT(*) views, COUNT(DISTINCT day, visitor) visitors FROM page_views WHERE day BETWEEN ? AND ?');
    $stmt->execute([$from, $to]);
    $r = $stmt->fetch() ?: ['views' => 0, 'visitors' => 0];
    $leads = db()->prepare("SELECT COUNT(*) FROM messages WHERE status <> 'spam' AND created_at BETWEEN ? AND ?");
    $leads->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
    $r['leads'] = (int)$leads->fetchColumn();
    $r['views'] = (int)$r['views'];
    $r['visitors'] = (int)$r['visitors'];
    $r['conversion'] = $r['visitors'] ? round($r['leads'] / $r['visitors'] * 100, 1) : 0;
    $pages = db()->prepare('SELECT COUNT(*) / NULLIF(COUNT(DISTINCT day, visitor), 0) FROM page_views WHERE day BETWEEN ? AND ?');
    $pages->execute([$from, $to]);
    $r['per_visit'] = round((float)$pages->fetchColumn(), 1);
    return $r;
}

/** Daily views and visitors, with empty days filled in */
function stats_daily(string $from, string $to): array
{
    $stmt = db()->prepare('SELECT day, COUNT(*) views, COUNT(DISTINCT visitor) visitors FROM page_views WHERE day BETWEEN ? AND ? GROUP BY day');
    $stmt->execute([$from, $to]);
    $by = [];
    foreach ($stmt->fetchAll() as $r) $by[$r['day']] = [(int)$r['views'], (int)$r['visitors']];
    $out = [];
    for ($d = strtotime($from); $d <= strtotime($to); $d += 86400) {
        $k = date('Y-m-d', $d);
        $out[$k] = $by[$k] ?? [0, 0];
    }
    return $out;
}

/** Top values of one column: [value => views] */
function stats_top(string $column, string $from, string $to, int $limit = 10): array
{
    $allowed = ['path', 'referrer_host', 'utm_source', 'utm_campaign', 'device', 'country'];
    if (!in_array($column, $allowed, true)) return [];
    $stmt = db()->prepare("SELECT $column k, COUNT(*) n FROM page_views WHERE day BETWEEN ? AND ? AND $column <> '' GROUP BY $column ORDER BY n DESC LIMIT " . (int)$limit);
    $stmt->execute([$from, $to]);
    $out = [];
    foreach ($stmt->fetchAll() as $r) $out[(string)$r['k']] = (int)$r['n'];
    return $out;
}

/** Readable name for a site path */
function page_label(string $path): string
{
    static $names = null;
    if ($names === null) {
        $names = ['/' => 'Bosh sahifa', '/templates' => 'Templates', '/launch' => 'Launch', '/articles' => 'Articles', '/contact' => 'Contact'];
        foreach (templates(true) as $t) $names['/templates/' . $t['slug']] = 'Template: ' . $t['name'];
        foreach (articles(true) as $a) $names['/articles/' . $a['slug']] = 'Maqola: ' . $a['title'];
    }
    return $names[$path] ?? $path;
}

/* ---------------- Detailed review (filters, visits) ---------------- */

/** Filters the admin can click: [query key => column] */
const STAT_FILTERS = ['country' => 'country', 'ref' => 'referrer_host', 'utm' => 'utm_source', 'page' => 'path', 'device' => 'device', 'browser' => 'browser', 'os' => 'os'];

/** Active filters from the query string */
function stats_filters(): array
{
    $f = [];
    foreach (STAT_FILTERS as $k => $col) {
        if (isset($_GET[$k]) && is_string($_GET[$k]) && mb_strlen($_GET[$k]) <= 255) $f[$k] = $_GET[$k];
    }
    if (in_array($_GET['visitor'] ?? '', ['new', 'return'], true)) $f['visitor'] = $_GET['visitor'];
    return $f;
}

/** WHERE clause (without the word) and parameters for a date range plus filters; $alias prefixes columns */
function stats_where(string $from, string $to, array $f, string $alias = ''): array
{
    $a = $alias !== '' ? $alias . '.' : '';
    $sql = $a . 'day BETWEEN ? AND ?';
    $params = [$from, $to];
    foreach (STAT_FILTERS as $k => $col) {
        if (!array_key_exists($k, $f)) continue;
        $sql .= ' AND ' . $a . $col . ' = ?';
        $params[] = $f[$k] === '-' ? '' : $f[$k];
    }
    if (($f['visitor'] ?? '') !== '') $sql .= ' AND ' . $a . 'is_return = ' . ($f['visitor'] === 'return' ? 1 : 0);
    return [$sql, $params];
}

function stats_summary(string $from, string $to, array $f): array
{
    [$w, $p] = stats_where($from, $to, $f);
    $stmt = db()->prepare("SELECT COUNT(*) views, COUNT(DISTINCT day, visitor) people, COUNT(DISTINCT sid) visits,
        COUNT(DISTINCT IF(is_return = 1, sid, NULL)) return_visits FROM page_views WHERE $w");
    $stmt->execute($p);
    $r = array_map('intval', $stmt->fetch() ?: ['views' => 0, 'people' => 0, 'visits' => 0, 'return_visits' => 0]);
    $s = db()->prepare("SELECT AVG(n) pages, AVG(d) dur, AVG(n = 1) bounce FROM (SELECT COUNT(*) n, TIMESTAMPDIFF(SECOND, MIN(created_at), MAX(created_at)) d FROM page_views WHERE $w GROUP BY sid) v");
    $s->execute($p);
    $v = $s->fetch() ?: [];
    $r['pages'] = round((float)($v['pages'] ?? 0), 1);
    $r['duration'] = (int)round((float)($v['dur'] ?? 0));
    $r['bounce'] = (int)round((float)($v['bounce'] ?? 0) * 100);
    $leads = db()->prepare("SELECT COUNT(*) FROM messages WHERE status <> 'spam' AND created_at BETWEEN ? AND ?");
    $leads->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
    $r['leads'] = (int)$leads->fetchColumn();
    return $r;
}

/** Rows of one column: [[key, people, visits, views], ...] */
function stats_breakdown(string $column, string $from, string $to, array $f, int $limit = 10): array
{
    if (!in_array($column, STAT_FILTERS, true)) return [];
    [$w, $p] = stats_where($from, $to, $f);
    $stmt = db()->prepare("SELECT $column k, COUNT(DISTINCT day, visitor) people, COUNT(DISTINCT sid) visits, COUNT(*) views FROM page_views WHERE $w GROUP BY $column ORDER BY people DESC, views DESC LIMIT " . (int)$limit);
    $stmt->execute($p);
    return array_map(fn($r) => [(string)$r['k'], (int)$r['people'], (int)$r['visits'], (int)$r['views']], $stmt->fetchAll());
}

/** Pages where visits started */
function stats_entries(string $from, string $to, array $f, int $limit = 10): array
{
    [$w, $p] = stats_where($from, $to, $f);
    $stmt = db()->prepare("SELECT v.path k, COUNT(*) visits FROM page_views v JOIN (SELECT MIN(id) id FROM page_views WHERE $w GROUP BY sid) s ON s.id = v.id GROUP BY v.path ORDER BY visits DESC LIMIT " . (int)$limit);
    $stmt->execute($p);
    return array_map(fn($r) => [(string)$r['k'], (int)$r['visits']], $stmt->fetchAll());
}

/** Views and people per hour of day (site time zone) */
function stats_hours(string $from, string $to, array $f): array
{
    [$w, $p] = stats_where($from, $to, $f);
    $stmt = db()->prepare("SELECT HOUR(created_at) h, COUNT(*) views, COUNT(DISTINCT day, visitor) people FROM page_views WHERE $w GROUP BY h");
    $stmt->execute($p);
    $out = array_fill(0, 24, [0, 0]);
    foreach ($stmt->fetchAll() as $r) $out[(int)$r['h']] = [(int)$r['views'], (int)$r['people']];
    return $out;
}

function stats_daily_f(string $from, string $to, array $f): array
{
    [$w, $p] = stats_where($from, $to, $f);
    $stmt = db()->prepare("SELECT day, COUNT(*) views, COUNT(DISTINCT visitor) people FROM page_views WHERE $w GROUP BY day");
    $stmt->execute($p);
    $by = [];
    foreach ($stmt->fetchAll() as $r) $by[$r['day']] = [(int)$r['views'], (int)$r['people']];
    $out = [];
    for ($d = strtotime($from); $d <= strtotime($to); $d += 86400) $out[date('Y-m-d', $d)] = $by[date('Y-m-d', $d)] ?? [0, 0];
    return $out;
}

/** People on the site in the last 5 minutes */
function stats_live(): int
{
    return (int)db()->query('SELECT COUNT(DISTINCT visitor) FROM page_views WHERE created_at > (NOW() - INTERVAL 5 MINUTE)')->fetchColumn();
}

/** Visit log: one row per visit with its pages in order */
function stats_visits(string $from, string $to, array $f, int $limit, int $offset): array
{
    [$w, $p] = stats_where($from, $to, $f);
    $total = db()->prepare("SELECT COUNT(DISTINCT sid) FROM page_views WHERE $w");
    $total->execute($p);
    $stmt = db()->prepare("SELECT sid, MIN(id) first_id, MIN(created_at) started, MAX(created_at) ended, COUNT(*) n FROM page_views WHERE $w GROUP BY sid ORDER BY started DESC LIMIT " . (int)$limit . ' OFFSET ' . (int)$offset);
    $stmt->execute($p);
    $visits = $stmt->fetchAll();
    if (!$visits) return [(int)$total->fetchColumn(), []];
    $sids = array_column($visits, 'sid');
    $in = implode(',', array_fill(0, count($sids), '?'));
    $rows = db()->prepare("SELECT id, sid, created_at, path, referrer_host, utm_source, utm_campaign, device, country, browser, os, is_return FROM page_views WHERE sid IN ($in) ORDER BY id");
    $rows->execute($sids);
    $pages = [];
    foreach ($rows->fetchAll() as $r) $pages[$r['sid']][] = $r;
    foreach ($visits as &$v) {
        $v['pages'] = $pages[$v['sid']] ?? [];
        $v['first'] = $v['pages'][0] ?? [];
    }
    return [(int)$total->fetchColumn(), $visits];
}

/** Readable traffic source for a referrer host / UTM source */
function source_label(string $host, string $utm = ''): string
{
    if ($utm !== '') return ucfirst($utm) . ' (UTM)';
    if ($host === '') return 'To\'g\'ridan-to\'g\'ri';
    $known = ['google' => 'Google', 'bing.com' => 'Bing', 'yandex' => 'Yandex', 'duckduckgo' => 'DuckDuckGo', 'instagram' => 'Instagram', 'facebook' => 'Facebook',
        't.me' => 'Telegram', 'telegram' => 'Telegram', 'linkedin' => 'LinkedIn', 't.co' => 'X (Twitter)', 'x.com' => 'X (Twitter)', 'twitter' => 'X (Twitter)',
        'youtube' => 'YouTube', 'framer.com' => 'Framer', 'dribbble' => 'Dribbble', 'behance' => 'Behance', 'chatgpt' => 'ChatGPT', 'perplexity' => 'Perplexity'];
    foreach ($known as $needle => $name) if (str_contains($host, $needle)) return $name . ($name === $host ? '' : ' · ' . $host);
    return $host;
}
