<?php
/**
 * HTML helpers shared by the site and the admin: escaping, icons, logo, buttons, titles, templates.
 * The markup mirrors the original React components one to one, so app/globals.css styles it unchanged.
 */
declare(strict_types=1);

const T_PATH = 'M41.1568 33C42.0114 33 42.8254 33.3645 43.3946 34.002L52.3193 43.998C52.8884 44.6355 53.7025 45 54.5571 45H65.4429C66.2975 45 67.1116 44.6355 67.6807 43.998L76.6054 34.002C77.1746 33.3645 77.9886 33 78.8432 33L97 33C98.6569 33 100 34.3431 100 36V44C100 45.6569 98.6569 47 97 47H70C68.3431 47 67 48.3431 67 50V95C67 96.6569 65.6569 98 64 98H56C54.3431 98 53 96.6569 53 95V50C53 48.3431 51.6569 47 50 47H23C21.3431 47 20 45.6569 20 44V36C20 34.3431 21.3431 33 23 33L41.1568 33Z';

/** Escape text for HTML */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Lucide icon as inline SVG (names in kebab-case, see src/icons.php) */
function icon(string $name): string
{
    static $icons = null;
    $icons ??= require __DIR__ . '/icons.php';
    return $icons[$name] ?? '';
}

/** Rounded-square Templato badge. Colours come from --lb (badge) and --lt (letter). */
function logo_badge(): string
{
    return '<svg viewBox="0 0 121 121" aria-hidden="true"><rect width="121" height="121" rx="29" style="fill:var(--lb,#fff)"></rect><path d="' . T_PATH . '" style="fill:var(--lt,#000)"></path></svg>';
}

/** The T on its own, in the current fill colour */
function logo_mark(): string
{
    return '<svg viewBox="18 31 84 69" aria-hidden="true"><path d="' . T_PATH . '"></path></svg>';
}

/** Inline style attribute from CSS custom properties, e.g. vars(['--d' => '.3s']) */
function vars(array $props): string
{
    $out = [];
    foreach ($props as $k => $v) $out[] = $k . ':' . $v;
    return $out ? ' style="' . e(implode(';', $out)) . '"' : '';
}

/**
 * Button with a rolling label and a swapping icon. Never scales.
 * Options: href, variant (dark|light|line), icon (name or null), class, style (CSS vars), type, id, attrs.
 */
function btn(string $label, array $o = []): string
{
    $icon = array_key_exists('icon', $o) ? $o['icon'] : 'arrow-up-right';
    $cls = trim('btn ' . ($o['variant'] ?? 'dark') . ' ' . ($o['class'] ?? ''));
    $inner = '<span class="roll"><span>' . e($label) . '</span><span aria-hidden="true">' . e($label) . '</span></span>';
    if ($icon) $inner .= '<i><b>' . icon($icon) . '</b><b aria-hidden="true">' . icon($icon) . '</b></i>';
    $style = isset($o['style']) ? vars($o['style']) : '';
    $id = isset($o['id']) ? ' id="' . e($o['id']) . '"' : '';
    $attrs = $o['attrs'] ?? '';
    if (empty($o['href'])) {
        return '<button type="' . e($o['type'] ?? 'button') . '" class="' . e($cls) . '"' . $style . $id . $attrs . '>' . $inner . '</button>';
    }
    return '<a class="' . e($cls) . '"' . $style . ' href="' . e($o['href']) . '"' . $id . $attrs . '>' . $inner . '</a>';
}

/** Big uppercase page title; each letter is its own span so it can rise in on load */
function title_html(array $lines, ?string $sup = null, string $id = 'h1'): string
{
    $i = 0;
    $html = '<h1 id="' . e($id) . '">';
    foreach (array_values($lines) as $li => $line) {
        // A real space between lines keeps the heading text readable for search engines and screen readers
        if ($li > 0) $html .= ' ';
        $html .= '<span class="ln">';
        foreach (mb_str_split((string)$line) as $c) {
            $html .= '<span class="ch" style="--i:' . $i++ . '">' . ($c === ' ' ? "\u{a0}" : e($c)) . '</span>';
        }
        if ($sup !== null && $sup !== '' && $li === count($lines) - 1) {
            $html .= '<sup class="ch" style="--i:' . ($i + 6) . '">' . e($sup) . '</sup>';
        }
        $html .= '</span>';
    }
    return $html . '</h1>';
}

/** Render a PHP view file with variables and return the HTML */
function view(string $name, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    include __DIR__ . '/views/' . $name . '.php';
    return (string)ob_get_clean();
}

/** Cache-busting URL for a file in public/ */
function asset(string $path): string
{
    $file = PUB . $path;
    return $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}
