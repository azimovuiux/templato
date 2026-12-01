<?php
/**
 * Loads config, sets up errors and sessions, and pulls in the helpers.
 * Every request starts in public/index.php, which includes this file.
 */
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('PUB', ROOT . '/public');

$configFile = ROOT . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "config.php is missing.\nCopy config.example.php to config.php and fill in the database settings (README.md explains how).";
    exit;
}
$GLOBALS['CONFIG'] = require $configFile;

function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['CONFIG'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) return $default;
        $value = $value[$part];
    }
    return $value;
}

error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set((string)config('timezone', 'Asia/Tashkent'));
mb_internal_encoding('UTF-8');

require __DIR__ . '/db.php';
require __DIR__ . '/content.php';
require __DIR__ . '/markdown.php';
require __DIR__ . '/view.php';
require __DIR__ . '/geoip.php';
require __DIR__ . '/stats.php';
require __DIR__ . '/google.php';

/** Is the current request served over HTTPS (also behind Plesk's nginx proxy)? */
function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
        || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('templato_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/admin',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Base URL of the site, from config (falls back to the current host). */
function site_url(string $path = ''): string
{
    $base = rtrim((string)config('site_url', ''), '/');
    if ($base === '') $base = (is_https() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    return $base . $path;
}

function redirect(string $to, int $code = 302): never
{
    header('Location: ' . $to, true, $code);
    exit;
}

function json_response(int $code, array $data): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
