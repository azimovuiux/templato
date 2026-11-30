<?php
/**
 * Front controller: every request that is not a real file comes here (see .htaccess).
 */
declare(strict_types=1);

// PHP's built-in server (php -S): let it serve real files itself
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH))) return false;

require dirname(__DIR__) . '/src/bootstrap.php';
require ROOT . '/src/site.php';

$path = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$path = rawurldecode($path);

// Admin panel
if ($path === '/admin' || str_starts_with($path, '/admin/')) {
    require ROOT . '/src/admin.php';
    admin_dispatch(substr($path, 6) ?: '/');
    exit;
}

// Old-style trailing slashes: /templates/ -> /templates
$raw = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($raw !== '/' && str_ends_with($raw, '/')) {
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    redirect(rtrim($raw, '/') . ($qs !== '' ? '?' . $qs : ''), 301);
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

$page = null;
switch (true) {
    case $path === '/':
        $page = page_home();
        break;
    case $path === '/templates':
        $page = page_templates();
        break;
    case (bool)preg_match('#^/templates/([a-z0-9-]+)$#', $path, $m):
        $page = page_template($m[1]);
        break;
    case $path === '/launch':
        $page = page_launch();
        break;
    case $path === '/articles':
        $page = page_articles();
        break;
    case (bool)preg_match('#^/articles/([a-z0-9-]+)$#', $path, $m):
        $page = page_article($m[1]);
        break;
    case $path === '/contact':
        $page = page_contact();
        break;
    case $path === '/api/contact':
        api_contact();
    case $path === '/sitemap.xml':
        header('Content-Type: application/xml; charset=utf-8');
        echo sitemap_xml();
        exit;
    case $path === '/feed.xml':
        header('Content-Type: application/rss+xml; charset=utf-8');
        echo feed_xml();
        exit;
    case $path === '/robots.txt':
        header('Content-Type: text/plain; charset=utf-8');
        echo robots_txt();
        exit;
}

if ($page === null) {
    http_response_code(404);
    $page = page_not_found();
}
[$content, $meta] = $page;
header('Content-Type: text/html; charset=utf-8');
if (http_response_code() === 200) track_view($path);
echo view('site/layout', ['content' => $content, 'meta' => $meta]);
