<?php
/**
 * Statistics (built-in), Google reports (GA4 + Search Console) and the integrations settings.
 * Charts are plain SVG/HTML: one y-axis, thin 2px lines, legend + direct labels, a hover crosshair
 * (admin.js) and a table view for every chart.
 */
declare(strict_types=1);

const SERIES = ['#257de0', '#f47230']; // validated categorical slots 1-2 (dataviz reference palette)

function range_from_query(array $allowed = [7, 30, 90], int $default = 30): array
{
    $days = (int)($_GET['days'] ?? $default);
    if (!in_array($days, $allowed, true)) $days = $default;
    return [$days, date('Y-m-d', strtotime('-' . ($days - 1) . ' days')), date('Y-m-d')];
}

function range_seg(int $days, string $base, array $allowed = [7, 30, 90]): string
{
    $items = [];
    foreach ($allowed as $d) $items[(string)$d] = [$d . ' kun', $base . '?days=' . $d];
    return seg($items, (string)$days);
}

/** Axis maximum with 4 equal whole-number steps (0, 3, 6, 9, 12 ...) */
function nice_max(float $v): float
{
    if ($v <= 4) return 4;
    $raw = $v / 4;
    $pow = 10 ** floor(log10($raw));
    foreach ([1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10] as $m) if ($m * $pow >= $raw) return max(4, ceil($m * $pow) * 4);
    return 40 * $pow;
}

/**
 * Line chart. $labels: x labels (Y-m-d), $series: [[name, values[]], ...] (max 2, same unit).
 */
function line_chart(array $labels, array $series, string $unit = ''): string
{
    // Right margin fits the longest direct label at the line ends
    $longest = max(array_map(fn($s) => mb_strlen($s[0]), $series));
    $W = 820; $H = 260; $L = 44; $R = 34 + (int)ceil($longest * 6.6); $T = 16; $B = 30;
    $n = max(1, count($labels));
    $max = nice_max((float)max(1, ...array_merge(...array_map(fn($s) => $s[1] ?: [0], $series))));
    $x = fn($i) => $L + ($n === 1 ? ($W - $L - $R) / 2 : $i * ($W - $L - $R) / ($n - 1));
    $y = fn($v) => $T + ($H - $T - $B) * (1 - $v / $max);
    $svg = '<svg viewBox="0 0 ' . $W . ' ' . $H . '" class="chart-svg" role="img" aria-label="' . e(implode(', ', array_map(fn($s) => $s[0], $series)) . ' grafigi') . '">';
    for ($g = 0; $g <= 4; $g++) {
        $v = $max * $g / 4;
        $gy = round($y($v), 1);
        $svg .= '<line x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $gy . '" y2="' . $gy . '" class="grid"/>'
            . '<text x="' . ($L - 8) . '" y="' . ($gy + 4) . '" class="ax" text-anchor="end">' . e(num($v)) . '</text>';
    }
    $ticks = $n <= 8 ? range(0, $n - 1) : [0, (int)floor(($n - 1) / 3), (int)floor(2 * ($n - 1) / 3), $n - 1];
    foreach (array_unique($ticks) as $i) {
        $svg .= '<text x="' . round($x($i), 1) . '" y="' . ($H - 8) . '" class="ax" text-anchor="middle">' . e(date('d.m', strtotime((string)$labels[$i]))) . '</text>';
    }
    $ends = [];
    foreach (array_values($series) as $si => [$name, $values]) {
        $pts = [];
        foreach (array_values($values) as $i => $v) $pts[] = round($x($i), 1) . ',' . round($y((float)$v), 1);
        $svg .= '<polyline points="' . implode(' ', $pts) . '" fill="none" stroke="' . SERIES[$si] . '" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>';
        $last = (float)(array_values($values)[$n - 1] ?? 0);
        $ends[] = [$si, $name, $y($last), $last];
    }
    // Direct labels at the line ends, nudged apart when they would overlap
    usort($ends, fn($a, $b) => $a[2] <=> $b[2]);
    for ($k = 1; $k < count($ends); $k++) if ($ends[$k][2] - $ends[$k - 1][2] < 16) $ends[$k][2] = $ends[$k - 1][2] + 16;
    foreach ($ends as [$si, $name, $ly, $val]) {
        $svg .= '<line x1="' . ($W - $R + 6) . '" x2="' . ($W - $R + 18) . '" y1="' . round($ly, 1) . '" y2="' . round($ly, 1) . '" stroke="' . SERIES[$si] . '" stroke-width="2" stroke-linecap="round"/>'
            . '<text x="' . ($W - $R + 22) . '" y="' . round($ly + 4, 1) . '" class="dl">' . e($name) . '</text>';
    }
    $svg .= '</svg>';
    $legend = '<div class="legend">' . implode('', array_map(fn($s, $i) => '<span><i style="background:' . SERIES[$i] . '"></i>' . e($s[0]) . '</span>', $series, array_keys($series))) . '</div>';
    $data = ['labels' => array_values($labels), 'series' => array_map(fn($s, $i) => ['name' => $s[0], 'color' => SERIES[$i], 'values' => array_values($s[1])], $series, array_keys($series)),
        'box' => [$L, $T, $W - $R, $H - $B, $W, $H], 'max' => $max, 'unit' => $unit];
    $rows = '';
    foreach (array_values($labels) as $i => $l) {
        $rows .= '<tr><td>' . e(fmt_date((string)$l)) . '</td>' . implode('', array_map(fn($s) => '<td class="r">' . e(num((float)(array_values($s[1])[$i] ?? 0))) . '</td>', $series)) . '</tr>';
    }
    $table = '<details class="tview"><summary>Jadval ko\'rinishi</summary><table class="tbl"><thead><tr><th>Sana</th>' . implode('', array_map(fn($s) => '<th class="r">' . e($s[0]) . '</th>', $series)) . '</tr></thead><tbody>' . $rows . '</tbody></table></details>';
    return '<div class="chart">' . $legend . '<div class="chart-box" data-chart="' . e(json_enc($data)) . '">' . $svg . '<div class="chart-tip" hidden></div></div>' . $table . '</div>';
}

/** Ranked horizontal bars: [label => value]. Values are always printed, so no hover is needed to read them. */
function bar_list(array $items, ?callable $label = null, string $unit = ''): string
{
    if (!$items) return '<p class="muted pad-s">Ma\'lumot yo\'q.</p>';
    $max = max($items) ?: 1;
    $html = '<ol class="bars">';
    foreach ($items as $k => $v) {
        $name = $label ? $label((string)$k) : (string)$k;
        $html .= '<li title="' . e($name . ': ' . num($v) . $unit) . '"><span class="bl">' . e($name) . '</span><span class="bv">' . e(num($v) . $unit) . '</span><span class="bb"><i style="width:' . max(1, round($v / $max * 100, 1)) . '%"></i></span></li>';
    }
    return $html . '</ol>';
}

function kpi(string $label, string $value, string $note = ''): string
{
    return '<div class="kpi"><span>' . e($label) . '</span><b>' . e($value) . '</b>' . ($note !== '' ? '<small>' . e($note) . '</small>' : '') . '</div>';
}

/* ---------------- Built-in statistics ---------------- */

function admin_stats(): never
{
    [$days, $from, $to] = range_from_query();
    $t = stats_totals($from, $to);
    $prevFrom = date('Y-m-d', strtotime($from . ' -' . $days . ' days'));
    $prevTo = date('Y-m-d', strtotime($from . ' -1 day'));
    $p = stats_totals($prevFrom, $prevTo);
    $delta = fn($a, $b) => $b ? (($a >= $b ? '+' : '') . round(($a - $b) / $b * 100) . '% oldingi ' . $days . ' kunga nisbatan') : '';
    $daily = stats_daily($from, $to);
    $devices = stats_top('device', $from, $to, 3);
    $devNames = ['desktop' => 'Kompyuter', 'mobile' => 'Telefon', 'tablet' => 'Planshet'];
    $countries = stats_top('country', $from, $to, 8);
    $leadSrc = db()->prepare("SELECT IF(utm <> '', CONCAT('utm: ', SUBSTRING_INDEX(utm, ' ', 1)), IF(referrer <> '', referrer, 'To\\'g\\'ridan-to\\'g\\'ri')) src, COUNT(*) n FROM messages WHERE status <> 'spam' AND created_at BETWEEN ? AND ? GROUP BY src ORDER BY n DESC LIMIT 8");
    $leadSrc->execute([$from . ' 00:00:00', $to . ' 23:59:59']);
    $leadSources = [];
    foreach ($leadSrc->fetchAll() as $r) $leadSources[$r['src']] = (int)$r['n'];

    $body = page_head('Statistika', range_seg($days, '/admin/stats'), 'Saytning o\'z statistikasi: cookie\'siz, botlar va admin\'lar hisobga olinmaydi.')
        . '<div class="kpis">' . kpi('Tashrif buyuruvchilar', num($t['visitors']), $delta($t['visitors'], $p['visitors']))
        . kpi('Sahifa ko\'rishlar', num($t['views']), $delta($t['views'], $p['views']))
        . kpi('Bir tashrifda sahifa', (string)$t['per_visit'])
        . kpi('Lead\'lar', num($t['leads']), 'Konversiya: ' . $t['conversion'] . '%') . '</div>'
        . '<section class="card"><h2>Kunlik tashriflar</h2>' . line_chart(array_keys($daily), [['Ko\'rishlar', array_column($daily, 0)], ['Tashrif buyuruvchilar', array_column($daily, 1)]]) . '</section>'
        . '<div class="cols">'
        . '<section class="card"><h2>Eng ko\'p ko\'rilgan sahifalar</h2>' . bar_list(stats_top('path', $from, $to, 12), fn($k) => page_label($k)) . '</section>'
        . '<section class="card"><h2>Qayerdan kelishdi</h2>' . bar_list(stats_top('referrer_host', $from, $to, 12)) . '<p class="help">To\'g\'ridan-to\'g\'ri kirishlar (manzilni yozib yoki saqlangan havoladan) bu ro\'yxatga kirmaydi.</p></section>'
        . '<section class="card"><h2>Kampaniyalar (UTM source)</h2>' . bar_list(stats_top('utm_source', $from, $to, 10)) . '<p class="help">Reklama havolalariga <code>?utm_source=instagram</code> qo\'shsangiz, shu yerda alohida ko\'rinadi.</p></section>'
        . '<section class="card"><h2>Qurilmalar</h2>' . bar_list($devices, fn($k) => $devNames[$k] ?? $k) . '</section>'
        . '<section class="card"><h2>Lead\'lar manbasi</h2>' . bar_list($leadSources) . '</section>'
        . ($countries ? '<section class="card"><h2>Davlatlar</h2>' . bar_list($countries) . '</section>' : '')
        . '</div>';
    send_admin(admin_page('Statistika', $body));
}

/* ---------------- Google (GA4 + Search Console) ---------------- */

function admin_google(): never
{
    $i = integrations();
    if (is_post()) {
        $act = (string)($_POST['act'] ?? '');
        if ($act === 'refresh') { cache_forget('ga4_'); cache_forget('gsc_'); flash('Ma\'lumotlar yangilandi.'); }
        if ($act === 'sitemap' && can('settings')) {
            $err = gsc_submit_sitemap();
            if ($err) flash($err, 'err'); else { log_activity('sitemap_submit'); flash('Sitemap Google\'ga yuborildi.'); }
        }
        redirect('/admin/stats/google' . (isset($_GET['days']) ? '?days=' . (int)$_GET['days'] : ''));
    }
    [$days, $from, $to] = range_from_query([7, 28, 90], 28);
    $actions = range_seg($days, '/admin/stats/google', [7, 28, 90])
        . '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="act" value="refresh"/><button class="b ghost" type="submit">' . icon('refresh-cw') . 'Yangilash</button></form>'
        . (can('settings') && $i['gsc_site'] ? '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="act" value="sitemap"/><button class="b ghost" type="submit">' . icon('send') . 'Sitemap\'ni yuborish</button></form>' : '');
    $body = page_head('Google', $actions, 'Google Analytics 4 va Search Console hisobotlari (3–6 soat keshlanadi).');

    if (!service_account()) {
        $body .= '<section class="card">' . empty_state('plug', 'Google hali ulanmagan', 'Google ma\'lumotlarini shu yerda ko\'rish uchun Integratsiyalar bo\'limida service account kalitini kiriting.', can('settings') ? btn_link('/admin/integrations', 'plug', 'Integratsiyalarni ochish', 'primary') : '') . '</section>';
        send_admin(admin_page('Google', $body));
    }

    // Search Console
    $gsc = '<section class="card"><div class="card-h"><h2>Google qidiruv (Search Console)</h2><a href="https://search.google.com/search-console" target="_blank" rel="noopener">Search Console ' . icon('external-link') . '</a></div>';
    if (!$i['gsc_site']) {
        $gsc .= '<p class="muted">Search Console sayt manzili kiritilmagan (Integratsiyalar).</p>';
    } else {
        // Search Console data arrives with a ~2 day delay
        $gTo = date('Y-m-d', strtotime('-2 days'));
        $gFrom = date('Y-m-d', strtotime($gTo . ' -' . ($days - 1) . ' days'));
        [$daily, $err] = gsc_report(['startDate' => $gFrom, 'endDate' => $gTo, 'dimensions' => ['date'], 'rowLimit' => 500]);
        if ($err) {
            $gsc .= '<div class="alert err">' . icon('circle-alert') . e($err) . '</div>';
        } else {
            $clicks = array_sum(array_column($daily, 'clicks'));
            $impr = array_sum(array_column($daily, 'impressions'));
            $pos = $impr ? array_sum(array_map(fn($r) => $r['position'] * $r['impressions'], $daily)) / $impr : 0;
            $byDay = [];
            for ($d = strtotime($gFrom); $d <= strtotime($gTo); $d += 86400) $byDay[date('Y-m-d', $d)] = 0;
            foreach ($daily as $r) $byDay[$r['keys'][0]] = $r['clicks'];
            [$queries] = gsc_report(['startDate' => $gFrom, 'endDate' => $gTo, 'dimensions' => ['query'], 'rowLimit' => 15]);
            [$pages] = gsc_report(['startDate' => $gFrom, 'endDate' => $gTo, 'dimensions' => ['page'], 'rowLimit' => 10]);
            $qrows = '';
            foreach ($queries ?? [] as $q) $qrows .= '<tr><td>' . e($q['keys'][0]) . '</td><td class="r">' . num($q['clicks']) . '</td><td class="r">' . num($q['impressions']) . '</td><td class="r">' . round($q['ctr'] * 100, 1) . '%</td><td class="r">' . round($q['position'], 1) . '</td></tr>';
            $prow = [];
            foreach ($pages ?? [] as $pg) $prow[(string)parse_url($pg['keys'][0], PHP_URL_PATH) ?: '/'] = $pg['clicks'];
            $gsc .= '<div class="kpis">' . kpi('Bosishlar', num($clicks)) . kpi('Ko\'rinishlar', num($impr)) . kpi('CTR', $impr ? round($clicks / $impr * 100, 1) . '%' : '0%') . kpi('O\'rtacha o\'rin', $pos ? (string)round($pos, 1) : '—') . '</div>'
                . line_chart(array_keys($byDay), [['Bosishlar', array_values($byDay)]])
                . '<div class="cols mt"><div><h3>Qidiruv so\'rovlari</h3>' . ($qrows ? '<table class="tbl"><thead><tr><th>So\'rov</th><th class="r">Bosish</th><th class="r">Ko\'rinish</th><th class="r">CTR</th><th class="r">O\'rin</th></tr></thead><tbody>' . $qrows . '</tbody></table>' : '<p class="muted">Hali so\'rovlar yo\'q.</p>') . '</div>'
                . '<div><h3>Google\'dan eng ko\'p kelingan sahifalar</h3>' . bar_list($prow, fn($k) => page_label($k)) . '</div></div>';
        }
    }
    $gsc .= '</section>';

    // Google Analytics 4
    $ga = '<section class="card"><div class="card-h"><h2>Google Analytics 4</h2><a href="https://analytics.google.com/" target="_blank" rel="noopener">Analytics ' . icon('external-link') . '</a></div>';
    if (!$i['ga4_property_id']) {
        $ga .= '<p class="muted">GA4 Property ID kiritilmagan (Integratsiyalar).</p>';
    } else {
        $range = [['startDate' => $days . 'daysAgo', 'endDate' => 'today']];
        [$daily, $err] = ga4_report(['dateRanges' => $range, 'dimensions' => [['name' => 'date']], 'metrics' => [['name' => 'activeUsers'], ['name' => 'sessions'], ['name' => 'screenPageViews']], 'orderBys' => [['dimension' => ['dimensionName' => 'date']]]]);
        if ($err) {
            $ga .= '<div class="alert err">' . icon('circle-alert') . e($err) . '</div>';
        } else {
            [$tot] = ga4_report(['dateRanges' => $range, 'metrics' => [['name' => 'activeUsers'], ['name' => 'sessions'], ['name' => 'screenPageViews'], ['name' => 'engagementRate'], ['name' => 'averageSessionDuration']]]);
            $m = $tot[0]['m'] ?? [0, 0, 0, 0, 0];
            $labels = []; $users = []; $sessions = [];
            foreach ($daily as $r) { $labels[] = substr($r['d'][0], 0, 4) . '-' . substr($r['d'][0], 4, 2) . '-' . substr($r['d'][0], 6, 2); $users[] = $r['m'][0]; $sessions[] = $r['m'][1]; }
            [$channels] = ga4_report(['dateRanges' => $range, 'dimensions' => [['name' => 'sessionDefaultChannelGroup']], 'metrics' => [['name' => 'sessions']], 'limit' => 8, 'orderBys' => [['metric' => ['metricName' => 'sessions'], 'desc' => true]]]);
            [$gpages] = ga4_report(['dateRanges' => $range, 'dimensions' => [['name' => 'pagePath']], 'metrics' => [['name' => 'screenPageViews']], 'limit' => 10, 'orderBys' => [['metric' => ['metricName' => 'screenPageViews'], 'desc' => true]]]);
            $ch = []; foreach ($channels ?? [] as $r) $ch[$r['d'][0]] = (int)$r['m'][0];
            $gp = []; foreach ($gpages ?? [] as $r) $gp[$r['d'][0]] = (int)$r['m'][0];
            $dur = (int)$m[4];
            $ga .= '<div class="kpis">' . kpi('Foydalanuvchilar', num($m[0])) . kpi('Seanslar', num($m[1])) . kpi('Ko\'rishlar', num($m[2])) . kpi('Faollik', round($m[3] * 100) . '%', 'O\'rtacha seans: ' . intdiv($dur, 60) . ' daq ' . ($dur % 60) . ' s') . '</div>'
                . ($labels ? line_chart($labels, [['Foydalanuvchilar', $users], ['Seanslar', $sessions]]) : '<p class="muted">Hali ma\'lumot yo\'q.</p>')
                . '<div class="cols mt"><div><h3>Kanallar</h3>' . bar_list($ch) . '</div><div><h3>Sahifalar</h3>' . bar_list($gp, fn($k) => page_label($k)) . '</div></div>';
        }
    }
    $ga .= '</section>';
    send_admin(admin_page('Google', $body . $gsc . $ga));
}

/* ---------------- Integrations (admin only) ---------------- */

function admin_integrations(): never
{
    $i = integrations();
    $errors = [];
    $test = null;
    if (is_post()) {
        $in = [
            'ga4_measurement_id' => strtoupper(str_in($_POST['ga4_measurement_id'] ?? '', 40)),
            'ga4_property_id' => preg_replace('/\D/', '', str_in($_POST['ga4_property_id'] ?? '', 40)),
            'gsc_site' => str_in($_POST['gsc_site'] ?? '', 200),
            'gsc_verification' => verification_value(str_in($_POST['gsc_verification'] ?? '', 300)),
            'bing_verification' => verification_value(str_in($_POST['bing_verification'] ?? '', 300)),
            'yandex_verification' => verification_value(str_in($_POST['yandex_verification'] ?? '', 300)),
            'service_account' => $i['service_account'],
        ];
        if ($in['ga4_measurement_id'] !== '' && !preg_match('/^G-[A-Z0-9]{4,20}$/', $in['ga4_measurement_id'])) $errors['ga4_measurement_id'] = 'Format: G-XXXXXXXXXX';
        if ($in['gsc_site'] !== '' && !preg_match('#^(sc-domain:[a-z0-9.-]+|https?://\S+/)$#i', $in['gsc_site'])) $errors['gsc_site'] = 'Masalan: sc-domain:templato.cv yoki https://templato.cv/ (oxirida / bilan)';
        $json = trim((string)($_POST['service_account'] ?? ''));
        if (!empty($_FILES['service_account_file']['tmp_name']) && is_uploaded_file($_FILES['service_account_file']['tmp_name'])) $json = (string)file_get_contents($_FILES['service_account_file']['tmp_name'], false, null, 0, 20000);
        if (($_POST['remove_sa'] ?? '') === '1') $in['service_account'] = '';
        elseif ($json !== '') {
            $sa = json_decode($json, true);
            if (!is_array($sa) || ($sa['type'] ?? '') !== 'service_account' || empty($sa['private_key']) || empty($sa['client_email'])) $errors['service_account'] = 'Bu service account JSON kaliti emas. Google Cloud\'dan yuklab olingan .json faylni tanlang.';
            else $in['service_account'] = json_encode(array_intersect_key($sa, array_flip(['type', 'project_id', 'private_key_id', 'private_key', 'client_email', 'client_id', 'token_uri'])));
        }
        if (!$errors) {
            db()->prepare('REPLACE INTO pages (name, data) VALUES (?, ?)')->execute(['integrations', json_enc($in)]);
            page_data('integrations', $in);
            cache_forget('ga4_'); cache_forget('gsc_'); cache_forget('gtoken_');
            log_activity('integrations_save');
            if (($_POST['act'] ?? '') === 'test') {
                $_SESSION['int_test'] = integration_test();
                redirect('/admin/integrations#test');
            }
            flash('Saqlandi.');
            redirect('/admin/integrations');
        }
        $i = array_merge($i, $in);
    }
    $test = $_SESSION['int_test'] ?? null;
    unset($_SESSION['int_test']);
    $sa = json_decode((string)$i['service_account'], true);
    $err = fn($k) => isset($errors[$k]) ? '<p class="err">' . e($errors[$k]) . '</p>' : '';
    $cls = fn($k) => 'field' . (isset($errors[$k]) ? ' has-err' : '');
    $input = fn($k, $ph) => '<input id="' . $k . '" name="' . $k . '" value="' . e($i[$k]) . '" placeholder="' . e($ph) . '" spellcheck="false"/>';

    $testHtml = '';
    if ($test) {
        $testHtml = '<section class="card" id="test"><h2>Ulanish tekshiruvi</h2><ul class="checks">';
        foreach ($test as [$ok, $label, $msg]) $testHtml .= '<li class="' . ($ok ? 'ok' : 'bad') . '">' . icon($ok ? 'check' : 'circle-alert') . '<span><b>' . e($label) . '</b><small>' . e($msg) . '</small></span></li>';
        $testHtml .= '</ul></section>';
    }
    $guide = '<details class="card guide"><summary><b>Qanday ulanadi? (qadamma-qadam)</b>' . icon('chevron-down') . '</summary><ol>'
        . '<li><b>Google Analytics:</b> analytics.google.com → Admin → Data streams → Web → saytingiz. <i>Measurement ID</i> (G-...) ni pastdagi 1-maydonga yozing. Shu bilan saytga GA kodi avtomatik qo\'shiladi.</li>'
        . '<li><b>Search Console:</b> search.google.com/search-console → <i>Add property</i> → <i>URL prefix</i> → <code>https://templato.cv/</code> → <i>HTML tag</i> usuli. Berilgan <code>content="..."</code> qiymatini "Google tasdiqlash kodi" maydoniga yozing, saqlang, keyin Search Console\'da <i>Verify</i> ni bosing.</li>'
        . '<li><b>Hisobotlarni admin ichida ko\'rish uchun:</b> console.cloud.google.com → yangi loyiha → <i>APIs & Services → Library</i> dan <b>Google Analytics Data API</b> va <b>Google Search Console API</b> ni yoqing.</li>'
        . '<li><i>IAM & Admin → Service accounts → Create</i> → yaratilgan hisobni oching → <i>Keys → Add key → JSON</i>. Yuklangan .json faylni pastda tanlang.</li>'
        . '<li>Service account email\'ini (…@….iam.gserviceaccount.com) <b>GA4</b> da <i>Admin → Property access management</i> ga <i>Viewer</i> qilib, <b>Search Console</b> da <i>Settings → Users and permissions</i> ga <i>Owner</i> (sitemap yuborish uchun) yoki <i>Full</i> qilib qo\'shing.</li>'
        . '<li>GA4 <i>Admin → Property details</i> dagi raqamli <b>Property ID</b> ni va Search Console\'dagi sayt manzilini kiriting, keyin <b>Saqlash va tekshirish</b> ni bosing.</li></ol></details>';

    $form = '<form method="post" enctype="multipart/form-data" class="edit">' . csrf_field()
        . '<section class="card form-card"><h2>Saytga ulanadigan kodlar</h2>'
        . '<div class="' . $cls('ga4_measurement_id') . '"><label class="lbl" for="ga4_measurement_id">Google Analytics Measurement ID</label>' . $input('ga4_measurement_id', 'G-XXXXXXXXXX') . '<p class="help">Kiritilsa, saytning barcha sahifalariga GA4 kodi qo\'shiladi.</p>' . $err('ga4_measurement_id') . '</div>'
        . '<div class="field"><label class="lbl" for="gsc_verification">Google Search Console tasdiqlash kodi</label>' . $input('gsc_verification', 'meta teg yoki faqat content qiymati') . '<p class="help">To\'liq <code>&lt;meta name="google-site-verification" ...&gt;</code> tegini ham joylashtirsangiz bo\'ladi.</p></div>'
        . '<div class="grid2"><div class="field"><label class="lbl" for="bing_verification">Bing tasdiqlash kodi</label>' . $input('bing_verification', 'ixtiyoriy') . '</div>'
        . '<div class="field"><label class="lbl" for="yandex_verification">Yandex tasdiqlash kodi</label>' . $input('yandex_verification', 'ixtiyoriy') . '</div></div></section>'
        . '<section class="card form-card"><h2>Hisobotlarni admin ichida ko\'rish</h2>'
        . '<div class="grid2"><div class="field"><label class="lbl" for="ga4_property_id">GA4 Property ID</label>' . $input('ga4_property_id', '123456789') . '<p class="help">Raqam, G- bilan boshlanmaydi.</p></div>'
        . '<div class="' . $cls('gsc_site') . '"><label class="lbl" for="gsc_site">Search Console sayti</label>' . $input('gsc_site', 'https://templato.cv/') . '<p class="help"><code>https://templato.cv/</code> yoki <code>sc-domain:templato.cv</code></p>' . $err('gsc_site') . '</div></div>'
        . '<div class="' . $cls('service_account') . '"><span class="lbl">Service account kaliti (JSON)</span>'
        . ($sa ? '<div class="sa-ok">' . icon('check') . '<span>Ulangan: <b>' . e($sa['client_email'] ?? '') . '</b></span><label class="check"><input type="checkbox" name="remove_sa" value="1"/> Kalitni o\'chirish</label></div>' : '')
        . '<label class="dropzone small">' . icon('upload') . '<span>' . ($sa ? 'Boshqa kalit bilan almashtirish: ' : '') . '<b>.json faylni tanlang</b></span><input type="file" name="service_account_file" accept="application/json,.json" data-filename hidden/></label>'
        . '<details class="mini"><summary>yoki JSON matnini joylashtiring</summary><textarea name="service_account" rows="5" spellcheck="false" placeholder=\'{"type": "service_account", ...}\'></textarea></details>'
        . '<p class="help">Kalit faqat bazada saqlanadi va hech qayerda qayta ko\'rsatilmaydi.</p>' . $err('service_account') . '</div></section>'
        . '<div class="bar"><button class="b ghost" type="submit" name="act" value="test">' . icon('refresh-cw') . 'Saqlash va tekshirish</button><button class="b primary" type="submit" name="act" value="save">' . icon('check') . 'Saqlash</button></div></form>';
    send_admin(admin_page('Integratsiyalar', page_head('Integratsiyalar', '', 'Google Analytics, Search Console, Bing va Yandex.') . $testHtml . $guide . $form), $errors ? 422 : 200);
}

/** Accepts either the full <meta ...> tag or just its content value */
function verification_value(string $v): string
{
    if (preg_match('/content=["\']([^"\']+)["\']/i', $v, $m)) $v = $m[1];
    return preg_replace('/[^A-Za-z0-9_\-=.]/', '', $v);
}

/** Checks each integration step and explains what is missing */
function integration_test(): array
{
    $i = integrations();
    $out = [];
    $out[] = [$i['ga4_measurement_id'] !== '', 'GA4 kodi saytda', $i['ga4_measurement_id'] ?: 'Measurement ID kiritilmagan'];
    $out[] = [$i['gsc_verification'] !== '', 'Search Console tasdiqlash tegi', $i['gsc_verification'] ? 'Saytga qo\'shildi. Search Console\'da Verify ni bosing.' : 'Kiritilmagan'];
    if (!service_account()) {
        $out[] = [false, 'Service account', 'Kalit kiritilmagan, shuning uchun hisobotlar admin ichida ko\'rinmaydi.'];
        return $out;
    }
    [$token, $err] = google_token('https://www.googleapis.com/auth/analytics.readonly');
    $out[] = [(bool)$token, 'Google bilan ulanish', $token ? 'Kalit ishlayapti.' : (string)$err];
    if ($token && $i['ga4_property_id']) {
        [$rows, $err] = ga4_report(['dateRanges' => [['startDate' => '7daysAgo', 'endDate' => 'today']], 'metrics' => [['name' => 'activeUsers']]], true);
        $out[] = [$err === null, 'GA4 hisobotlari', $err ?? 'Ishlayapti: oxirgi 7 kunda ' . (int)($rows[0]['m'][0] ?? 0) . ' foydalanuvchi.'];
    }
    if ($token && $i['gsc_site']) {
        [, $err] = gsc_report(['startDate' => date('Y-m-d', strtotime('-9 days')), 'endDate' => date('Y-m-d', strtotime('-2 days')), 'dimensions' => ['date'], 'rowLimit' => 5], true);
        $out[] = [$err === null, 'Search Console hisobotlari', $err ?? 'Ishlayapti.'];
    }
    return $out;
}
