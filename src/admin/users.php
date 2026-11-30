<?php
/**
 * Users (admin only): list, create, edit role / status / password, delete; own account; activity log.
 */
declare(strict_types=1);

function active_admins(?int $exceptId = null): int
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1" . ($exceptId ? ' AND id <> ?' : ''));
    $stmt->execute($exceptId ? [$exceptId] : []);
    return (int)$stmt->fetchColumn();
}

function role_pill(string $role): string
{
    return '<span class="pill role-' . e($role) . '">' . e(ROLES[$role] ?? $role) . '</span>';
}

function admin_users(): never
{
    $me = admin_user();
    $rows = '';
    foreach (db()->query('SELECT id, username, name, email, role, active, last_login_at, totp_enabled FROM users ORDER BY active DESC, role, username')->fetchAll() as $u) {
        $initial = mb_strtoupper(mb_substr($u['name'] ?: $u['username'], 0, 1));
        $rows .= '<a class="urow' . ((int)$u['active'] ? '' : ' off') . '" href="/admin/users/' . (int)$u['id'] . '"><span class="av">' . e($initial) . '</span>'
            . '<span class="umain"><b>' . e($u['name'] ?: $u['username']) . ((int)$u['id'] === $me['id'] ? ' <small class="muted">(siz)</small>' : '') . '</b><small>@' . e($u['username']) . ($u['email'] ? ' · ' . e($u['email']) : '') . '</small></span>'
            . ((int)$u['totp_enabled'] ? '<span class="pill ok" title="Ikki bosqichli tekshiruv yoqilgan">2FA</span>' : '<span class="pill" title="Ikki bosqichli tekshiruv yoqilmagan">2FA yo\'q</span>')
            . role_pill($u['role']) . '<small class="muted">' . ((int)$u['active'] ? ($u['last_login_at'] ? 'Kirgan: ' . e(ago($u['last_login_at'])) : 'Hali kirmagan') : 'O\'chirilgan') . '</small>'
            . '<span class="ib">' . icon('chevron-right') . '</span></a>';
    }
    $roles = '';
    foreach (ROLES as $k => $label) $roles .= '<div class="role-card">' . role_pill($k) . '<p>' . e(ROLE_HELP[$k]) . '</p></div>';
    $body = page_head('Foydalanuvchilar', btn_link('/admin/activity', 'clock', 'Faoliyat jurnali') . btn_link('/admin/users/new', 'user-plus', 'Yangi foydalanuvchi', 'primary'), 'Admin panelga kira oladigan odamlar va ularning huquqlari.')
        . '<div class="card flush"><div class="ulist">' . $rows . '</div></div>'
        . '<section class="card"><h2>Rollar</h2><div class="roles">' . $roles . '</div></section>';
    send_admin(admin_page('Foydalanuvchilar', $body));
}

function admin_user_edit(?int $id): never
{
    $me = admin_user();
    $u = ['username' => '', 'name' => '', 'email' => '', 'role' => 'editor', 'active' => 1];
    if ($id) {
        $stmt = db()->prepare('SELECT id, username, name, email, role, active, created_at, last_login_at, totp_enabled FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $u = $stmt->fetch();
        if (!$u) redirect('/admin/users');
    }
    $errors = [];
    if (is_post()) {
        $in = [
            'username' => str_in($_POST['username'] ?? '', 60),
            'name' => str_in($_POST['name'] ?? '', 120),
            'email' => str_in($_POST['email'] ?? '', 200),
            'role' => isset(ROLES[$_POST['role'] ?? '']) ? $_POST['role'] : 'editor',
            'active' => ($_POST['active'] ?? '0') === '1' ? 1 : 0,
        ];
        $password = (string)($_POST['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $in['username'])) $errors['username'] = 'Login 3-60 belgi: lotin harflari, raqamlar, nuqta, "-" yoki "_".';
        if ($in['email'] !== '' && !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email noto\'g\'ri.';
        if (!$id && strlen($password) < 10) $errors['password'] = 'Parol kamida 10 belgidan iborat bo\'lsin.';
        if ($id && $password !== '' && strlen($password) < 10) $errors['password'] = 'Yangi parol kamida 10 belgidan iborat bo\'lsin.';
        if ($id === $me['id'] && ($in['role'] !== 'admin' || !$in['active'])) $errors['role'] = 'O\'zingizni admin\'likdan chiqara yoki o\'chira olmaysiz.';
        if ($id && $u['role'] === 'admin' && ($in['role'] !== 'admin' || !$in['active']) && active_admins($id) === 0) $errors['role'] = 'Kamida bitta faol admin qolishi kerak.';
        $dup = db()->prepare('SELECT id FROM users WHERE username = ?' . ($id ? ' AND id <> ?' : ''));
        $dup->execute($id ? [$in['username'], $id] : [$in['username']]);
        if ($dup->fetchColumn()) $errors['username'] = 'Bu login band.';
        if (!$errors) {
            if ($id) {
                db()->prepare('UPDATE users SET username = ?, name = ?, email = ?, role = ?, active = ? WHERE id = ?')
                    ->execute([$in['username'], $in['name'], $in['email'], $in['role'], $in['active'], $id]);
                if ($password !== '') db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                log_activity('user_save', $in['username']);
            } else {
                db()->prepare('INSERT INTO users (username, name, email, role, active, password_hash) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$in['username'], $in['name'], $in['email'], $in['role'], $in['active'], password_hash($password, PASSWORD_DEFAULT)]);
                $id = (int)db()->lastInsertId();
                log_activity('user_create', $in['username']);
            }
            flash('Saqlandi.');
            redirect('/admin/users');
        }
        $u = array_merge($u, $in);
    }
    $err = fn($k) => isset($errors[$k]) ? '<p class="err">' . e($errors[$k]) . '</p>' : '';
    $cls = fn($k) => 'field' . (isset($errors[$k]) ? ' has-err' : '');
    $roleOpts = '';
    foreach (ROLES as $k => $label) {
        $roleOpts .= '<label class="radio-card"><input type="radio" name="role" value="' . e($k) . '"' . ($u['role'] === $k ? ' checked' : '') . '/><span><b>' . e($label) . '</b><small>' . e(ROLE_HELP[$k]) . '</small></span></label>';
    }
    $title = $id ? ($u['name'] ?: $u['username']) : 'Yangi foydalanuvchi';
    $form = '<form method="post" class="card form-card stack narrow-form">' . csrf_field()
        . '<div class="grid2"><div class="' . $cls('name') . '"><label class="lbl" for="nm">Ism</label><input id="nm" name="name" value="' . e($u['name']) . '" autocomplete="off"/></div>'
        . '<div class="' . $cls('email') . '"><label class="lbl" for="em">Email</label><input id="em" type="email" name="email" value="' . e($u['email']) . '" autocomplete="off"/>' . $err('email') . '</div></div>'
        . '<div class="' . $cls('username') . '"><label class="lbl" for="un">Login <em class="req">*</em></label><input id="un" name="username" value="' . e($u['username']) . '" required autocomplete="off"/>' . $err('username') . '</div>'
        . '<div class="' . $cls('password') . '"><label class="lbl" for="pw">' . ($id ? 'Yangi parol' : 'Parol <em class="req">*</em>') . '</label><input id="pw" type="password" name="password" autocomplete="new-password" minlength="10"' . ($id ? '' : ' required') . '/><p class="help">' . ($id ? 'Bo\'sh qoldirsangiz parol o\'zgarmaydi. ' : '') . 'Kamida 10 belgi.</p>' . $err('password') . '</div>'
        . '<div class="' . $cls('role') . '"><span class="lbl">Rol</span><div class="radio-cards">' . $roleOpts . '</div>' . $err('role') . '</div>'
        . '<div class="field"><label class="check"><input type="hidden" name="active" value="0"/><input type="checkbox" name="active" value="1"' . ((int)$u['active'] ? ' checked' : '') . '/> Faol (admin panelga kira oladi)</label></div>'
        . '<div class="row-end"><button class="b primary" type="submit">' . icon('check') . 'Saqlash</button></div></form>';
    $meta = $id ? '<p class="help">Yaratilgan: ' . e(fmt_dt($u['created_at'] ?? null)) . ' · Oxirgi kirish: ' . e(fmt_dt($u['last_login_at'] ?? null) ?: '—') . '</p>' : '';
    $tfa = $id && !empty($u['totp_enabled']) && $id !== $me['id']
        ? '<form method="post" action="/admin/users/' . $id . '/reset-2fa" class="danger-zone" data-confirm="Bu foydalanuvchining 2FA sini o\'chirasizmi? Faqat telefoni yo\'qolgan bo\'lsa qiling.">' . csrf_field()
            . '<div><b>2FA yoqilgan</b><p class="help">Telefoni yo\'qolgan bo\'lsa, 2FA ni o\'chiring; u keyin profilidan qayta yoqadi.</p></div><button class="b danger" type="submit">2FA ni o\'chirish</button></form>'
        : '';
    $delete = $id && $id !== $me['id'] ? '<form method="post" action="/admin/users/' . $id . '/delete" class="danger-zone" data-confirm="Foydalanuvchini o\'chirasizmi?">' . csrf_field()
        . '<div><b>O\'chirish</b><p class="help">Vaqtincha to\'xtatish uchun "Faol" belgisini olib qo\'yish kifoya.</p></div><button class="b danger" type="submit">' . icon('trash-2') . 'O\'chirish</button></form>' : '';
    send_admin(admin_page($title, back_link('/admin/users', 'Foydalanuvchilar') . page_head($title, '', $meta) . $form . $tfa . $delete), $errors ? 422 : 200);
}

function admin_user_delete(int $id): never
{
    $me = admin_user();
    if (is_post() && $id !== $me['id']) {
        $stmt = db()->prepare('SELECT username, role FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $u = $stmt->fetch();
        if ($u && ($u['role'] !== 'admin' || active_admins($id) > 0)) {
            db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            db()->prepare('UPDATE messages SET assigned_to = NULL WHERE assigned_to = ?')->execute([$id]);
            log_activity('user_delete', $u['username']);
            flash('Foydalanuvchi o\'chirildi.');
        } else {
            flash('Oxirgi admin\'ni o\'chirib bo\'lmaydi.', 'err');
        }
    }
    redirect('/admin/users');
}

/** Own profile: name, email and password */
function admin_account(): never
{
    $me = admin_user();
    $errors = [];
    if (is_post()) {
        $name = str_in($_POST['name'] ?? '', 120);
        $email = str_in($_POST['email'] ?? '', 200);
        $new = (string)($_POST['new'] ?? '');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email noto\'g\'ri.';
        if ($new !== '') {
            $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
            $stmt->execute([$me['id']]);
            if (!password_verify((string)($_POST['current'] ?? ''), (string)$stmt->fetchColumn())) $errors['current'] = 'Hozirgi parol noto\'g\'ri.';
            elseif (strlen($new) < 10) $errors['new'] = 'Yangi parol kamida 10 belgidan iborat bo\'lsin.';
            elseif ($new !== ($_POST['new2'] ?? '')) $errors['new2'] = 'Yangi parollar bir xil emas.';
        }
        if (!$errors) {
            db()->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?')->execute([$name, $email, $me['id']]);
            if ($new !== '') {
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
                session_regenerate_id(true);
                log_activity('password_change');
            }
            flash('Saqlandi.');
            redirect('/admin/account');
        }
        $me = array_merge($me, ['name' => $name, 'email' => $email]);
    }
    $err = fn($k) => isset($errors[$k]) ? '<p class="err">' . e($errors[$k]) . '</p>' : '';
    $cls = fn($k) => 'field' . (isset($errors[$k]) ? ' has-err' : '');
    $form = '<form method="post" class="card form-card stack narrow-form">' . csrf_field()
        . '<h2>Profil</h2><div class="grid2"><div class="field"><label class="lbl" for="nm">Ism</label><input id="nm" name="name" value="' . e($me['name']) . '"/></div>'
        . '<div class="' . $cls('email') . '"><label class="lbl" for="em">Email</label><input id="em" type="email" name="email" value="' . e($me['email']) . '"/>' . $err('email') . '</div></div>'
        . '<p class="help">Login: <b>' . e($me['username']) . '</b> · Rol: ' . role_pill($me['role']) . '</p>'
        . '<h2>Parolni o\'zgartirish</h2><p class="help">O\'zgartirmoqchi bo\'lmasangiz, bo\'sh qoldiring.</p>'
        . '<div class="' . $cls('current') . '"><label class="lbl" for="c">Hozirgi parol</label><input id="c" type="password" name="current" autocomplete="current-password"/>' . $err('current') . '</div>'
        . '<div class="grid2"><div class="' . $cls('new') . '"><label class="lbl" for="n">Yangi parol</label><input id="n" type="password" name="new" autocomplete="new-password" minlength="10"/>' . $err('new') . '</div>'
        . '<div class="' . $cls('new2') . '"><label class="lbl" for="n2">Takrorlang</label><input id="n2" type="password" name="new2" autocomplete="new-password" minlength="10"/>' . $err('new2') . '</div></div>'
        . '<div class="row-end"><button class="b primary" type="submit">' . icon('check') . 'Saqlash</button></div></form>';
    $st = db()->prepare('SELECT totp_enabled FROM users WHERE id = ?');
    $st->execute([$me['id']]);
    $on = (bool)$st->fetchColumn();
    $tfa = '<a class="card tfa-card narrow-form" href="/admin/account/2fa"><span class="tile-i">' . icon('shield-check') . '</span><span><b>Ikki bosqichli tekshiruv (2FA)</b><small>'
        . ($on ? 'Yoqilgan. Boshqarish uchun bosing.' : 'Yoqilmagan. Authenticator ilovasi bilan hisobingizni himoyalang — tavsiya qilinadi.') . '</small></span>'
        . ($on ? '<span class="pill ok">Yoqilgan</span>' : '<span class="pill st-proposal">Yoqing</span>') . '</a>';
    send_admin(admin_page('Profil', page_head('Mening profilim') . $tfa . $form), $errors ? 422 : 200);
}

const ACTIVITY_LABELS = [
    'login' => 'Kirdi', 'logout' => 'Chiqdi', 'password_change' => 'Parolini o\'zgartirdi',
    'template_save' => 'Template saqlandi', 'template_create' => 'Template yaratildi', 'template_duplicate' => 'Template nusxalandi',
    'templates_reorder' => 'Template\'lar tartibi o\'zgardi', 'templates_quick' => 'Tez yaratildi', 'templates_import' => 'Import qilindi',
    'templates_publish' => 'Saytda ko\'rsatildi', 'templates_hide' => 'Yashirildi', 'templates_delete' => 'Template\'lar o\'chirildi', 'templates_delete_one' => 'Template o\'chirildi',
    'article_save' => 'Maqola saqlandi', 'article_create' => 'Maqola yaratildi', 'article_duplicate' => 'Maqola nusxalandi', 'articles_delete' => 'Maqola o\'chirildi',
    'page_save' => 'Sahifa saqlandi', 'integrations_save' => 'Integratsiyalar saqlandi',
    'lead_status' => 'Lead holati', 'lead_assign' => 'Lead biriktirildi', 'lead_note' => 'Lead\'ga izoh', 'messages_delete' => 'Lead o\'chirildi', 'leads_bulk' => 'Lead\'lar o\'zgardi',
    'user_save' => 'Foydalanuvchi saqlandi', 'user_create' => 'Foydalanuvchi yaratildi', 'user_delete' => 'Foydalanuvchi o\'chirildi',
    'sitemap_submit' => 'Sitemap Google\'ga yuborildi', '2fa_on' => '2FA yoqildi', '2fa_off' => '2FA o\'chirildi', '2fa_codes' => 'Yangi zaxira kodlar', '2fa_reset' => '2FA admin tomonidan o\'chirildi', 'leads_export' => 'Lead\'lar eksport qilindi',
];

function activity_label(string $action): string
{
    return ACTIVITY_LABELS[$action] ?? $action;
}

function admin_activity(): never
{
    $rows = '';
    foreach (db()->query('SELECT a.action, a.subject, a.created_at, u.username, u.name FROM activity a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 300')->fetchAll() as $a) {
        $rows .= '<tr><td class="muted nowrap">' . e(fmt_dt($a['created_at'])) . '</td><td><b>' . e($a['name'] ?: ($a['username'] ?? '—')) . '</b></td><td>' . e(activity_label($a['action'])) . '</td><td class="muted">' . e($a['subject']) . '</td></tr>';
    }
    $body = back_link('/admin/users', 'Foydalanuvchilar') . page_head('Faoliyat jurnali', '', 'Kim, qachon, nimani o\'zgartirgani (oxirgi 300 ta).')
        . '<div class="card flush">' . ($rows ? '<table class="tbl"><thead><tr><th>Vaqt</th><th>Kim</th><th>Amal</th><th>Nima</th></tr></thead><tbody>' . $rows . '</tbody></table>' : empty_state('clock', 'Hali yozuv yo\'q')) . '</div>';
    send_admin(admin_page('Faoliyat', $body));
}
