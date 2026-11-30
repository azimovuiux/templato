<?php
/**
 * Reading site content from the database. Used by the site pages and the admin panel.
 * Templates and articles keep their core columns in the table and the rest in a JSON `data` column.
 */
declare(strict_types=1);

const TEMPLATE_GROUPS = [
    'agency' => 'Agency & Services',
    'ai' => 'AI & SaaS',
    'shop' => 'E‑commerce',
    'space' => 'Architecture & Real estate',
    'portfolio' => 'Portfolio',
    'hospitality' => 'Hotels, Travel & Food',
    'launch' => 'Coming soon',
];

const ARTICLE_CATEGORIES = ['Guides', 'Framer', 'SEO', 'Business'];

const NAV = [
    'home' => ['Home', '/'],
    'templates' => ['Templates', '/templates'],
    'launch' => ['Launch', '/launch'],
    'articles' => ['Articles', '/articles'],
];

const TEMPLATE_DEFAULTS = [
    'sub' => '', 'group' => 'agency', 'cat' => '', 'agent' => false, 'url' => '', 'live' => '',
    'images' => [], 'best' => '', 'description' => [], 'pages' => [], 'pageCount' => null,
    'unit' => 'pages', 'videos' => [], 'coverVideo' => '', 'seo' => [], 'price' => 0, 'author' => '',
];

function template_from_row(array $row): array
{
    $data = json_decode($row['data'], true) ?: [];
    return array_merge(TEMPLATE_DEFAULTS, $data, [
        'id' => (int)$row['id'],
        'slug' => $row['slug'],
        'name' => $row['name'],
        'order' => (int)$row['sort_order'],
        'published' => (bool)$row['published'],
        'updated_at' => $row['updated_at'],
    ]);
}

/** Templates in catalog order. $all includes hidden (unpublished) ones, for the admin. */
function templates(bool $all = false): array
{
    static $cache = [];
    $key = $all ? 'all' : 'pub';
    if (isset($cache[$key])) return $cache[$key];
    $sql = 'SELECT * FROM templates' . ($all ? '' : ' WHERE published = 1') . ' ORDER BY sort_order, name';
    return $cache[$key] = array_map('template_from_row', db()->query($sql)->fetchAll());
}

function template_by_slug(string $slug, bool $all = false): ?array
{
    foreach (templates($all) as $t) if ($t['slug'] === $slug) return $t;
    return null;
}

/** "Free" or "$99" */
function price_label(array $t): string
{
    $p = (float)($t['price'] ?? 0);
    return $p > 0 ? '$' . rtrim(rtrim(number_format($p, 2, '.', ''), '0'), '.') : 'Free';
}

function page_count(array $t): int
{
    return $t['pageCount'] !== null && $t['pageCount'] !== '' ? (int)$t['pageCount'] : count($t['pages']);
}

function pages_label(array $t): string
{
    $n = page_count($t);
    if (!$n) return '';
    return $n . ' ' . ($t['unit'] === 'sections' ? 'sections' : ($n === 1 ? 'page' : 'pages'));
}

function article_from_row(array $row): array
{
    $data = json_decode($row['data'], true) ?: [];
    $body = (string)($data['body'] ?? '');
    $words = str_word_count(strip_tags(markdown($body)));
    return [
        'id' => (int)$row['id'],
        'slug' => $row['slug'],
        'title' => $row['title'],
        'category' => $row['category'],
        'date' => $row['date'],
        'dateText' => date('j M Y', strtotime($row['date'] . ' 12:00:00')),
        'published' => (bool)$row['published'],
        'excerpt' => (string)($data['excerpt'] ?? ''),
        'cover' => (string)($data['cover'] ?? ''),
        'body' => $body,
        'seo' => is_array($data['seo'] ?? null) ? $data['seo'] : [],
        'read' => max(2, (int)round($words / 200)),
        'updated_at' => $row['updated_at'],
    ];
}

/** Articles, newest first */
function articles(bool $all = false): array
{
    static $cache = [];
    $key = $all ? 'all' : 'pub';
    if (isset($cache[$key])) return $cache[$key];
    $sql = 'SELECT * FROM articles' . ($all ? '' : ' WHERE published = 1') . ' ORDER BY date DESC, id DESC';
    return $cache[$key] = array_map('article_from_row', db()->query($sql)->fetchAll());
}

function article_by_slug(string $slug, bool $all = false): ?array
{
    foreach (articles($all) as $a) if ($a['slug'] === $slug) return $a;
    return null;
}

/** Page content (home, launch, settings, integrations) as an array. Pass $set after saving to refresh the cache. */
function page_data(string $name, ?array $set = null): array
{
    static $cache = [];
    if ($set !== null) return $cache[$name] = $set;
    if (isset($cache[$name])) return $cache[$name];
    $stmt = db()->prepare('SELECT data FROM pages WHERE name = ?');
    $stmt->execute([$name]);
    $json = $stmt->fetchColumn();
    return $cache[$name] = $json ? (json_decode($json, true) ?: []) : [];
}

/** Site settings with safe defaults */
function settings(): array
{
    return array_merge([
        'description' => '',
        'email' => (string)config('mail_to', ''),
        'framerProfile' => '',
        'social' => [],
        'contactLead' => '',
        'contactTopics' => [],
        'contactSteps' => [],
    ], page_data('settings'));
}
