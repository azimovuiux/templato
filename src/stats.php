<?php
/**
 * Built-in, cookieless statistics.
 * Each page view stores the path, referrer host, UTM tags, device type and a daily visitor hash
 * (sha256 of a daily-rotated salt + IP + browser). The hash cannot be turned back into an IP and
 * changes every day, so no personal data is kept and no cookie banner is needed.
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
        db()->prepare('INSERT INTO page_views (day, path, referrer_host, utm_source, utm_medium, utm_campaign, device, country, visitor) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$day, mb_substr($path, 0, 255), $ref, $utm('utm_source'), $utm('utm_medium'), $utm('utm_campaign'), $device, preg_match('/^[A-Z]{2}$/', $country) ? $country : '', $visitor]);
        if (random_int(1, 500) === 1) db()->exec('DELETE FROM page_views WHERE day < (CURDATE() - INTERVAL 400 DAY)');
    } catch (Throwable $e) {
        error_log('Templato stats: ' . $e->getMessage()); // statistics must never break a page
    }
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
