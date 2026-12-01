<?php
/**
 * Admin panel core: sessions, roles and permissions, CSRF, layout and the router.
 * Sections live in src/admin/*.php. Security: password_hash logins with throttling,
 * session cookie limited to /admin, CSRF token on every POST, all output escaped.
 */
declare(strict_types=1);

require __DIR__ . '/admin_schema.php';
require __DIR__ . '/admin_forms.php';
foreach (['ui', 'auth', 'security', 'content', 'import', 'leads', 'stats', 'users', 'media', 'pages'] as $part) {
    require __DIR__ . '/admin/' . $part . '.php';
}

const ROLES = ['admin' => 'Admin', 'editor' => 'Muharrir', 'manager' => 'Menejer'];

/** What each role may do */
const PERMS = [
    'content' => ['admin', 'editor'],             // templates, articles, home and launch pages, uploads
    'leads' => ['admin', 'editor', 'manager'],     // leads (contact form messages)
    'stats' => ['admin', 'manager'],               // statistics and Google reports
    'settings' => ['admin'],                       // site settings, SEO, integrations
    'users' => ['admin'],                          // users and the activity log
];

const ROLE_HELP = [
    'admin' => 'Hamma narsa: kontent, lead\'lar, statistika, sozlamalar, foydalanuvchilar.',
    'editor' => 'Kontent (template, maqola, sahifalar) va lead\'lar.',
    'manager' => 'Lead\'lar va statistika. Kontentni o\'zgartira olmaydi.',
];

/* ---------------- Session user and permissions ---------------- */

function admin_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;
    $id = $_SESSION['uid'] ?? null;
    if (!$id) return $user = null;
    $stmt = db()->prepare('SELECT id, username, name, email, role, active FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row || !(int)$row['active']) {
        unset($_SESSION['uid']);
        return $user = null;
    }
    $row['id'] = (int)$row['id'];
    if (!isset(ROLES[$row['role']])) $row['role'] = 'editor';
    return $user = $row;
}

function can(string $perm): bool
{
    $u = admin_user();
    return $u !== null && in_array($u['role'], PERMS[$perm] ?? [], true);
}

function require_perm(string $perm): void
{
    if (can($perm)) return;
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') || isset($_SERVER['HTTP_X_CSRF'])) {
        json_response(403, ['error' => 'Bu amal uchun ruxsatingiz yo\'q.']);
    }
    send_admin(admin_page('Ruxsat yo\'q', page_head('Ruxsat yo\'q') . '<div class="card"><p>Bu bo\'lim sizning rolingiz uchun yopiq. Kerak bo\'lsa, admin\'dan so\'rang.</p><p><a href="/admin">Bosh panelga qaytish</a></p></div>'), 403);
}

function require_login(): array
{
    $u = admin_user();
    if (!$u) {
        if (users_count() === 0) redirect('/admin/setup');
        $back = $_SERVER['REQUEST_URI'] ?? '/admin';
        redirect('/admin/login' . (is_post() ? '' : '?next=' . rawurlencode($back)));
    }
    return $u;
}

function users_count(): int
{
    return (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
}

/* ---------------- CSRF, flash, activity ---------------- */

function csrf_token(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '"/>';
}

function check_csrf(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (is_string($sent) && hash_equals(csrf_token(), $sent)) return;
    if (isset($_SERVER['HTTP_X_CSRF'])) json_response(403, ['error' => 'Sessiya eskirgan. Sahifani yangilang.']);
    send_admin(admin_page('Sessiya eskirgan', '<div class="card"><p>Sahifa eskirib qolgan. Orqaga qaytib, sahifani yangilang va qayta urinib ko\'ring.</p></div>'), 403);
}

function flash(?string $msg = null, string $kind = 'ok'): ?array
{
    if ($msg !== null) { $_SESSION['flash'] = [$kind, $msg]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Remember who changed what (shown in Foydalanuvchilar -> Faoliyat) */
function log_activity(string $action, string $subject = ''): void
{
    $u = admin_user();
    db()->prepare('INSERT INTO activity (user_id, action, subject) VALUES (?, ?, ?)')
        ->execute([$u['id'] ?? null, $action, mb_substr($subject, 0, 190)]);
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/** Body of a JSON request from admin.js */
function json_body(): array
{
    $data = json_decode((string)file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

/* ---------------- Router ---------------- */

function admin_dispatch(string $path): void
{
    start_session();
    enforce_session_limits();
    $path = '/' . trim($path, '/');
    if ($path === '/captcha') admin_captcha_image();
    if (is_post()) check_csrf();

    if ($path === '/login') admin_login();
    if ($path === '/2fa') admin_2fa();
    if ($path === '/setup') admin_setup();
    if ($path === '/logout' && is_post()) admin_logout();

    require_login();
    $routes = [
        // Dashboard and helpers
        '#^/$#' => fn() => admin_dashboard(),
        '#^/upload$#' => fn() => (require_perm('content') ?: admin_upload()),
        '#^/preview$#' => fn() => admin_preview(),
        // Templates
        '#^/templates$#' => fn() => (require_perm('content') ?: admin_templates_list()),
        '#^/templates/new$#' => fn() => (require_perm('content') ?: admin_template_edit(null)),
        '#^/templates/reorder$#' => fn() => (require_perm('content') ?: admin_templates_reorder()),
        '#^/templates/quick$#' => fn() => (require_perm('content') ?: admin_templates_quick()),
        '#^/templates/import$#' => fn() => (require_perm('content') ?: admin_import()),
        '#^/templates/import/chunk$#' => fn() => (require_perm('content') ?: admin_import_chunk()),
        '#^/templates/import/sample\.csv$#' => fn() => (require_perm('content') ?: admin_import_sample()),
        '#^/templates/(\d+)$#' => fn($m) => (require_perm('content') ?: admin_template_edit((int)$m[1])),
        '#^/templates/(\d+)/duplicate$#' => fn($m) => (require_perm('content') ?: admin_template_duplicate((int)$m[1])),
        '#^/templates/(\d+)/delete$#' => fn($m) => (require_perm('content') ?: admin_delete('templates', (int)$m[1])),
        // Articles
        '#^/articles$#' => fn() => (require_perm('content') ?: admin_articles_list()),
        '#^/articles/new$#' => fn() => (require_perm('content') ?: admin_article_edit(null)),
        '#^/articles/(\d+)$#' => fn($m) => (require_perm('content') ?: admin_article_edit((int)$m[1])),
        '#^/articles/(\d+)/duplicate$#' => fn($m) => (require_perm('content') ?: admin_article_duplicate((int)$m[1])),
        '#^/articles/(\d+)/delete$#' => fn($m) => (require_perm('content') ?: admin_delete('articles', (int)$m[1])),
        // Pages and settings
        '#^/pages/(home|launch)$#' => fn($m) => (require_perm('content') ?: admin_page_overview($m[1])),
        '#^/pages/(home|launch)/([a-z]+)$#' => fn($m) => (require_perm('content') ?: admin_page_section($m[1], $m[2])),
        '#^/settings$#' => fn() => (require_perm('settings') ?: admin_page_overview('settings')),
        '#^/settings/([a-z]+)$#' => fn($m) => (require_perm('settings') ?: admin_page_section('settings', $m[1])),
        '#^/integrations$#' => fn() => (require_perm('settings') ?: admin_integrations()),
        // Leads
        '#^/leads$#' => fn() => (require_perm('leads') ?: admin_leads_list()),
        '#^/leads/board$#' => fn() => (require_perm('leads') ?: admin_leads_board()),
        '#^/leads/move$#' => fn() => (require_perm('leads') ?: admin_leads_move()),
        '#^/leads/bulk$#' => fn() => (require_perm('leads') ?: admin_leads_bulk()),
        '#^/leads/export\.csv$#' => fn() => (require_perm('leads') ?: admin_leads_export()),
        '#^/leads/(\d+)$#' => fn($m) => (require_perm('leads') ?: admin_lead((int)$m[1])),
        '#^/leads/(\d+)/delete$#' => fn($m) => (require_perm('leads') ?: admin_delete('messages', (int)$m[1])),
        '#^/messages(/.*)?$#' => fn() => redirect('/admin/leads'),
        // Statistics
        '#^/stats$#' => fn() => (require_perm('stats') ?: admin_stats()),
        '#^/stats/visits$#' => fn() => (require_perm('stats') ?: admin_stats_visits()),
        '#^/stats/google$#' => fn() => (require_perm('stats') ?: admin_google()),
        // Users
        '#^/users$#' => fn() => (require_perm('users') ?: admin_users()),
        '#^/users/new$#' => fn() => (require_perm('users') ?: admin_user_edit(null)),
        '#^/users/(\d+)$#' => fn($m) => (require_perm('users') ?: admin_user_edit((int)$m[1])),
        '#^/users/(\d+)/delete$#' => fn($m) => (require_perm('users') ?: admin_user_delete((int)$m[1])),
        '#^/activity$#' => fn() => (require_perm('users') ?: admin_activity()),
        '#^/account$#' => fn() => admin_account(),
        '#^/account/2fa$#' => fn() => admin_account_2fa(),
        '#^/users/(\d+)/reset-2fa$#' => fn($m) => (require_perm('users') ?: admin_user_reset_2fa((int)$m[1])),
    ];
    foreach ($routes as $pattern => $handler) {
        if (preg_match($pattern, $path, $m)) {
            $handler($m);
            exit;
        }
    }
    send_admin(admin_page('Topilmadi', page_head('Sahifa topilmadi') . '<div class="card"><p><a href="/admin">Bosh panelga qaytish</a></p></div>'), 404);
}
