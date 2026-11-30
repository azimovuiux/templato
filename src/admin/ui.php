<?php
/**
 * Admin layout and small UI helpers (page header, buttons, empty states, dates).
 */
declare(strict_types=1);

function admin_nav(): string
{
    $path = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $newLeads = can('leads') ? (int)db()->query("SELECT COUNT(*) FROM messages WHERE status = 'new'")->fetchColumn() : 0;
    $groups = [
        '' => [['/admin', 'layout-dashboard', 'Bosh panel', null, '']],
        'Kontent' => [
            ['/admin/templates', 'layout-template', 'Template\'lar', 'content', ''],
            ['/admin/articles', 'file-text', 'Maqolalar', 'content', ''],
            ['/admin/pages/home', 'house', 'Bosh sahifa', 'content', ''],
            ['/admin/pages/launch', 'rocket', 'Launch sahifasi', 'content', ''],
        ],
        'Sotuv' => [
            ['/admin/leads', 'inbox', 'Lead\'lar', 'leads', $newLeads ? '<b class="badge">' . $newLeads . '</b>' : ''],
        ],
        'Tahlil' => [
            ['/admin/stats', 'chart-column', 'Statistika', 'stats', ''],
            ['/admin/stats/google', 'search', 'Google', 'stats', ''],
        ],
        'Tizim' => [
            ['/admin/settings', 'settings', 'Sozlamalar va SEO', 'settings', ''],
            ['/admin/integrations', 'plug', 'Integratsiyalar', 'settings', ''],
            ['/admin/users', 'users', 'Foydalanuvchilar', 'users', ''],
        ],
    ];
    $html = '';
    foreach ($groups as $title => $items) {
        $links = '';
        foreach ($items as [$href, $ic, $label, $perm, $badge]) {
            if ($perm && !can($perm)) continue;
            $on = $href === '/admin' ? $path === '/admin'
                : ($href === '/admin/stats' ? $path === '/admin/stats' : str_starts_with($path, $href));
            $links .= '<a href="' . $href . '"' . ($on ? ' class="on" aria-current="page"' : '') . '>' . icon($ic) . '<span>' . e($label) . '</span>' . $badge . '</a>';
        }
        if ($links !== '') $html .= ($title !== '' ? '<p class="nav-t">' . e($title) . '</p>' : '') . $links;
    }
    return $html;
}

function admin_page(string $title, string $body, bool $chrome = true): string
{
    $u = $chrome ? admin_user() : null;
    $side = '';
    $top = '';
    if ($u) {
        $initial = mb_strtoupper(mb_substr($u['name'] ?: $u['username'], 0, 1));
        $side = '<aside class="side" id="side"><a class="brand" href="/admin">' . logo_badge() . '<span>Templato</span></a><nav>' . admin_nav() . '</nav>'
            . '<div class="side-b"><a class="me" href="/admin/account"><span class="av">' . e($initial) . '</span><span><b>' . e($u['name'] ?: $u['username']) . '</b><small>' . e(ROLES[$u['role']]) . '</small></span></a>'
            . '<a href="/" target="_blank" rel="noopener">' . icon('external-link') . '<span>Saytni ochish</span></a>'
            . '<form method="post" action="/admin/logout">' . csrf_field() . '<button type="submit">' . icon('log-out') . '<span>Chiqish</span></button></form></div></aside>';
        $top = '<div class="topbar"><button class="ib" type="button" data-nav-toggle aria-label="Menyu" aria-controls="side">' . icon('menu') . '</button><a class="brand" href="/admin">' . logo_badge() . '<span>Templato</span></a></div>';
    }
    $f = $chrome ? flash() : null;
    $toast = $f ? '<div class="toast ' . e($f[0]) . '" role="status">' . icon($f[0] === 'err' ? 'circle-alert' : 'check') . '<span>' . e($f[1]) . '</span></div>' : '';
    return '<!DOCTYPE html><html lang="uz"><head><meta charset="utf-8"/><meta name="viewport" content="width=device-width, initial-scale=1"/><meta name="robots" content="noindex, nofollow"/>'
        . '<title>' . e($title) . ' — Templato admin</title><link rel="icon" href="/icon.svg" type="image/svg+xml"/><link rel="stylesheet" href="' . e(asset('/assets/admin.css')) . '"/></head>'
        . '<body class="' . ($u ? 'with-side' : 'bare') . '">' . $top . $side . '<main class="main">' . $body . '</main><div class="toasts" aria-live="polite">' . $toast . '</div>'
        . '<script>window.CSRF=' . json_encode(csrf_token()) . '</script><script src="' . e(asset('/assets/admin.js')) . '" defer></script></body></html>';
}

function page_head(string $title, string $actions = '', string $sub = ''): string
{
    return '<header class="ph"><div><h1>' . e($title) . '</h1>' . ($sub !== '' ? '<p class="sub">' . $sub . '</p>' : '') . '</div><div class="ph-a">' . $actions . '</div></header>';
}

function send_admin(string $html, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
    echo $html;
    exit;
}

function btn_link(string $href, string $ic, string $label, string $cls = 'ghost', string $attrs = ''): string
{
    return '<a class="b ' . $cls . '" href="' . e($href) . '"' . $attrs . '>' . icon($ic) . e($label) . '</a>';
}

function back_link(string $href, string $label): string
{
    return '<a class="back" href="' . e($href) . '">' . icon('arrow-left') . e($label) . '</a>';
}

function empty_state(string $ic, string $title, string $text = '', string $action = ''): string
{
    return '<div class="empty-state">' . icon($ic) . '<b>' . e($title) . '</b>' . ($text ? '<p>' . e($text) . '</p>' : '') . $action . '</div>';
}

function fmt_dt(?string $dt): string
{
    return $dt ? date('d.m.Y H:i', strtotime($dt)) : '';
}

function fmt_date(?string $dt): string
{
    return $dt ? date('d.m.Y', strtotime($dt)) : '';
}

/** "5 daqiqa oldin" style relative time */
function ago(?string $dt): string
{
    if (!$dt) return '';
    $s = time() - strtotime($dt);
    if ($s < 60) return 'hozirgina';
    if ($s < 3600) return intdiv($s, 60) . ' daqiqa oldin';
    if ($s < 86400) return intdiv($s, 3600) . ' soat oldin';
    if ($s < 86400 * 7) return intdiv($s, 86400) . ' kun oldin';
    return fmt_date($dt);
}

function num(int|float $n): string
{
    return number_format((float)$n, 0, '.', ' ');
}

/** Segmented control of links, e.g. date ranges or list/board views */
function seg(array $items, string $current): string
{
    $html = '<div class="seg" role="tablist">';
    foreach ($items as $key => [$label, $href]) {
        $on = (string)$key === $current;
        $html .= '<a href="' . e($href) . '"' . ($on ? ' class="on" aria-current="true"' : '') . '>' . e($label) . '</a>';
    }
    return $html . '</div>';
}
