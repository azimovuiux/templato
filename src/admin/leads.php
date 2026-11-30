<?php
/**
 * Leads (CRM): every contact form message is a lead with a status, an owner, a value and a timeline.
 * Views: list with filters and bulk actions, kanban board with drag and drop, detail page, CSV export.
 */
declare(strict_types=1);

const LEAD_STATUSES = [
    'new' => 'Yangi',
    'contacted' => 'Bog\'lanildi',
    'proposal' => 'Taklif yuborildi',
    'won' => 'Kelishildi',
    'lost' => 'Rad etildi',
    'spam' => 'Spam',
];

/** Statuses shown as columns on the board (spam stays in the list only) */
const LEAD_BOARD = ['new', 'contacted', 'proposal', 'won', 'lost'];

function lead_status_pill(string $status): string
{
    return '<span class="pill st-' . e($status) . '">' . e(LEAD_STATUSES[$status] ?? $status) . '</span>';
}

function staff_options(?int $selected, string $empty = '— hech kim —'): string
{
    $opts = '<option value="">' . e($empty) . '</option>';
    foreach (db()->query('SELECT id, username, name FROM users WHERE active = 1 ORDER BY name, username')->fetchAll() as $u) {
        $opts .= '<option value="' . (int)$u['id'] . '"' . ((int)$u['id'] === $selected ? ' selected' : '') . '>' . e($u['name'] ?: $u['username']) . '</option>';
    }
    return $opts;
}

function lead_event(int $leadId, string $type, string $body): void
{
    $u = admin_user();
    db()->prepare('INSERT INTO lead_events (lead_id, user_id, type, body) VALUES (?, ?, ?, ?)')->execute([$leadId, $u['id'] ?? null, $type, mb_substr($body, 0, 5000)]);
    db()->prepare('UPDATE messages SET updated_at = NOW() WHERE id = ?')->execute([$leadId]);
}

/** Filters from the query string -> [sql where, params, active filters] */
function lead_filters(): array
{
    $where = ['1=1'];
    $params = [];
    $f = [
        'status' => isset(LEAD_STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : '',
        'owner' => preg_match('/^(\d+|me|none)$/', (string)($_GET['owner'] ?? '')) ? $_GET['owner'] : '',
        'q' => str_in($_GET['q'] ?? '', 100),
        'from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['from'] ?? '')) ? $_GET['from'] : '',
        'to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['to'] ?? '')) ? $_GET['to'] : '',
    ];
    if ($f['status'] !== '') { $where[] = 'm.status = ?'; $params[] = $f['status']; }
    else { $where[] = "m.status <> 'spam'"; }
    if ($f['owner'] === 'me') { $where[] = 'm.assigned_to = ?'; $params[] = admin_user()['id']; }
    elseif ($f['owner'] === 'none') { $where[] = 'm.assigned_to IS NULL'; }
    elseif ($f['owner'] !== '') { $where[] = 'm.assigned_to = ?'; $params[] = (int)$f['owner']; }
    if ($f['q'] !== '') {
        $where[] = '(m.name LIKE ? OR m.email LIKE ? OR m.message LIKE ? OR m.topic LIKE ? OR m.phone LIKE ?)';
        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $f['q']) . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }
    if ($f['from'] !== '') { $where[] = 'm.created_at >= ?'; $params[] = $f['from'] . ' 00:00:00'; }
    if ($f['to'] !== '') { $where[] = 'm.created_at <= ?'; $params[] = $f['to'] . ' 23:59:59'; }
    return [implode(' AND ', $where), $params, $f];
}

function leads_query(string $where, array $params, string $order = 'm.id DESC', int $limit = 500): array
{
    $stmt = db()->prepare("SELECT m.*, u.name AS owner_name, u.username AS owner_username FROM messages m LEFT JOIN users u ON u.id = m.assigned_to WHERE $where ORDER BY $order LIMIT $limit");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function leads_head(string $view): string
{
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    $counts = [];
    foreach (db()->query('SELECT status, COUNT(*) n FROM messages GROUP BY status')->fetchAll() as $r) $counts[$r['status']] = (int)$r['n'];
    $total = array_sum(array_diff_key($counts, ['spam' => 0]));
    $actions = seg(['list' => ['Ro\'yxat', '/admin/leads' . ($qs ? '?' . $qs : '')], 'board' => ['Doska', '/admin/leads/board']], $view)
        . '<a class="b ghost" href="/admin/leads/export.csv' . ($qs ? '?' . e($qs) : '') . '">' . icon('download') . 'CSV eksport</a>';
    $sub = $total . ' ta lead · ' . ($counts['new'] ?? 0) . ' ta yangi · ' . ($counts['won'] ?? 0) . ' ta kelishilgan';
    return page_head('Lead\'lar', $actions, $sub);
}

function admin_leads_list(): never
{
    [$where, $params, $f] = lead_filters();
    $rows = '';
    foreach (leads_query($where, $params) as $m) {
        $rows .= '<tr class="' . ($m['status'] === 'new' ? 'unread' : '') . '"><td class="cbc"><input type="checkbox" name="ids[]" value="' . (int)$m['id'] . '" form="lbulk"/></td>'
            . '<td><a href="/admin/leads/' . (int)$m['id'] . '"><b>' . e($m['name']) . '</b></a><div class="muted">' . e($m['email']) . ($m['phone'] ? ' · ' . e($m['phone']) : '') . '</div></td>'
            . '<td>' . e($m['topic']) . '<div class="muted clip1">' . e(mb_strimwidth($m['message'], 0, 90, '…')) . '</div></td>'
            . '<td>' . lead_status_pill($m['status']) . '</td>'
            . '<td class="muted">' . e($m['owner_name'] ?: ($m['owner_username'] ?? '—')) . '</td>'
            . '<td class="muted nowrap">' . e(ago($m['created_at'])) . '</td></tr>';
    }
    $statusOpts = '<option value="">Barcha holatlar</option>';
    foreach (LEAD_STATUSES as $k => $label) $statusOpts .= '<option value="' . e($k) . '"' . ($f['status'] === $k ? ' selected' : '') . '>' . e($label) . '</option>';
    $ownerOpts = '<option value="">Hamma mas\'ullar</option><option value="me"' . ($f['owner'] === 'me' ? ' selected' : '') . '>Menga biriktirilgan</option><option value="none"' . ($f['owner'] === 'none' ? ' selected' : '') . '>Biriktirilmagan</option>';
    foreach (db()->query('SELECT id, username, name FROM users WHERE active = 1 ORDER BY name')->fetchAll() as $u) {
        $ownerOpts .= '<option value="' . (int)$u['id'] . '"' . ($f['owner'] === (string)$u['id'] ? ' selected' : '') . '>' . e($u['name'] ?: $u['username']) . '</option>';
    }
    $filters = '<form class="toolbar filters" method="get" data-autosubmit><label class="search">' . icon('search') . '<input type="search" name="q" value="' . e($f['q']) . '" placeholder="Ism, email, matn"/></label>'
        . '<select name="status">' . $statusOpts . '</select><select name="owner">' . $ownerOpts . '</select>'
        . '<label class="date-f">dan <input type="date" name="from" value="' . e($f['from']) . '"/></label><label class="date-f">gacha <input type="date" name="to" value="' . e($f['to']) . '"/></label>'
        . (array_filter($f) ? '<a class="b ghost sm" href="/admin/leads">' . icon('x') . 'Tozalash</a>' : '') . '</form>';
    $bulkStatus = '';
    foreach (LEAD_STATUSES as $k => $label) $bulkStatus .= '<option value="status:' . e($k) . '">Holat: ' . e($label) . '</option>';
    $bulk = '<form id="lbulk" method="post" action="/admin/leads/bulk" class="bulk" data-bulk>' . csrf_field()
        . '<input type="hidden" name="back" value="' . e($_SERVER['REQUEST_URI'] ?? '/admin/leads') . '"/><span class="bulk-n">0 ta tanlandi</span>'
        . '<select name="action">' . $bulkStatus . '<option value="assign:me">Menga biriktirish</option><option value="delete">O\'chirish</option></select><button class="b ghost sm" type="submit">Bajarish</button></form>';
    $table = $rows
        ? '<table class="tbl list"><thead><tr><th class="cbc"><input type="checkbox" data-check-all aria-label="Hammasini tanlash"/></th><th>Kim</th><th>Mavzu va xabar</th><th>Holat</th><th>Mas\'ul</th><th>Qachon</th></tr></thead><tbody>' . $rows . '</tbody></table>'
        : empty_state('inbox', 'Lead topilmadi', array_filter($f) ? 'Filtrlarni o\'zgartirib ko\'ring.' : 'Saytdagi kontakt formasidan xabar kelganda shu yerda chiqadi.');
    $body = leads_head('list') . '<div class="card flush">' . $filters . $bulk . $table . '</div>';
    send_admin(admin_page('Lead\'lar', $body));
}

function admin_leads_board(): never
{
    $cols = '';
    foreach (LEAD_BOARD as $status) {
        $items = leads_query('m.status = ?', [$status], 'm.sort_pos, m.id DESC', 200);
        $cards = '';
        foreach ($items as $m) {
            $cards .= '<a class="kcard" href="/admin/leads/' . (int)$m['id'] . '" data-id="' . (int)$m['id'] . '" draggable="false"><b>' . e($m['name']) . '</b><span>' . e($m['topic'] ?: 'Mavzusiz') . '</span>'
                . '<small>' . ($m['value'] ? '$' . num((int)$m['value']) . ' · ' : '') . e(ago($m['created_at'])) . ($m['owner_name'] || $m['owner_username'] ? ' · ' . e($m['owner_name'] ?: $m['owner_username']) : '') . '</small></a>';
        }
        $sum = array_sum(array_map(fn($m) => (int)$m['value'], $items));
        $cols .= '<section class="kcol" data-status="' . e($status) . '"><header>' . lead_status_pill($status) . '<span class="kcount">' . count($items) . '</span>' . ($sum ? '<small>$' . num($sum) . '</small>' : '') . '</header>'
            . '<div class="kitems" data-sortable data-group="leads" data-save="/admin/leads/move">' . $cards . '</div></section>';
    }
    $body = leads_head('board') . '<p class="help">Kartani boshqa ustunga sudrab, lead holatini o\'zgartiring. Spam lead\'lar faqat ro\'yxatda ko\'rinadi.</p><div class="board">' . $cols . '</div>';
    send_admin(admin_page('Lead\'lar doskasi', $body));
}

/** POST {id, status, ids:[order in the target column]} from the board */
function admin_leads_move(): never
{
    $in = json_body();
    $id = (int)($in['id'] ?? 0);
    $status = (string)($in['status'] ?? '');
    if (!$id || !in_array($status, LEAD_BOARD, true)) json_response(400, ['error' => 'Noto\'g\'ri so\'rov']);
    $stmt = db()->prepare('SELECT status, name FROM messages WHERE id = ?');
    $stmt->execute([$id]);
    $lead = $stmt->fetch();
    if (!$lead) json_response(404, ['error' => 'Lead topilmadi']);
    if ($lead['status'] !== $status) {
        db()->prepare('UPDATE messages SET status = ?, is_read = 1 WHERE id = ?')->execute([$status, $id]);
        lead_event($id, 'status', LEAD_STATUSES[$lead['status']] . ' → ' . LEAD_STATUSES[$status]);
        log_activity('lead_status', $lead['name'] . ': ' . LEAD_STATUSES[$status]);
    }
    $pos = db()->prepare('UPDATE messages SET sort_pos = ? WHERE id = ? AND status = ?');
    foreach (array_values(array_map('intval', (array)($in['ids'] ?? []))) as $i => $lid) $pos->execute([$i, $lid, $status]);
    json_response(200, ['ok' => true]);
}

function admin_leads_bulk(): never
{
    $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
    $action = (string)($_POST['action'] ?? '');
    $back = (string)($_POST['back'] ?? '/admin/leads');
    $back = str_starts_with($back, '/admin/leads') ? $back : '/admin/leads';
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        if (str_starts_with($action, 'status:') && isset(LEAD_STATUSES[substr($action, 7)])) {
            $st = substr($action, 7);
            db()->prepare("UPDATE messages SET status = ?, is_read = 1 WHERE id IN ($in)")->execute(array_merge([$st], $ids));
            foreach ($ids as $id) lead_event($id, 'status', 'Holat: ' . LEAD_STATUSES[$st]);
        } elseif ($action === 'assign:me') {
            db()->prepare("UPDATE messages SET assigned_to = ? WHERE id IN ($in)")->execute(array_merge([admin_user()['id']], $ids));
            foreach ($ids as $id) lead_event($id, 'assign', 'Biriktirildi: ' . (admin_user()['name'] ?: admin_user()['username']));
        } elseif ($action === 'delete') {
            db()->prepare("DELETE FROM lead_events WHERE lead_id IN ($in)")->execute($ids);
            db()->prepare("DELETE FROM messages WHERE id IN ($in)")->execute($ids);
        }
        log_activity('leads_bulk', count($ids) . ' ta: ' . $action);
        flash(count($ids) . ' ta lead yangilandi.');
    }
    redirect($back);
}

function admin_leads_export(): never
{
    [$where, $params] = lead_filters();
    $rows = leads_query($where, $params, 'm.id DESC', 100000);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="templato-leads-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Cyrillic and Uzbek letters correctly
    fputcsv($out, ['ID', 'Sana', 'Ism', 'Email', 'Telefon', 'Mavzu', 'Xabar', 'Holat', 'Mas\'ul', 'Summa ($)', 'Sahifa', 'Qayerdan', 'UTM']);
    foreach ($rows as $m) {
        $cells = [$m['id'], $m['created_at'], $m['name'], $m['email'], $m['phone'], $m['topic'], $m['message'], LEAD_STATUSES[$m['status']] ?? $m['status'],
            $m['owner_name'] ?: ($m['owner_username'] ?? ''), $m['value'], $m['source_page'], $m['referrer'], $m['utm']];
        // Neutralise spreadsheet formulas in user-typed cells
        $cells = array_map(fn($c) => is_string($c) && preg_match('/^[=+\-@\t\r]/', $c) ? "'" . $c : $c, $cells);
        fputcsv($out, $cells);
    }
    fclose($out);
    log_activity('leads_export', count($rows) . ' ta');
    exit;
}

function admin_lead(int $id): never
{
    $stmt = db()->prepare('SELECT * FROM messages WHERE id = ?');
    $stmt->execute([$id]);
    $m = $stmt->fetch();
    if (!$m) redirect('/admin/leads');

    if (is_post()) {
        $act = (string)($_POST['act'] ?? '');
        if ($act === 'note') {
            $note = str_in($_POST['note'] ?? '', 5000);
            if ($note !== '') { lead_event($id, 'note', $note); log_activity('lead_note', $m['name']); flash('Izoh qo\'shildi.'); }
        } elseif ($act === 'update') {
            $status = isset(LEAD_STATUSES[$_POST['status'] ?? '']) ? $_POST['status'] : $m['status'];
            $owner = ctype_digit((string)($_POST['assigned_to'] ?? '')) ? (int)$_POST['assigned_to'] : null;
            $value = preg_match('/^\d{1,9}$/', (string)($_POST['value'] ?? '')) ? (int)$_POST['value'] : null;
            $phone = str_in($_POST['phone'] ?? '', 60);
            if ($status !== $m['status']) { lead_event($id, 'status', LEAD_STATUSES[$m['status']] . ' → ' . LEAD_STATUSES[$status]); log_activity('lead_status', $m['name'] . ': ' . LEAD_STATUSES[$status]); }
            if ($owner !== ($m['assigned_to'] !== null ? (int)$m['assigned_to'] : null)) {
                $name = '—';
                if ($owner) { $q = db()->prepare('SELECT COALESCE(NULLIF(name, \'\'), username) FROM users WHERE id = ?'); $q->execute([$owner]); $name = (string)$q->fetchColumn(); }
                lead_event($id, 'assign', 'Mas\'ul: ' . $name);
                log_activity('lead_assign', $m['name'] . ' → ' . $name);
            }
            if ($value !== ($m['value'] !== null ? (int)$m['value'] : null)) lead_event($id, 'value', 'Summa: ' . ($value !== null ? '$' . num($value) : '—'));
            db()->prepare('UPDATE messages SET status = ?, assigned_to = ?, value = ?, phone = ?, is_read = 1, updated_at = NOW() WHERE id = ?')->execute([$status, $owner, $value, $phone, $id]);
            flash('Saqlandi.');
        }
        redirect('/admin/leads/' . $id);
    }
    if (!$m['is_read']) db()->prepare('UPDATE messages SET is_read = 1 WHERE id = ?')->execute([$id]);

    $events = db()->prepare('SELECT e.*, u.name AS uname, u.username FROM lead_events e LEFT JOIN users u ON u.id = e.user_id WHERE e.lead_id = ? ORDER BY e.id DESC');
    $events->execute([$id]);
    $timeline = '';
    $evIcons = ['created' => 'inbox', 'status' => 'arrow-right', 'assign' => 'user', 'note' => 'message-circle', 'value' => 'trending-up'];
    foreach ($events->fetchAll() as $ev) {
        $who = $ev['uname'] ?: ($ev['username'] ?? 'Sayt');
        $timeline .= '<li class="ev ev-' . e($ev['type']) . '"><span class="ev-i">' . icon($evIcons[$ev['type']] ?? 'clock') . '</span><div><p>' . ($ev['type'] === 'note' ? nl2br(e($ev['body'])) : e($ev['body'])) . '</p><small>' . e($who) . ' · ' . e(fmt_dt($ev['created_at'])) . '</small></div></li>';
    }
    $statusOpts = '';
    foreach (LEAD_STATUSES as $k => $label) $statusOpts .= '<option value="' . e($k) . '"' . ($m['status'] === $k ? ' selected' : '') . '>' . e($label) . '</option>';
    $reply = 'mailto:' . $m['email'] . '?subject=' . rawurlencode('Re: Templato — ' . $m['topic']);
    $source = '';
    foreach (['Sahifa' => $m['source_page'], 'Qayerdan kelgan' => $m['referrer'], 'UTM' => $m['utm'], 'IP' => $m['ip']] as $k => $v) {
        if ($v !== '' && $v !== null) $source .= '<div><dt>' . e($k) . '</dt><dd>' . e($v) . '</dd></div>';
    }
    $side = '<form method="post" class="card stack">' . csrf_field() . '<input type="hidden" name="act" value="update"/>'
        . '<div class="field"><label class="lbl" for="st">Holat</label><select id="st" name="status">' . $statusOpts . '</select></div>'
        . '<div class="field"><label class="lbl" for="ow">Mas\'ul</label><select id="ow" name="assigned_to">' . staff_options($m['assigned_to'] !== null ? (int)$m['assigned_to'] : null) . '</select></div>'
        . '<div class="field"><label class="lbl" for="vl">Summa ($)</label><input id="vl" type="number" min="0" name="value" value="' . e((string)$m['value']) . '" placeholder="masalan 300"/></div>'
        . '<div class="field"><label class="lbl" for="ph">Telefon</label><input id="ph" name="phone" value="' . e($m['phone']) . '" placeholder="+998 ..."/></div>'
        . '<button class="b primary" type="submit">' . icon('check') . 'Saqlash</button></form>'
        . ($source ? '<section class="card"><h2>Manba</h2><dl class="dl">' . $source . '</dl></section>' : '');
    $main = '<section class="card"><div class="lead-h"><div><p class="muted">' . e($m['topic'] ?: 'Mavzusiz') . ' · ' . e(fmt_dt($m['created_at'])) . '</p></div>' . lead_status_pill($m['status']) . '</div><div class="msg">' . nl2br(e($m['message'])) . '</div></section>'
        . '<section class="card"><h2>Izoh qo\'shish</h2><form method="post" class="stack">' . csrf_field() . '<input type="hidden" name="act" value="note"/><textarea name="note" rows="3" placeholder="Qo\'ng\'iroq natijasi, kelishuv, keyingi qadam..." required></textarea><div class="row-end"><button class="b ghost" type="submit">' . icon('plus') . 'Izoh qo\'shish</button></div></form>'
        . '<h2 class="mt">Tarix</h2><ul class="timeline">' . $timeline . '</ul></section>';
    $actions = '<a class="b primary" href="' . e($reply) . '">' . icon('mail') . 'Email yozish</a>' . ($m['phone'] ? '<a class="b ghost" href="tel:' . e(preg_replace('/[^0-9+]/', '', $m['phone'])) . '">' . icon('phone') . 'Qo\'ng\'iroq</a>' : '');
    $body = back_link('/admin/leads', 'Lead\'lar') . page_head($m['name'], $actions, '<a href="mailto:' . e($m['email']) . '">' . e($m['email']) . '</a>')
        . '<div class="split"><div>' . $main . '</div><aside>' . $side . '</aside></div>'
        . '<form method="post" action="/admin/leads/' . $id . '/delete" class="danger-zone" data-confirm="Lead\'ni butunlay o\'chirasizmi?">' . csrf_field() . '<div><b>O\'chirish</b><p class="help">Spam bo\'lsa, holatini "Spam" qilish kifoya.</p></div><button class="b danger" type="submit">' . icon('trash-2') . 'O\'chirish</button></form>';
    send_admin(admin_page($m['name'], $body));
}
