<?php
/**
 * Content screens: templates (list with drag-and-drop order, bulk actions, quick create, duplicate),
 * articles, and the page editors (home, launch, settings).
 */
declare(strict_types=1);

/* ---------------- Templates ---------------- */

function admin_templates_list(): never
{
    if (is_post()) {
        // Bulk actions on the selected templates
        $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
        $action = (string)($_POST['action'] ?? '');
        if ($ids && in_array($action, ['publish', 'hide', 'delete'], true)) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            if ($action === 'delete') {
                $slugs = db()->prepare("SELECT slug FROM templates WHERE id IN ($in)");
                $slugs->execute($ids);
                foreach ($slugs->fetchAll(PDO::FETCH_COLUMN) as $slug) update_template_refs((string)$slug, null);
                db()->prepare("DELETE FROM templates WHERE id IN ($in)")->execute($ids);
            } else {
                db()->prepare("UPDATE templates SET published = ? WHERE id IN ($in)")->execute(array_merge([$action === 'publish' ? 1 : 0], $ids));
            }
            log_activity('templates_' . $action, count($ids) . ' ta');
            flash(count($ids) . ' ta template: ' . ['publish' => 'saytda ko\'rsatildi', 'hide' => 'yashirildi', 'delete' => 'o\'chirildi'][$action] . '.');
        }
        redirect('/admin/templates');
    }
    $all = templates(true);
    $rows = '';
    foreach ($all as $t) {
        $cover = $t['images'][0] ?? '';
        $rows .= '<div class="trow" data-id="' . $t['id'] . '" data-search="' . e(mb_strtolower($t['name'] . ' ' . $t['sub'] . ' ' . $t['cat'] . ' ' . $t['slug'])) . '">'
            . '<span class="grip" title="Sudrab tartibni o\'zgartiring">' . icon('grip-vertical') . '</span>'
            . '<label class="cb"><input type="checkbox" name="ids[]" value="' . $t['id'] . '" form="bulk"/></label>'
            . '<a class="thumb" href="/admin/templates/' . $t['id'] . '">' . ($cover ? '<img src="' . e($cover) . '" alt="" loading="lazy"/>' : icon('image')) . (!empty($t['coverVideo']) ? '<span class="vbadge" title="Video muqova bor">' . icon('play') . '</span>' : '') . '</a>'
            . '<a class="tmain" href="/admin/templates/' . $t['id'] . '"><b>' . e($t['name']) . '</b><small>' . e($t['sub'] ?: 'Tavsif yo\'q') . '</small></a>'
            . '<span class="tcat">' . e(TEMPLATE_GROUPS[$t['group']] ?? $t['group']) . '</span>'
            . '<span>' . ($t['published'] ? '<span class="pill ok">Saytda</span>' : '<span class="pill">Qoralama</span>') . '</span>'
            . '<span class="act">'
            . '<a class="ib" href="/templates/' . e($t['slug']) . '" target="_blank" rel="noopener" title="Saytda ko\'rish">' . icon('eye') . '</a>'
            . '<form method="post" action="/admin/templates/' . $t['id'] . '/duplicate">' . csrf_field() . '<button class="ib" type="submit" title="Nusxa olish">' . icon('copy') . '</button></form>'
            . '<a class="ib" href="/admin/templates/' . $t['id'] . '" title="Tahrirlash">' . icon('pencil') . '</a></span></div>';
    }
    $actions = btn_link('/admin/templates/import', 'upload', 'Import (CSV, Excel, ZIP)') . btn_link('/admin/templates/new', 'plus', 'Yangi template', 'primary');
    $quick = '<div class="dropzone quick-create" data-quick-create tabindex="0" role="button" aria-label="Muqova rasmlaridan template yaratish">'
        . icon('images') . '<div><b>Tez yaratish</b><span>Bir nechta muqova rasmini shu yerga tashlang yoki bosib tanlang. Har biridan qoralama template yaratiladi, keyin ma\'lumotlarini to\'ldirasiz.</span></div>'
        . '<input type="file" accept="image/webp,image/jpeg,image/png,image/avif" multiple hidden/><div class="dz-progress"></div></div>';
    $toolbar = '<div class="toolbar"><label class="search">' . icon('search') . '<input type="search" placeholder="Qidirish" data-filter=".trow"/></label>'
        . '<form id="bulk" method="post" class="bulk" data-bulk>' . csrf_field()
        . '<span class="bulk-n">0 ta tanlandi</span><select name="action"><option value="publish">Saytda ko\'rsatish</option><option value="hide">Yashirish (qoralama)</option><option value="delete">O\'chirish</option></select>'
        . '<button class="b ghost sm" type="submit">Bajarish</button></form></div>';
    $list = $all
        ? '<div class="tlist sortable" data-sortable data-save="/admin/templates/reorder">' . $rows . '</div><p class="help center">Tartibni o\'zgartirish uchun qatorni chap tomondagi ' . icon('grip-vertical') . ' belgidan ushlab suring. Saytdagi katalog shu tartibda chiqadi.</p>'
        : empty_state('layout-template', 'Hali template yo\'q', 'Yangi template qo\'shing yoki fayldan import qiling.');
    $body = page_head('Template\'lar', $actions, count($all) . ' ta template') . $quick . '<div class="card flush">' . $toolbar . $list . '</div>';
    send_admin(admin_page('Template\'lar', $body));
}

/** POST {ids: [..]} from drag and drop: saves the new order */
function admin_templates_reorder(): never
{
    $ids = array_values(array_filter(array_map('intval', (array)(json_body()['ids'] ?? []))));
    $stmt = db()->prepare('UPDATE templates SET sort_order = ? WHERE id = ?');
    foreach ($ids as $i => $id) $stmt->execute([($i + 1) * 10, $id]);
    log_activity('templates_reorder');
    json_response(200, ['ok' => true]);
}

/** POST {images: ["/uploads/..", ..]}: one draft template per uploaded cover */
function admin_templates_quick(): never
{
    $images = array_values(array_filter((array)(json_body()['images'] ?? []), fn($p) => is_string($p) && preg_match(ASSET_PATH, $p) && !str_contains($p, '..')));
    $created = [];
    foreach (array_slice($images, 0, 100) as $path) {
        $name = ucwords(trim(preg_replace('/[-_]+/', ' ', preg_replace('/-[0-9a-f]{8}$/', '', pathinfo($path, PATHINFO_FILENAME)))));
        $created[] = create_template(['name' => $name ?: 'Yangi template', 'images' => [$path], 'published' => false]);
    }
    log_activity('templates_quick', count($created) . ' ta');
    flash(count($created) . ' ta qoralama template yaratildi. Ularni to\'ldirib, "Saytda ko\'rsatilsin" ni belgilang.');
    json_response(200, ['ok' => true, 'ids' => $created]);
}

/** Inserts a template from partial data (import, quick create, duplicate). Returns the new id. */
function create_template(array $v): int
{
    $name = trim((string)($v['name'] ?? '')) ?: 'Yangi template';
    $slug = unique_slug('templates', (string)($v['slug'] ?? '') ?: slugify($name));
    $data = array_intersect_key(array_merge(TEMPLATE_DEFAULTS, $v), TEMPLATE_DEFAULTS + ['coverVideo' => '', 'seo' => []]);
    db()->prepare('INSERT INTO templates (slug, name, sort_order, published, data) VALUES (?, ?, ?, ?, ?)')
        ->execute([$slug, $name, (int)($v['sort_order'] ?? next_order()), !empty($v['published']) ? 1 : 0, json_enc($data)]);
    return (int)db()->lastInsertId();
}

function slugify(string $s): string
{
    $s = strtr(mb_strtolower($s), ['ʻ' => '', 'ʼ' => '', "'" => '', '‘' => '', '’' => '']);
    $s = function_exists('iconv') ? (string)@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) : $s;
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-') ?: 'item';
}

function unique_slug(string $table, string $slug, ?int $exceptId = null): string
{
    $slug = substr(slugify($slug), 0, 100);
    $try = $slug;
    for ($i = 2; slug_taken($table, $try, $exceptId); $i++) $try = $slug . '-' . $i;
    return $try;
}

function admin_template_duplicate(int $id): never
{
    if (!is_post()) redirect('/admin/templates');
    $stmt = db()->prepare('SELECT * FROM templates WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) redirect('/admin/templates');
    $t = template_from_row($row);
    $new = create_template(array_merge($t, ['name' => $t['name'] . ' (nusxa)', 'slug' => $t['slug'] . '-copy', 'published' => false, 'sort_order' => $t['order'] + 1]));
    log_activity('template_duplicate', $t['name']);
    flash('Nusxa yaratildi (qoralama). Nomini va manzilini o\'zgartiring.');
    redirect('/admin/templates/' . $new);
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
    $values = $row ? template_from_row($row) : ['sort_order' => next_order(), 'published' => true];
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
                log_activity('template_save', $values['name']);
            } else {
                db()->prepare('INSERT INTO templates (slug, name, sort_order, published, data) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$values['slug'], $values['name'], $values['sort_order'], (int)$values['published'], json_enc($data)]);
                $id = (int)db()->lastInsertId();
                log_activity('template_create', $values['name']);
            }
            flash('Saqlandi.');
            redirect('/admin/templates/' . $id);
        }
    }
    $extra = $id ? '<form method="post" action="/admin/templates/' . $id . '/duplicate" class="inline">' . csrf_field() . '<button class="b ghost" type="submit">' . icon('copy') . 'Nusxa olish</button></form>' : '';
    edit_screen('templates', $id, $id ? ($row['name'] ?? '') : 'Yangi template', $schema, $values, $errors, $id && $row ? '/templates/' . $row['slug'] : null, $extra);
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
function edit_screen(string $kind, ?int $id, string $title, array $schema, array $values, array $errors, ?string $viewUrl, string $extra = ''): never
{
    $back = back_link('/admin/' . $kind, $kind === 'templates' ? 'Template\'lar' : 'Maqolalar');
    $actions = $extra . ($viewUrl ? '<a class="b ghost" href="' . e($viewUrl) . '" target="_blank" rel="noopener">' . icon('eye') . 'Saytda ko\'rish</a>' : '')
        . '<button class="b primary" type="submit" form="edit">' . icon('check') . 'Saqlash</button>';
    $errBox = $errors ? '<div class="alert err">' . icon('circle-alert') . 'Ba\'zi maydonlarda xato bor. Qizil bilan belgilangan joylarni to\'g\'rilang.</div>' : '';
    $form = '<form id="edit" class="edit" method="post" novalidate>' . csrf_field() . render_sections($schema, $values, $errors)
        . '<div class="bar"><span class="bar-note">Ctrl + S bilan ham saqlash mumkin</span><button class="b primary" type="submit">' . icon('check') . 'Saqlash</button></div></form>';
    $delete = $id ? '<form method="post" action="/admin/' . $kind . '/' . $id . '/delete" class="danger-zone" data-confirm="Rostdan ham o\'chirasizmi? Buni qaytarib bo\'lmaydi.">' . csrf_field()
        . '<div><b>O\'chirish</b><p class="help">Butunlay o\'chiriladi. Vaqtincha yashirish uchun "Saytda ko\'rsatilsin" belgisini oling.</p></div><button class="b danger" type="submit">' . icon('trash-2') . 'O\'chirish</button></form>' : '';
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
    page_data('home', $home);
}

function admin_delete(string $table, int $id): never
{
    $back = $table === 'messages' ? '/admin/leads' : '/admin/' . $table;
    if (!is_post()) redirect($back);
    if ($table === 'templates') {
        $stmt = db()->prepare('SELECT slug FROM templates WHERE id = ?');
        $stmt->execute([$id]);
        $slug = $stmt->fetchColumn();
        if ($slug) update_template_refs((string)$slug, null);
    }
    if ($table === 'messages') db()->prepare('DELETE FROM lead_events WHERE lead_id = ?')->execute([$id]);
    db()->prepare("DELETE FROM $table WHERE id = ?")->execute([$id]);
    log_activity($table . '_delete', '#' . $id);
    flash('O\'chirildi.');
    redirect($back);
}

/* ---------------- Articles ---------------- */

function admin_articles_list(): never
{
    $rows = '';
    $all = articles(true);
    foreach ($all as $a) {
        $rows .= '<div class="trow" data-search="' . e(mb_strtolower($a['title'] . ' ' . $a['category'] . ' ' . $a['excerpt'])) . '">'
            . '<a class="thumb" href="/admin/articles/' . $a['id'] . '">' . ($a['cover'] ? '<img src="' . e($a['cover']) . '" alt="" loading="lazy"/>' : icon('image')) . '</a>'
            . '<a class="tmain" href="/admin/articles/' . $a['id'] . '"><b>' . e($a['title']) . '</b><small>' . e(mb_strimwidth($a['excerpt'], 0, 110, '…')) . '</small></a>'
            . '<span class="tcat">' . e($a['category']) . ' · ' . e(fmt_date($a['date'])) . '</span>'
            . '<span>' . ($a['published'] ? '<span class="pill ok">Saytda</span>' : '<span class="pill">Qoralama</span>') . '</span>'
            . '<span class="act"><a class="ib" href="/articles/' . e($a['slug']) . '" target="_blank" rel="noopener" title="Saytda ko\'rish">' . icon('eye') . '</a>'
            . '<form method="post" action="/admin/articles/' . $a['id'] . '/duplicate">' . csrf_field() . '<button class="ib" type="submit" title="Nusxa olish">' . icon('copy') . '</button></form>'
            . '<a class="ib" href="/admin/articles/' . $a['id'] . '" title="Tahrirlash">' . icon('pencil') . '</a></span></div>';
    }
    $toolbar = '<div class="toolbar"><label class="search">' . icon('search') . '<input type="search" placeholder="Qidirish" data-filter=".trow"/></label></div>';
    $body = page_head('Maqolalar', btn_link('/admin/articles/new', 'plus', 'Yangi maqola', 'primary'), count($all) . ' ta maqola, eng yangisi tepada')
        . '<div class="card flush">' . $toolbar . ($all ? '<div class="tlist">' . $rows . '</div>' : empty_state('file-text', 'Hali maqola yo\'q')) . '</div>';
    send_admin(admin_page('Maqolalar', $body));
}

function admin_article_duplicate(int $id): never
{
    if (!is_post()) redirect('/admin/articles');
    $stmt = db()->prepare('SELECT * FROM articles WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) redirect('/admin/articles');
    db()->prepare('INSERT INTO articles (slug, title, category, date, published, data) VALUES (?, ?, ?, ?, 0, ?)')
        ->execute([unique_slug('articles', $row['slug'] . '-copy'), $row['title'] . ' (nusxa)', $row['category'], date('Y-m-d'), $row['data']]);
    $new = (int)db()->lastInsertId();
    log_activity('article_duplicate', $row['title']);
    flash('Nusxa yaratildi (qoralama).');
    redirect('/admin/articles/' . $new);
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
    $values = $row ? article_from_row($row) : ['date' => date('Y-m-d'), 'published' => true];
    if ($row) $values['seo'] = (json_decode($row['data'], true) ?: [])['seo'] ?? [];
    $errors = [];
    if (is_post()) {
        $values = normalize($schema, (array)($_POST['f'] ?? []), $errors);
        if (!isset($errors['slug']) && slug_taken('articles', $values['slug'], $id)) $errors['slug'] = 'Bu manzil band. Boshqasini tanlang.';
        if (!$errors) {
            $data = ['excerpt' => $values['excerpt'], 'cover' => $values['cover'], 'body' => $values['body'], 'seo' => $values['seo']];
            if ($id) {
                db()->prepare('UPDATE articles SET slug = ?, title = ?, category = ?, date = ?, published = ?, data = ? WHERE id = ?')
                    ->execute([$values['slug'], $values['title'], $values['category'], $values['date'], (int)$values['published'], json_enc($data), $id]);
                log_activity('article_save', $values['title']);
            } else {
                db()->prepare('INSERT INTO articles (slug, title, category, date, published, data) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$values['slug'], $values['title'], $values['category'], $values['date'], (int)$values['published'], json_enc($data)]);
                $id = (int)db()->lastInsertId();
                log_activity('article_create', $values['title']);
            }
            flash('Saqlandi.');
            redirect('/admin/articles/' . $id);
        }
    }
    $extra = $id ? '<form method="post" action="/admin/articles/' . $id . '/duplicate" class="inline">' . csrf_field() . '<button class="b ghost" type="submit">' . icon('copy') . 'Nusxa olish</button></form>' : '';
    edit_screen('articles', $id, $id ? ($row['title'] ?? '') : 'Yangi maqola', $schema, $values, $errors, $id && $row ? '/articles/' . $row['slug'] : null, $extra);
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
            page_data($name, $values);
            log_activity('page_save', $title);
            flash('Saqlandi.');
            redirect('/admin/' . ($name === 'settings' ? 'settings' : 'pages/' . $name));
        }
    }
    $actions = '<a class="b ghost" href="' . e($viewUrl) . '" target="_blank" rel="noopener">' . icon('eye') . 'Saytda ko\'rish</a><button class="b primary" type="submit" form="edit">' . icon('check') . 'Saqlash</button>';
    $errBox = $errors ? '<div class="alert err">' . icon('circle-alert') . 'Ba\'zi maydonlarda xato bor. Qizil bilan belgilangan joylarni to\'g\'rilang.</div>' : '';
    $form = '<form id="edit" class="edit" method="post" novalidate>' . csrf_field() . render_sections($schema, $values, $errors)
        . '<div class="bar"><span class="bar-note">Ctrl + S bilan ham saqlash mumkin</span><button class="b primary" type="submit">' . icon('check') . 'Saqlash</button></div></form>';
    send_admin(admin_page($title, page_head($title, $actions) . $errBox . $form), $errors ? 422 : 200);
}
