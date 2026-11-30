<?php
/**
 * Admin panel (/admin): login, first-account setup, content editing, messages, users.
 * Security: password_hash logins with throttling, session cookie limited to /admin,
 * CSRF token on every POST, all output escaped, uploads checked by type and size.
 */
declare(strict_types=1);

require __DIR__ . '/admin_schema.php';
require __DIR__ . '/admin_forms.php';

/* ---------------- Auth, CSRF, flash ---------------- */

function admin_user(): ?array
{
    $id = $_SESSION['uid'] ?? null;
    if (!$id) return null;
    static $user = null;
    if ($user && $user['id'] === $id) return $user;
    $stmt = db()->prepare('SELECT id, username FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $user = $stmt->fetch() ?: null;
    if ($user) $user['id'] = (int)$user['id'];
    return $user;
}

function require_login(): array
{
    $u = admin_user();
    if (!$u) {
        if (users_count() === 0) redirect('/admin/setup');
        redirect('/admin/login');
    }
    return $u;
}

function users_count(): int
{
    return (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
}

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
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        echo admin_page('Sessiya eskirgan', '<div class="card"><p>Sahifa eskirib qolgan. Orqaga qaytib, sahifani yangilang va qayta urinib ko\'ring.</p></div>');
        exit;
    }
}

function flash(?string $msg = null, string $kind = 'ok'): ?array
{
    if ($msg !== null) { $_SESSION['flash'] = [$kind, $msg]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function too_many_attempts(): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)');
    $stmt->execute([client_ip()]);
    return (int)$stmt->fetchColumn() >= 8;
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/* ---------------- Layout ---------------- */

function admin_page(string $title, string $body, bool $chrome = true): string
{
    $u = $chrome ? admin_user() : null;
    $nav = '';
    if ($u) {
        $unread = (int)db()->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
        $path = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
        $items = [
            ['/admin', 'layout-dashboard', 'Bosh panel', ''],
            ['/admin/templates', 'layout-template', 'Template\'lar', ''],
            ['/admin/articles', 'file-text', 'Maqolalar', ''],
            ['/admin/pages/home', 'house', 'Bosh sahifa', ''],
            ['/admin/pages/launch', 'rocket', 'Launch sahifasi', ''],
            ['/admin/settings', 'settings', 'Sozlamalar', ''],
            ['/admin/messages', 'inbox', 'Xabarlar', $unread ? '<b class="badge">' . $unread . '</b>' : ''],
            ['/admin/users', 'users', 'Foydalanuvchilar', ''],
        ];
        foreach ($items as [$href, $ic, $label, $badge]) {
            $on = $href === '/admin' ? $path === '/admin' : str_starts_with($path, $href);
            $nav .= '<a href="' . $href . '"' . ($on ? ' class="on" aria-current="page"' : '') . '>' . icon($ic) . '<span>' . e($label) . '</span>' . $badge . '</a>';
        }
    }
    $f = $chrome ? flash() : null;
    $flash = $f ? '<div class="flash ' . e($f[0]) . '" role="status">' . e($f[1]) . '</div>' : '';
    $side = $u ? '<aside class="side"><a class="brand" href="/admin">' . logo_badge() . '<span>Templato</span></a><nav>' . $nav . '</nav>'
        . '<div class="side-b"><a href="/" target="_blank" rel="noopener">' . icon('external-link') . '<span>Saytni ochish</span></a>'
        . '<form method="post" action="/admin/logout">' . csrf_field() . '<button type="submit">' . icon('log-out') . '<span>Chiqish (' . e($u['username']) . ')</span></button></form></div></aside>' : '';
    return '<!DOCTYPE html><html lang="uz"><head><meta charset="utf-8"/><meta name="viewport" content="width=device-width, initial-scale=1"/><meta name="robots" content="noindex, nofollow"/>'
        . '<title>' . e($title) . ' — Templato admin</title><link rel="icon" href="/icon.svg" type="image/svg+xml"/><link rel="stylesheet" href="' . e(asset('/assets/admin.css')) . '"/></head>'
        . '<body class="' . ($u ? 'with-side' : 'bare') . '">' . $side . '<main class="main">' . $flash . $body . '</main>'
        . '<script>window.CSRF=' . json_encode(csrf_token()) . '</script><script src="' . e(asset('/assets/admin.js')) . '" defer></script></body></html>';
}

function page_head(string $title, string $actions = '', string $sub = ''): string
{
    return '<header class="ph"><div><h1>' . e($title) . '</h1>' . ($sub ? '<p class="sub">' . $sub . '</p>' : '') . '</div><div class="ph-a">' . $actions . '</div></header>';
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

/* ---------------- Router ---------------- */

function admin_dispatch(string $path): void
{
    start_session();
    if (is_post()) check_csrf();
    $path = '/' . trim($path, '/');

    if ($path === '/login') admin_login();
    if ($path === '/setup') admin_setup();
    if ($path === '/logout' && is_post()) { session_destroy(); redirect('/admin/login'); }

    require_login();
    switch (true) {
        case $path === '/': admin_dashboard();
        case $path === '/upload': admin_upload();
        case $path === '/preview': admin_preview();
        case $path === '/templates': admin_templates_list();
        case $path === '/templates/new': admin_template_edit(null);
        case (bool)preg_match('#^/templates/(\d+)$#', $path, $m): admin_template_edit((int)$m[1]);
        case (bool)preg_match('#^/templates/(\d+)/delete$#', $path, $m): admin_delete('templates', (int)$m[1]);
        case $path === '/articles': admin_articles_list();
        case $path === '/articles/new': admin_article_edit(null);
        case (bool)preg_match('#^/articles/(\d+)$#', $path, $m): admin_article_edit((int)$m[1]);
        case (bool)preg_match('#^/articles/(\d+)/delete$#', $path, $m): admin_delete('articles', (int)$m[1]);
        case $path === '/pages/home': admin_page_edit('home', 'Bosh sahifa', schema_home(), '/');
        case $path === '/pages/launch': admin_page_edit('launch', 'Launch sahifasi', schema_launch(), '/launch');
        case $path === '/settings': admin_page_edit('settings', 'Sozlamalar', schema_settings(), '/contact');
        case $path === '/messages': admin_messages();
        case (bool)preg_match('#^/messages/(\d+)$#', $path, $m): admin_message((int)$m[1]);
        case (bool)preg_match('#^/messages/(\d+)/delete$#', $path, $m): admin_delete('messages', (int)$m[1]);
        case $path === '/users': admin_users();
        case (bool)preg_match('#^/users/(\d+)/delete$#', $path, $m): admin_user_delete((int)$m[1]);
        case $path === '/account': admin_account();
    }
    send_admin(admin_page('Topilmadi', page_head('Sahifa topilmadi') . '<div class="card"><p><a href="/admin">Bosh panelga qaytish</a></p></div>'), 404);
}

/* ---------------- Login and setup ---------------- */

function auth_box(string $title, string $intro, string $form, string $error = ''): string
{
    return '<div class="auth"><div class="auth-card"><div class="brand">' . logo_badge() . '<span>Templato</span></div><h1>' . e($title) . '</h1><p class="sub">' . $intro . '</p>'
        . ($error ? '<div class="flash err">' . e($error) . '</div>' : '') . $form . '</div></div>';
}

function admin_login(): never
{
    if (users_count() === 0) redirect('/admin/setup');
    if (admin_user()) redirect('/admin');
    $error = '';
    $username = '';
    if (is_post()) {
        $username = str_in($_POST['username'] ?? '', 60);
        $password = (string)($_POST['password'] ?? '');
        if (too_many_attempts()) {
            $error = 'Juda ko\'p urinish. 15 daqiqadan keyin qayta urinib ko\'ring.';
        } else {
            $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE username = ?');
            $stmt->execute([$username]);
            $row = $stmt->fetch();
            if ($row && password_verify($password, $row['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['uid'] = (int)$row['id'];
                unset($_SESSION['csrf']);
                db()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([client_ip()]);
                db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$row['id']]);
                if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
                }
                redirect('/admin');
            }
            db()->prepare('INSERT INTO login_attempts (ip) VALUES (?)')->execute([client_ip()]);
            usleep(400000);
            $error = 'Login yoki parol noto\'g\'ri.';
        }
    }
    $form = '<form method="post" class="stack">' . csrf_field()
        . '<div class="field"><label class="lbl" for="u">Login</label><input id="u" name="username" autocomplete="username" required value="' . e($username) . '" autofocus/></div>'
        . '<div class="field"><label class="lbl" for="p">Parol</label><input id="p" type="password" name="password" autocomplete="current-password" required/></div>'
        . '<button class="b primary" type="submit">Kirish</button></form>';
    send_admin(admin_page('Kirish', auth_box('Admin panelga kirish', 'Templato saytini boshqarish.', $form, $error), false));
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
        elseif (!hash_equals($key, (string)($_POST['setup_key'] ?? ''))) {
            db()->prepare('INSERT INTO login_attempts (ip) VALUES (?)')->execute([client_ip()]);
            $error = 'Sozlash kaliti noto\'g\'ri (config.php dagi setup_key).';
        } elseif (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username)) $error = 'Login 3-60 belgi: lotin harflari, raqamlar, nuqta, "-" yoki "_".';
        elseif (strlen($password) < 10) $error = 'Parol kamida 10 belgidan iborat bo\'lsin.';
        elseif ($password !== ($_POST['password2'] ?? '')) $error = 'Parollar bir xil emas.';
        else {
            db()->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)')->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)db()->lastInsertId();
            unset($_SESSION['csrf']);
            flash('Hisob yaratildi. Xush kelibsiz!');
            redirect('/admin');
        }
    }
    $form = '<form method="post" class="stack">' . csrf_field()
        . '<div class="field"><label class="lbl" for="k">Sozlash kaliti</label><input id="k" type="password" name="setup_key" required/><p class="help">config.php faylidagi <code>setup_key</code> qiymati.</p></div>'
        . '<div class="field"><label class="lbl" for="u">Login</label><input id="u" name="username" autocomplete="username" required value="' . e($username) . '"/></div>'
        . '<div class="field"><label class="lbl" for="p">Parol (kamida 10 belgi)</label><input id="p" type="password" name="password" autocomplete="new-password" minlength="10" required/></div>'
        . '<div class="field"><label class="lbl" for="p2">Parolni takrorlang</label><input id="p2" type="password" name="password2" autocomplete="new-password" minlength="10" required/></div>'
        . '<button class="b primary" type="submit">Hisob yaratish</button></form>';
    send_admin(admin_page('Sozlash', auth_box('Birinchi sozlash', 'Admin hisobini yarating. Bu sahifa faqat birinchi hisob yaratilguncha ishlaydi.', $form, $error), false));
}

/* ---------------- Dashboard ---------------- */

function admin_dashboard(): never
{
    $db = db();
    $stats = [
        ['Template\'lar', (int)$db->query('SELECT COUNT(*) FROM templates')->fetchColumn(), '/admin/templates', 'layout-template'],
        ['Maqolalar', (int)$db->query('SELECT COUNT(*) FROM articles')->fetchColumn(), '/admin/articles', 'file-text'],
        ['O\'qilmagan xabarlar', (int)$db->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn(), '/admin/messages', 'inbox'],
    ];
    $cards = '';
    foreach ($stats as [$label, $n, $href, $ic]) {
        $cards .= '<a class="stat" href="' . $href . '">' . icon($ic) . '<b>' . $n . '</b><span>' . e($label) . '</span></a>';
    }
    $msgs = $db->query('SELECT id, name, topic, is_read, created_at FROM messages ORDER BY id DESC LIMIT 5')->fetchAll();
    $rows = '';
    foreach ($msgs as $m) {
        $rows .= '<tr class="' . ($m['is_read'] ? '' : 'unread') . '"><td><a href="/admin/messages/' . (int)$m['id'] . '">' . e($m['name']) . '</a></td><td>' . e($m['topic']) . '</td><td class="muted">' . e(fmt_dt($m['created_at'])) . '</td></tr>';
    }
    $quick = '<div class="quick">' . btn_link('/admin/templates/new', 'plus', 'Yangi template') . btn_link('/admin/articles/new', 'plus', 'Yangi maqola') . btn_link('/admin/pages/home', 'house', 'Bosh sahifani tahrirlash') . '</div>';
    $body = page_head('Bosh panel', '', 'Saytdagi barcha kontentni shu yerdan boshqarasiz.')
        . '<div class="stats">' . $cards . '</div>' . $quick
        . '<section class="card"><h2>So\'nggi xabarlar</h2>' . ($rows ? '<table class="tbl"><tbody>' . $rows . '</tbody></table>' : '<p class="muted">Hozircha xabar yo\'q.</p>') . '</section>';
    send_admin(admin_page('Bosh panel', $body));
}

function btn_link(string $href, string $ic, string $label, string $cls = 'ghost'): string
{
    return '<a class="b ' . $cls . '" href="' . e($href) . '">' . icon($ic) . e($label) . '</a>';
}

function fmt_dt(?string $dt): string
{
    return $dt ? date('d.m.Y H:i', strtotime($dt)) : '';
}

/* ---------------- Templates ---------------- */

function admin_templates_list(): never
{
    $rows = '';
    foreach (templates(true) as $t) {
        $rows .= '<tr><td class="thumb">' . ($t['images'] ? '<img src="' . e($t['images'][0]) . '" alt=""/>' : '') . '</td>'
            . '<td><a href="/admin/templates/' . $t['id'] . '"><b>' . e($t['name']) . '</b></a><div class="muted">' . e($t['sub']) . '</div></td>'
            . '<td>' . e(TEMPLATE_GROUPS[$t['group']] ?? $t['group']) . '</td><td>' . $t['order'] . '</td>'
            . '<td>' . ($t['published'] ? '<span class="pill ok">Ko\'rinadi</span>' : '<span class="pill">Yashirin</span>') . '</td>'
            . '<td class="act"><a class="ib" href="/templates/' . e($t['slug']) . '" target="_blank" rel="noopener" title="Saytda ko\'rish">' . icon('eye') . '</a><a class="ib" href="/admin/templates/' . $t['id'] . '" title="Tahrirlash">' . icon('pencil') . '</a></td></tr>';
    }
    $body = page_head('Template\'lar', btn_link('/admin/templates/new', 'plus', 'Yangi template', 'primary'), 'Tartib raqami bo\'yicha saralangan (kichik son oldinda).')
        . '<div class="card flush"><table class="tbl list"><thead><tr><th class="thumb"></th><th>Nomi</th><th>Toifa</th><th>Tartib</th><th>Holat</th><th></th></tr></thead><tbody>' . $rows . '</tbody></table></div>';
    send_admin(admin_page('Template\'lar', $body));
}

function admin_template_edit(?int $id): never
{
    $schema = schema_template();
    $row = null;
    if ($id) {
        $stmt = db()->prepare('SELECT * FROM templates WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) redirect('/admin/templates');
    }
    $values = $row ? template_from_row($row) : ['sort_order' => next_order()];
    if ($row) $values['sort_order'] = $values['order'];
    $errors = [];
    if (is_post()) {
        $values = normalize($schema, (array)($_POST['f'] ?? []), $errors);
        if (!isset($errors['slug']) && slug_taken('templates', $values['slug'], $id)) $errors['slug'] = 'Bu manzil band. Boshqasini tanlang.';
        if (!$errors) {
            $data = $values;
            unset($data['name'], $data['slug'], $data['sort_order'], $data['published']);
            if ($id) {
                db()->prepare('UPDATE templates SET slug = ?, name = ?, sort_order = ?, published = ?, data = ? WHERE id = ?')
                    ->execute([$values['slug'], $values['name'], $values['sort_order'], (int)$values['published'], json_enc($data), $id]);
                if ($row['slug'] !== $values['slug']) update_template_refs($row['slug'], $values['slug']);
            } else {
                db()->prepare('INSERT INTO templates (slug, name, sort_order, published, data) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$values['slug'], $values['name'], $values['sort_order'], (int)$values['published'], json_enc($data)]);
                $id = (int)db()->lastInsertId();
            }
            flash('Saqlandi.');
            redirect('/admin/templates/' . $id);
        }
    }
    edit_screen('templates', $id, $id ? ($row['name'] ?? '') : 'Yangi template', $schema, $values, $errors, $id && $row ? '/templates/' . $row['slug'] : null);
}

function next_order(): int
{
    return (int)db()->query('SELECT COALESCE(MAX(sort_order), 0) + 10 FROM templates')->fetchColumn();
}

function slug_taken(string $table, string $slug, ?int $id): bool
{
    $stmt = db()->prepare("SELECT id FROM $table WHERE slug = ?" . ($id ? ' AND id <> ?' : ''));
    $stmt->execute($id ? [$slug, $id] : [$slug]);
    return (bool)$stmt->fetchColumn();
}

/** Shared edit screen for templates and articles */
function edit_screen(string $kind, ?int $id, string $title, array $schema, array $values, array $errors, ?string $viewUrl): never
{
    $back = '<a class="back" href="/admin/' . $kind . '">' . icon('arrow-left') . ($kind === 'templates' ? 'Template\'lar' : 'Maqolalar') . '</a>';
    $actions = ($viewUrl ? '<a class="b ghost" href="' . e($viewUrl) . '" target="_blank" rel="noopener">' . icon('eye') . 'Saytda ko\'rish</a>' : '')
        . '<button class="b primary" type="submit" form="edit">Saqlash</button>';
    $errBox = $errors ? '<div class="flash err">Ba\'zi maydonlarda xato bor. Qizil bilan belgilangan joylarni to\'g\'rilang.</div>' : '';
    $form = '<form id="edit" class="edit" method="post" novalidate>' . csrf_field() . '<div class="card">' . render_fields($schema, $values, 'f', $errors) . '</div>'
        . '<div class="bar"><button class="b primary" type="submit">Saqlash</button></div></form>';
    $delete = $id ? '<form method="post" action="/admin/' . $kind . '/' . $id . '/delete" class="danger" data-confirm="Rostdan ham o\'chirasizmi? Buni qaytarib bo\'lmaydi.">' . csrf_field()
        . '<button class="b danger" type="submit">' . icon('trash-2') . 'O\'chirish</button></form>' : '';
    send_admin(admin_page($title, $back . page_head($title, $actions) . $errBox . $form . $delete), $errors ? 422 : 200);
}

/**
 * The home page refers to templates by slug ("Featured", "Just released", the grid).
 * Rename those references when a slug changes, and drop them when a template is deleted ($new = null).
 */
function update_template_refs(string $old, ?string $new): void
{
    $home = page_data('home');
    if (!$home) return;
    foreach (['featured', 'justReleased'] as $k) {
        if (($home['hero'][$k] ?? null) === $old) $home['hero'][$k] = $new ?? '';
    }
    $list = [];
    foreach ($home['featured'] ?? [] as $slug) {
        if ($slug !== $old) $list[] = $slug;
        elseif ($new !== null) $list[] = $new;
    }
    $home['featured'] = $list;
    db()->prepare('REPLACE INTO pages (name, data) VALUES (?, ?)')->execute(['home', json_enc($home)]);
}

function admin_delete(string $table, int $id): never
{
    if (!is_post()) redirect('/admin/' . $table);
    if ($table === 'templates') {
        $stmt = db()->prepare('SELECT slug FROM templates WHERE id = ?');
        $stmt->execute([$id]);
        $slug = $stmt->fetchColumn();
        if ($slug) update_template_refs((string)$slug, null);
    }
    db()->prepare("DELETE FROM $table WHERE id = ?")->execute([$id]);
    flash('O\'chirildi.');
    redirect('/admin/' . $table);
}

/* ---------------- Articles ---------------- */

function admin_articles_list(): never
{
    $rows = '';
    foreach (articles(true) as $a) {
        $rows .= '<tr><td class="thumb">' . ($a['cover'] ? '<img src="' . e($a['cover']) . '" alt=""/>' : '') . '</td>'
            . '<td><a href="/admin/articles/' . $a['id'] . '"><b>' . e($a['title']) . '</b></a><div class="muted">' . e(mb_strimwidth($a['excerpt'], 0, 110, '…')) . '</div></td>'
            . '<td>' . e($a['category']) . '</td><td class="muted">' . e(date('d.m.Y', strtotime($a['date']))) . '</td>'
            . '<td>' . ($a['published'] ? '<span class="pill ok">Ko\'rinadi</span>' : '<span class="pill">Yashirin</span>') . '</td>'
            . '<td class="act"><a class="ib" href="/articles/' . e($a['slug']) . '" target="_blank" rel="noopener" title="Saytda ko\'rish">' . icon('eye') . '</a><a class="ib" href="/admin/articles/' . $a['id'] . '" title="Tahrirlash">' . icon('pencil') . '</a></td></tr>';
    }
    $body = page_head('Maqolalar', btn_link('/admin/articles/new', 'plus', 'Yangi maqola', 'primary'), 'Sana bo\'yicha, eng yangisi tepada.')
        . '<div class="card flush"><table class="tbl list"><thead><tr><th class="thumb"></th><th>Sarlavha</th><th>Toifa</th><th>Sana</th><th>Holat</th><th></th></tr></thead><tbody>' . $rows . '</tbody></table></div>';
    send_admin(admin_page('Maqolalar', $body));
}

function admin_article_edit(?int $id): never
{
    $schema = schema_article();
    $row = null;
    if ($id) {
        $stmt = db()->prepare('SELECT * FROM articles WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) redirect('/admin/articles');
    }
    $values = $row ? article_from_row($row) : ['date' => date('Y-m-d')];
    $errors = [];
    if (is_post()) {
        $values = normalize($schema, (array)($_POST['f'] ?? []), $errors);
        if (!isset($errors['slug']) && slug_taken('articles', $values['slug'], $id)) $errors['slug'] = 'Bu manzil band. Boshqasini tanlang.';
        if (!$errors) {
            $data = ['excerpt' => $values['excerpt'], 'cover' => $values['cover'], 'body' => $values['body']];
            if ($id) {
                db()->prepare('UPDATE articles SET slug = ?, title = ?, category = ?, date = ?, published = ?, data = ? WHERE id = ?')
                    ->execute([$values['slug'], $values['title'], $values['category'], $values['date'], (int)$values['published'], json_enc($data), $id]);
            } else {
                db()->prepare('INSERT INTO articles (slug, title, category, date, published, data) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$values['slug'], $values['title'], $values['category'], $values['date'], (int)$values['published'], json_enc($data)]);
                $id = (int)db()->lastInsertId();
            }
            flash('Saqlandi.');
            redirect('/admin/articles/' . $id);
        }
    }
    edit_screen('articles', $id, $id ? ($row['title'] ?? '') : 'Yangi maqola', $schema, $values, $errors, $id && $row ? '/articles/' . $row['slug'] : null);
}

/* ---------------- Pages and settings ---------------- */

function admin_page_edit(string $name, string $title, array $schema, string $viewUrl): never
{
    $values = page_data($name);
    $errors = [];
    if (is_post()) {
        $values = normalize($schema, (array)($_POST['f'] ?? []), $errors);
        if (!$errors) {
            db()->prepare('REPLACE INTO pages (name, data) VALUES (?, ?)')->execute([$name, json_enc($values)]);
            flash('Saqlandi.');
            redirect('/admin/' . ($name === 'settings' ? 'settings' : 'pages/' . $name));
        }
    }
    $actions = '<a class="b ghost" href="' . e($viewUrl) . '" target="_blank" rel="noopener">' . icon('eye') . 'Saytda ko\'rish</a><button class="b primary" type="submit" form="edit">Saqlash</button>';
    $errBox = $errors ? '<div class="flash err">Ba\'zi maydonlarda xato bor. Qizil bilan belgilangan joylarni to\'g\'rilang.</div>' : '';
    $form = '<form id="edit" class="edit" method="post" novalidate>' . csrf_field() . '<div class="card">' . render_fields($schema, $values, 'f', $errors) . '</div>'
        . '<div class="bar"><button class="b primary" type="submit">Saqlash</button></div></form>';
    send_admin(admin_page($title, page_head($title, $actions) . $errBox . $form), $errors ? 422 : 200);
}

/* ---------------- Messages ---------------- */

function admin_messages(): never
{
    $rows = '';
    foreach (db()->query('SELECT id, name, email, topic, message, is_read, mailed, created_at FROM messages ORDER BY id DESC LIMIT 500')->fetchAll() as $m) {
        $rows .= '<tr class="' . ($m['is_read'] ? '' : 'unread') . '"><td><a href="/admin/messages/' . (int)$m['id'] . '"><b>' . e($m['name']) . '</b></a><div class="muted">' . e($m['email']) . '</div></td>'
            . '<td>' . e($m['topic']) . '<div class="muted">' . e(mb_strimwidth($m['message'], 0, 90, '…')) . '</div></td>'
            . '<td class="muted">' . e(fmt_dt($m['created_at'])) . '</td><td>' . ($m['mailed'] ? '<span class="pill ok">Emailga yuborildi</span>' : '<span class="pill">Faqat shu yerda</span>') . '</td></tr>';
    }
    $body = page_head('Xabarlar', '', 'Kontakt formasidan kelgan xabarlar. Email yuborilmay qolsa ham ular shu yerda saqlanadi.')
        . '<div class="card flush">' . ($rows ? '<table class="tbl list"><thead><tr><th>Kimdan</th><th>Mavzu va xabar</th><th>Sana</th><th>Email</th></tr></thead><tbody>' . $rows . '</tbody></table>' : '<p class="pad muted">Hozircha xabar yo\'q.</p>') . '</div>';
    send_admin(admin_page('Xabarlar', $body));
}

function admin_message(int $id): never
{
    $stmt = db()->prepare('SELECT * FROM messages WHERE id = ?');
    $stmt->execute([$id]);
    $m = $stmt->fetch();
    if (!$m) redirect('/admin/messages');
    if (!$m['is_read']) db()->prepare('UPDATE messages SET is_read = 1 WHERE id = ?')->execute([$id]);
    $reply = 'mailto:' . $m['email'] . '?subject=' . rawurlencode('Re: Templato — ' . $m['topic']);
    $body = '<a class="back" href="/admin/messages">' . icon('arrow-left') . 'Xabarlar</a>'
        . page_head($m['name'], '<a class="b primary" href="' . e($reply) . '">' . icon('mail') . 'Javob yozish</a>', e($m['email']) . ' · ' . e(fmt_dt($m['created_at'])))
        . '<div class="card"><p class="muted">Mavzu: ' . e($m['topic']) . '</p><div class="msg">' . nl2br(e($m['message'])) . '</div></div>'
        . '<form method="post" action="/admin/messages/' . $id . '/delete" class="danger" data-confirm="Xabarni o\'chirasizmi?">' . csrf_field() . '<button class="b danger" type="submit">' . icon('trash-2') . 'O\'chirish</button></form>';
    send_admin(admin_page('Xabar', $body));
}

/* ---------------- Users ---------------- */

function admin_users(): never
{
    $me = admin_user();
    $error = '';
    if (is_post()) {
        $username = str_in($_POST['username'] ?? '', 60);
        $password = (string)($_POST['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username)) $error = 'Login 3-60 belgi: lotin harflari, raqamlar, nuqta, "-" yoki "_".';
        elseif (strlen($password) < 10) $error = 'Parol kamida 10 belgidan iborat bo\'lsin.';
        else {
            try {
                db()->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)')->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
                flash('Foydalanuvchi qo\'shildi.');
                redirect('/admin/users');
            } catch (PDOException) {
                $error = 'Bu login band.';
            }
        }
    }
    $rows = '';
    foreach (db()->query('SELECT id, username, created_at, last_login_at FROM users ORDER BY id')->fetchAll() as $u) {
        $del = (int)$u['id'] === $me['id'] ? '<span class="muted">Siz</span>'
            : '<form method="post" action="/admin/users/' . (int)$u['id'] . '/delete" data-confirm="Foydalanuvchini o\'chirasizmi?">' . csrf_field() . '<button class="ib" type="submit" title="O\'chirish">' . icon('trash-2') . '</button></form>';
        $rows .= '<tr><td><b>' . e($u['username']) . '</b></td><td class="muted">Oxirgi kirish: ' . e(fmt_dt($u['last_login_at']) ?: '—') . '</td><td class="act">' . $del . '</td></tr>';
    }
    $add = '<section class="card"><h2>Yangi foydalanuvchi</h2>' . ($error ? '<div class="flash err">' . e($error) . '</div>' : '')
        . '<form method="post" class="row-form">' . csrf_field()
        . '<div class="field"><label class="lbl" for="nu">Login</label><input id="nu" name="username" autocomplete="off" required/></div>'
        . '<div class="field"><label class="lbl" for="np">Parol (kamida 10 belgi)</label><input id="np" type="password" name="password" autocomplete="new-password" minlength="10" required/></div>'
        . '<button class="b primary" type="submit">Qo\'shish</button></form></section>';
    $body = page_head('Foydalanuvchilar', btn_link('/admin/account', 'key-round', 'Parolimni o\'zgartirish'), 'Admin panelga kira oladigan odamlar.')
        . '<div class="card flush"><table class="tbl list"><tbody>' . $rows . '</tbody></table></div>' . $add;
    send_admin(admin_page('Foydalanuvchilar', $body));
}

function admin_user_delete(int $id): never
{
    $me = admin_user();
    if (is_post() && $id !== $me['id']) {
        db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        flash('Foydalanuvchi o\'chirildi.');
    }
    redirect('/admin/users');
}

function admin_account(): never
{
    $me = admin_user();
    $error = '';
    if (is_post()) {
        $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$me['id']]);
        $hash = (string)$stmt->fetchColumn();
        $new = (string)($_POST['new'] ?? '');
        if (!password_verify((string)($_POST['current'] ?? ''), $hash)) $error = 'Hozirgi parol noto\'g\'ri.';
        elseif (strlen($new) < 10) $error = 'Yangi parol kamida 10 belgidan iborat bo\'lsin.';
        elseif ($new !== ($_POST['new2'] ?? '')) $error = 'Yangi parollar bir xil emas.';
        else {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            session_regenerate_id(true);
            flash('Parol o\'zgartirildi.');
            redirect('/admin/users');
        }
    }
    $body = '<a class="back" href="/admin/users">' . icon('arrow-left') . 'Foydalanuvchilar</a>' . page_head('Parolni o\'zgartirish')
        . '<section class="card narrow">' . ($error ? '<div class="flash err">' . e($error) . '</div>' : '')
        . '<form method="post" class="stack">' . csrf_field()
        . '<div class="field"><label class="lbl" for="c">Hozirgi parol</label><input id="c" type="password" name="current" autocomplete="current-password" required/></div>'
        . '<div class="field"><label class="lbl" for="n">Yangi parol (kamida 10 belgi)</label><input id="n" type="password" name="new" autocomplete="new-password" minlength="10" required/></div>'
        . '<div class="field"><label class="lbl" for="n2">Yangi parolni takrorlang</label><input id="n2" type="password" name="new2" autocomplete="new-password" minlength="10" required/></div>'
        . '<button class="b primary" type="submit">Saqlash</button></form></section>';
    send_admin(admin_page('Parol', $body));
}

/* ---------------- Uploads and preview (AJAX) ---------------- */

const UPLOAD_TYPES = [
    'image' => ['image/webp' => 'webp', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/avif' => 'avif'],
    'video' => ['video/mp4' => 'mp4', 'video/webm' => 'webm'],
];

function admin_upload(): never
{
    if (!is_post()) json_response(405, ['error' => 'POST kerak']);
    $kind = ($_POST['kind'] ?? '') === 'video' ? 'video' : 'image';
    $file = $_FILES['file'] ?? null;
    if (!$file || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        $msg = in_array($code, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? 'Fayl serverning yuklash chegarasidan katta (PHP upload_max_filesize).'
            : 'Fayl yuklanmadi.';
        json_response(400, ['error' => $msg]);
    }
    $limitMb = (int)config($kind === 'video' ? 'max_video_mb' : 'max_image_mb', $kind === 'video' ? 60 : 8);
    if ($file['size'] > $limitMb * 1024 * 1024) json_response(400, ['error' => "Fayl juda katta. Chegara: {$limitMb} MB."]);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
    $ext = UPLOAD_TYPES[$kind][$mime] ?? null;
    if (!$ext) json_response(400, ['error' => $kind === 'video' ? 'Faqat MP4 yoki WebM video.' : 'Faqat WebP, JPG, PNG, GIF yoki AVIF rasm.']);
    if ($kind === 'image' && $mime !== 'image/avif' && @getimagesize($file['tmp_name']) === false) json_response(400, ['error' => 'Rasm buzilgan.']);

    $base = strtolower(pathinfo((string)$file['name'], PATHINFO_FILENAME));
    $base = trim(preg_replace('/[^a-z0-9]+/', '-', $base), '-') ?: $kind;
    $base = substr($base, 0, 40);
    $dir = '/uploads/' . date('Y/m');
    if (!is_dir(PUB . $dir) && !mkdir(PUB . $dir, 0755, true)) json_response(500, ['error' => 'uploads papkasiga yozib bo\'lmadi. Ruxsatlarni tekshiring.']);
    $name = $base . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], PUB . $dir . '/' . $name)) json_response(500, ['error' => 'Faylni saqlab bo\'lmadi.']);
    @chmod(PUB . $dir . '/' . $name, 0644);
    json_response(200, ['path' => $dir . '/' . $name]);
}

function admin_preview(): never
{
    if (!is_post()) json_response(405, ['error' => 'POST kerak']);
    json_response(200, ['html' => markdown((string)($_POST['body'] ?? ''))]);
}
