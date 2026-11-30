<?php
/**
 * Login, first-account setup, logout and the dashboard.
 */
declare(strict_types=1);

function too_many_attempts(): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)');
    $stmt->execute([client_ip()]);
    return (int)$stmt->fetchColumn() >= 8;
}

/** Staff cookie (whole site): page views of logged-in staff are left out of the statistics */
function set_staff_cookie(bool $on): void
{
    setcookie('tpl_staff', $on ? '1' : '', [
        'expires' => $on ? time() + 86400 * 365 : time() - 3600,
        'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax',
    ]);
}

function auth_box(string $title, string $intro, string $form, string $error = ''): string
{
    return '<div class="auth"><div class="auth-card"><div class="brand">' . logo_badge() . '<span>Templato</span></div><h1>' . e($title) . '</h1><p class="sub">' . $intro . '</p>'
        . ($error ? '<div class="alert err">' . e($error) . '</div>' : '') . $form . '</div></div>';
}

function safe_next(string $next): string
{
    return preg_match('#^/admin(/[A-Za-z0-9/_.?=&%-]*)?$#', $next) ? $next : '/admin';
}

function admin_login(): never
{
    if (users_count() === 0) redirect('/admin/setup');
    $next = safe_next((string)($_GET['next'] ?? $_POST['next'] ?? '/admin'));
    if (admin_user()) redirect($next);
    $error = '';
    $username = '';
    if (is_post()) {
        $username = str_in($_POST['username'] ?? '', 60);
        $password = (string)($_POST['password'] ?? '');
        if (too_many_attempts()) {
            $error = 'Juda ko\'p urinish. 15 daqiqadan keyin qayta urinib ko\'ring.';
        } elseif (!captcha_ok((string)($_POST['captcha'] ?? ''))) {
            $error = 'Rasmdagi belgilar noto\'g\'ri. Yangi rasmdagi belgilarni kiriting.';
        } else {
            $stmt = db()->prepare('SELECT id, password_hash, active, totp_enabled FROM users WHERE username = ?');
            $stmt->execute([$username]);
            $row = $stmt->fetch();
            if ($row && password_verify($password, $row['password_hash']) && (int)$row['active']) {
                if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
                }
                if ((int)$row['totp_enabled']) {
                    session_regenerate_id(true);
                    $_SESSION['pending'] = ['uid' => (int)$row['id'], 'next' => $next, 't' => time()];
                    redirect('/admin/2fa');
                }
                complete_login((int)$row['id'], $next);
            }
            db()->prepare('INSERT INTO login_attempts (ip) VALUES (?)')->execute([client_ip()]);
            usleep(400000);
            $error = $row && !(int)$row['active'] ? 'Bu hisob o\'chirilgan. Admin bilan bog\'laning.' : 'Login yoki parol noto\'g\'ri.';
        }
    }
    $form = '<form method="post" class="stack">' . csrf_field() . '<input type="hidden" name="next" value="' . e($next) . '"/>'
        . '<div class="field"><label class="lbl" for="u">Login</label><input id="u" name="username" autocomplete="username" required value="' . e($username) . '" autofocus/></div>'
        . '<div class="field"><label class="lbl" for="p">Parol</label><input id="p" type="password" name="password" autocomplete="current-password" required/></div>'
        . captcha_field()
        . '<button class="b primary lg" type="submit">Kirish</button></form>';
    send_admin(admin_page('Kirish', auth_box('Admin panelga kirish', 'Templato saytini boshqarish.', $form, $error), false));
}

function admin_logout(): never
{
    log_activity('logout');
    set_staff_cookie(false);
    $_SESSION = [];
    session_destroy();
    redirect('/admin/login');
}

function admin_setup(): never
{
    if (users_count() > 0) redirect('/admin/login');
    $error = '';
    $username = '';
    $key = (string)config('setup_key', '');
    if ($key === '' || str_starts_with($key, 'CHANGE_ME')) {
        send_admin(admin_page('Sozlash', auth_box('Birinchi sozlash', 'config.php faylida <code>setup_key</code> ga uzun maxfiy ibora yozing, keyin bu sahifani yangilang.', ''), false));
    }
    if (is_post()) {
        $username = str_in($_POST['username'] ?? '', 60);
        $password = (string)($_POST['password'] ?? '');
        if (too_many_attempts()) $error = 'Juda ko\'p urinish. 15 daqiqadan keyin qayta urinib ko\'ring.';
        elseif (!captcha_ok((string)($_POST['captcha'] ?? ''))) $error = 'Rasmdagi belgilar noto\'g\'ri.';
        elseif (!hash_equals($key, (string)($_POST['setup_key'] ?? ''))) {
            db()->prepare('INSERT INTO login_attempts (ip) VALUES (?)')->execute([client_ip()]);
            $error = 'Sozlash kaliti noto\'g\'ri (config.php dagi setup_key).';
        } elseif (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username)) $error = 'Login 3-60 belgi: lotin harflari, raqamlar, nuqta, "-" yoki "_".';
        elseif (strlen($password) < 10) $error = 'Parol kamida 10 belgidan iborat bo\'lsin.';
        elseif ($password !== ($_POST['password2'] ?? '')) $error = 'Parollar bir xil emas.';
        else {
            db()->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, 'admin')")->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
            flash('Hisob yaratildi. Xavfsizlik uchun Profil → Ikki bosqichli tekshiruv (2FA) ni yoqing.');
            complete_login((int)db()->lastInsertId(), '/admin');
        }
    }
    $form = '<form method="post" class="stack">' . csrf_field()
        . '<div class="field"><label class="lbl" for="k">Sozlash kaliti</label><input id="k" type="password" name="setup_key" required/><p class="help">config.php faylidagi <code>setup_key</code> qiymati.</p></div>'
        . '<div class="field"><label class="lbl" for="u">Login</label><input id="u" name="username" autocomplete="username" required value="' . e($username) . '"/></div>'
        . '<div class="field"><label class="lbl" for="p">Parol (kamida 10 belgi)</label><input id="p" type="password" name="password" autocomplete="new-password" minlength="10" required/></div>'
        . '<div class="field"><label class="lbl" for="p2">Parolni takrorlang</label><input id="p2" type="password" name="password2" autocomplete="new-password" minlength="10" required/></div>'
        . captcha_field()
        . '<button class="b primary lg" type="submit">Hisob yaratish</button></form>';
    send_admin(admin_page('Sozlash', auth_box('Birinchi sozlash', 'Admin hisobini yarating. Bu sahifa faqat birinchi hisob yaratilguncha ishlaydi.', $form, $error), false));
}

/* ---------------- Dashboard ---------------- */

function admin_dashboard(): never
{
    $u = admin_user();
    $db = db();
    $hour = (int)date('G');
    $hello = $hour < 5 ? 'Xayrli tun' : ($hour < 12 ? 'Xayrli tong' : ($hour < 18 ? 'Xayrli kun' : 'Xayrli kech'));
    $body = page_head($hello . ', ' . ($u['name'] ?: $u['username']), '', 'Saytdagi asosiy raqamlar va so\'nggi o\'zgarishlar.');

    $tiles = '';
    if (can('stats')) {
        $s = stats_totals(date('Y-m-d', strtotime('-6 days')), date('Y-m-d'));
        $tiles .= stat_tile('Tashrif buyuruvchilar', num($s['visitors']), '7 kun', '/admin/stats', 'users');
        $tiles .= stat_tile('Sahifa ko\'rishlar', num($s['views']), '7 kun', '/admin/stats', 'eye');
    }
    if (can('leads')) {
        $new = (int)$db->query("SELECT COUNT(*) FROM messages WHERE status = 'new'")->fetchColumn();
        $week = (int)$db->query('SELECT COUNT(*) FROM messages WHERE created_at > NOW() - INTERVAL 7 DAY')->fetchColumn();
        $tiles .= stat_tile('Yangi lead\'lar', num($new), 'javob kutmoqda', '/admin/leads?status=new', 'inbox');
        $tiles .= stat_tile('Lead\'lar', num($week), '7 kun', '/admin/leads', 'trending-up');
    }
    if (can('content')) {
        $tiles .= stat_tile('Template\'lar', num((int)$db->query('SELECT COUNT(*) FROM templates WHERE published = 1')->fetchColumn()), 'saytda', '/admin/templates', 'layout-template');
    }
    $body .= '<div class="tiles">' . $tiles . '</div>';

    $quick = '';
    if (can('content')) $quick .= btn_link('/admin/templates/new', 'plus', 'Yangi template') . btn_link('/admin/templates/import', 'upload', 'Import') . btn_link('/admin/articles/new', 'plus', 'Yangi maqola');
    if (can('leads')) $quick .= btn_link('/admin/leads/board', 'kanban', 'Lead\'lar doskasi');
    if ($quick) $body .= '<div class="quick">' . $quick . '</div>';

    $cols = '';
    if (can('leads')) {
        $rows = '';
        foreach ($db->query('SELECT id, name, topic, status, created_at FROM messages ORDER BY id DESC LIMIT 6')->fetchAll() as $m) {
            $rows .= '<a class="row-link" href="/admin/leads/' . (int)$m['id'] . '"><span><b>' . e($m['name']) . '</b><small>' . e($m['topic']) . '</small></span>' . lead_status_pill($m['status']) . '<small class="muted">' . e(ago($m['created_at'])) . '</small></a>';
        }
        $cols .= '<section class="card"><div class="card-h"><h2>So\'nggi lead\'lar</h2><a href="/admin/leads">Hammasi</a></div>'
            . ($rows ?: empty_state('inbox', 'Hozircha lead yo\'q', 'Kontakt formasidan xabar kelganda shu yerda chiqadi.')) . '</section>';
    }
    if (can('stats')) {
        $top = stats_top('path', date('Y-m-d', strtotime('-6 days')), date('Y-m-d'), 6);
        $cols .= '<section class="card"><div class="card-h"><h2>Eng ko\'p ko\'rilgan sahifalar</h2><a href="/admin/stats">Statistika</a></div>'
            . ($top ? bar_list($top, fn($k) => page_label($k)) : empty_state('chart-column', 'Hali ma\'lumot yo\'q', 'Saytga tashriflar shu yerda ko\'rinadi.')) . '</section>';
    }
    if (can('users')) {
        $acts = $db->query('SELECT a.action, a.subject, a.created_at, u.username FROM activity a LEFT JOIN users u ON u.id = a.user_id WHERE a.action NOT IN (\'login\', \'logout\') ORDER BY a.id DESC LIMIT 6')->fetchAll();
        $rows = '';
        foreach ($acts as $a) {
            $rows .= '<div class="row-link"><span><b>' . e($a['username'] ?? '—') . '</b><small>' . e(activity_label($a['action'])) . ($a['subject'] ? ': ' . e($a['subject']) : '') . '</small></span><small class="muted">' . e(ago($a['created_at'])) . '</small></div>';
        }
        $cols .= '<section class="card"><div class="card-h"><h2>So\'nggi o\'zgarishlar</h2><a href="/admin/activity">Hammasi</a></div>' . ($rows ?: empty_state('clock', 'Hali o\'zgarish yo\'q')) . '</section>';
    }
    $body .= '<div class="cols">' . $cols . '</div>';
    send_admin(admin_page('Bosh panel', $body));
}

function stat_tile(string $label, string $value, string $note, string $href, string $ic): string
{
    return '<a class="tile" href="' . e($href) . '"><span class="tile-i">' . icon($ic) . '</span><b>' . e($value) . '</b><span>' . e($label) . '</span><small>' . e($note) . '</small></a>';
}
