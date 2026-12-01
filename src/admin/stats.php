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
    [$days, $from, $to] = range_from_query([1, 7, 30, 90], 30);
    $f = stats_filters();
    geo_auto_update();
    $t = stats_summary($from, $to, $f);
    $prevFrom = date('Y-m-d', strtotime($from . ' -' . $days . ' days'));
    $prevTo = date('Y-m-d', strtotime($from . ' -1 day'));
    $p = stats_summary($prevFrom, $prevTo, $f);
    $delta = fn($a, $b) => $b ? (($a >= $b ? '+' : '') . round(($a - $b) / $b * 100) . '% oldingi davrga nisbatan') : '';
    $live = stats_live();

    $head = page_head('Statistika', stats_range_seg($days, $f) . btn_link(stats_url(['_path' => '/admin/stats/visits']), 'clock', 'Tashriflar jurnali', 'ghost'),
        'Har bir kishi, tashrif va sahifa ko\'rish. Cookie ishlatilmaydi; botlar va admin\'lar hisobga olinmaydi.');
    $body = $head . stats_filter_bar($f)
        . '<p class="live"><i></i>Hozir saytda: <b>' . num($live) . '</b> kishi <span class="muted">(oxirgi 5 daqiqa)</span></p>'
        . '<div class="kpis">'
        . kpi('Kishilar', num($t['people']), $delta($t['people'], $p['people']))
        . kpi('Tashriflar', num($t['visits']), $t['visits'] ? round($t['return_visits'] / $t['visits'] * 100) . '% qaytib kelganlar' : '')
        . kpi('Sahifa ko\'rishlar', num($t['views']), $delta($t['views'], $p['views']))
        . kpi('O\'rtacha tashrif', duration_label($t['duration']), $t['pages'] . ' sahifa, ' . $t['bounce'] . '% bitta sahifada chiqib ketgan')
        . kpi('Lead\'lar', num($t['leads']), $t['people'] ? 'Konversiya: ' . round($t['leads'] / $t['people'] * 100, 1) . '%' : '')
        . '</div>';

    $hours = stats_hours($from, $to, $f);
    if ($days > 1) {
        $daily = stats_daily_f($from, $to, $f);
        $body .= '<section class="card"><h2>Kunlik</h2>' . line_chart(array_keys($daily), [['Ko\'rishlar', array_column($daily, 0)], ['Kishilar', array_column($daily, 1)]]) . '</section>';
    }
    $body .= '<section class="card"><h2>Kun soatlari bo\'yicha</h2><p class="help">Qaysi soatda ko\'proq kirishadi (sayt vaqti, ' . e(date_default_timezone_get()) . '). Ustunlar kishilar soni.</p>' . hour_bars($hours) . '</section>';

    $devNames = ['desktop' => 'Kompyuter', 'mobile' => 'Telefon', 'tablet' => 'Planshet'];
    [$geoOk, $geoDate] = geo_status();
    $geoNote = $geoOk ? '<p class="help">Davlat IP manzildan aniqlanadi, IP saqlanmaydi. Baza: <a href="https://db-ip.com" target="_blank" rel="noopener">IP Geolocation by DB-IP</a>, ' . e(fmt_date($geoDate)) . '.</p>'
        : '<p class="help">Davlatlar bazasi hali yuklanmagan: server uni o\'zi yuklab oladi (kuniga bir urinish). Yangi tashriflardan boshlab davlat ko\'rinadi.</p>';

    $body .= '<div class="cols st-cols">'
        . stats_card('Davlatlar', 'country', stats_breakdown('country', $from, $to, $f, 15), $f, fn($k) => $k === '' ? 'Aniqlanmagan' : country_name($k), $geoNote)
        . stats_card('Qayerdan kelishdi', 'ref', stats_breakdown('referrer_host', $from, $to, $f, 15), $f, fn($k) => source_label($k), '<p class="help">"To\'g\'ridan-to\'g\'ri": manzilni yozib, saqlangan havoladan yoki ilovalardan (ba\'zi Telegram/Instagram havolalari ham) kirganlar.</p>')
        . stats_card('Sahifalar', 'page', stats_breakdown('path', $from, $to, $f, 15), $f, fn($k) => page_label($k))
        . stats_simple_card('Kirish sahifalari', 'Tashrif qaysi sahifadan boshlangan', stats_entries($from, $to, $f, 10), fn($k) => page_label($k), 'tashrif')
        . stats_card('Kampaniyalar (UTM)', 'utm', stats_breakdown('utm_source', $from, $to, $f, 10), $f, fn($k) => $k === '' ? 'UTM\'siz' : $k, '<p class="help">Reklama havolalariga <code>?utm_source=instagram</code> qo\'shsangiz, shu yerda alohida ko\'rinadi.</p>')
        . stats_card('Qurilmalar', 'device', stats_breakdown('device', $from, $to, $f, 5), $f, fn($k) => $devNames[$k] ?? ($k ?: 'Noma\'lum'))
        . stats_card('Brauzerlar', 'browser', stats_breakdown('browser', $from, $to, $f, 10), $f, fn($k) => $k ?: 'Noma\'lum (eski yozuvlar)')
        . stats_card('Operatsion tizimlar', 'os', stats_breakdown('os', $from, $to, $f, 10), $f, fn($k) => $k ?: 'Noma\'lum (eski yozuvlar)')
        . '</div>';
    send_admin(admin_page('Statistika', $body));
}

/** Visit log: who came, from where, which pages in which order */
function admin_stats_visits(): never
{
    [$days, $from, $to] = range_from_query([1, 7, 30, 90], 7);
    $f = stats_filters();
    $per = 40;
    $pg = max(1, (int)($_GET['p'] ?? 1));
    [$total, $visits] = stats_visits($from, $to, $f, $per, ($pg - 1) * $per);
    $devNames = ['desktop' => 'Kompyuter', 'mobile' => 'Telefon', 'tablet' => 'Planshet'];
    $rows = '';
    foreach ($visits as $v) {
        $a = $v['first'];
        $dur = strtotime($v['ended']) - strtotime($v['started']);
        $path = '';
        foreach ($v['pages'] as $i => $pv) {
            $path .= '<li><time>' . e(date('H:i:s', strtotime($pv['created_at']))) . '</time><span>' . e(page_label($pv['path'])) . '</span><small>' . e($pv['path']) . '</small></li>';
        }
        $who = ($a['country'] ?? '') !== '' ? country_name($a['country']) : 'Davlat aniqlanmagan';
        $tech = implode(' · ', array_filter([$devNames[$a['device'] ?? ''] ?? '', $a['os'] ?? '', $a['browser'] ?? '']));
        $rows .= '<details class="visit"><summary>'
            . '<span class="v-time"><b>' . e(date('H:i', strtotime($v['started']))) . '</b><small>' . e(fmt_date(substr($v['started'], 0, 10))) . '</small></span>'
            . '<span class="v-who"><b>' . e($who) . '</b><small>' . e($tech) . '</small></span>'
            . '<span class="v-src"><b>' . e(source_label((string)($a['referrer_host'] ?? ''), (string)($a['utm_source'] ?? ''))) . '</b><small>Kirdi: ' . e(page_label((string)($a['path'] ?? ''))) . '</small></span>'
            . '<span class="v-n"><b>' . num((int)$v['n']) . ' sahifa</b><small>' . e(duration_label($dur)) . '</small></span>'
            . '<span class="v-tag">' . (!empty($a['is_return']) ? '<em class="pill">Qaytib kelgan</em>' : '<em class="pill new">Yangi</em>') . '</span>'
            . icon('chevron-down') . '</summary><ol class="v-path">' . $path . '</ol></details>';
    }
    $pages = (int)ceil($total / $per);
    $nav = '';
    if ($pages > 1) {
        $nav = '<div class="pager">' . ($pg > 1 ? btn_link(stats_url(['p' => $pg - 1, '_path' => '/admin/stats/visits']), 'arrow-left', 'Oldingi', 'ghost') : '')
            . '<span class="muted">' . $pg . ' / ' . $pages . '</span>'
            . ($pg < $pages ? btn_link(stats_url(['p' => $pg + 1, '_path' => '/admin/stats/visits']), 'arrow-right', 'Keyingi', 'ghost') : '') . '</div>';
    }
    $body = '<a class="back" href="' . e(stats_url(['_path' => '/admin/stats', 'p' => null])) . '">' . icon('arrow-left') . 'Statistika</a>'
        . page_head('Tashriflar jurnali', stats_range_seg($days, $f, '/admin/stats/visits'), num($total) . ' ta tashrif. Bosing: kishi qaysi sahifalarni qaysi tartibda ochganini ko\'rasiz.')
        . stats_filter_bar($f, '/admin/stats/visits')
        . ($rows ? '<div class="visits">' . $rows . '</div>' . $nav : '<section class="card">' . empty_state('clock', 'Bu davrda tashrif yo\'q', 'Boshqa davrni tanlang yoki filtrlarni olib tashlang.') . '</section>');
    send_admin(admin_page('Tashriflar jurnali', $body));
}

/** Current stats URL with some query values changed (null removes); '_path' sets the page */
function stats_url(array $set = []): string
{
    $q = $_GET;
    unset($q['p']);
    $path = $set['_path'] ?? strtok($_SERVER['REQUEST_URI'] ?? '/admin/stats', '?');
    unset($set['_path']);
    foreach ($set as $k => $v) { if ($v === null) unset($q[$k]); else $q[$k] = $v; }
    return $path . ($q ? '?' . http_build_query($q) : '');
}

function stats_range_seg(int $days, array $f, string $path = '/admin/stats'): string
{
    $items = [];
    foreach ([1 => 'Bugun', 7 => '7 kun', 30 => '30 kun', 90 => '90 kun'] as $d => $label) $items[(string)$d] = [$label, stats_url(['days' => $d, '_path' => $path])];
    return seg($items, (string)$days);
}

/** Active filters as removable chips */
function stats_filter_bar(array $f, string $path = '/admin/stats'): string
{
    if (!$f) return '';
    $names = ['country' => 'Davlat', 'ref' => 'Manba', 'utm' => 'Kampaniya', 'page' => 'Sahifa', 'device' => 'Qurilma', 'browser' => 'Brauzer', 'os' => 'Tizim', 'visitor' => 'Kishi'];
    $devNames = ['desktop' => 'Kompyuter', 'mobile' => 'Telefon', 'tablet' => 'Planshet'];
    $chips = '';
    foreach ($f as $k => $v) {
        $val = match ($k) {
            'country' => $v === '-' ? 'Aniqlanmagan' : country_name($v),
            'ref' => source_label($v === '-' ? '' : $v),
            'page' => page_label($v),
            'device' => $devNames[$v] ?? $v,
            'visitor' => $v === 'return' ? 'Qaytib kelgan' : 'Yangi',
            default => $v === '-' ? 'Bo\'sh' : $v,
        };
        $chips .= '<a class="fchip" href="' . e(stats_url([$k => null, '_path' => $path])) . '" title="Filtrni olib tashlash"><span>' . e($names[$k] ?? $k) . ':</span> ' . e($val) . icon('x') . '</a>';
    }
    return '<div class="fbar"><span class="muted">Filtr:</span>' . $chips . '<a class="fclear" href="' . e(strtok(stats_url(['_path' => $path]), '?') . (isset($_GET['days']) ? '?days=' . (int)$_GET['days'] : '')) . '">Hammasini tozalash</a></div>';
}

/** Breakdown card: each row filters the whole page; people, visits and views per row */
function stats_card(string $title, string $key, array $rows, array $f, callable $label, string $foot = ''): string
{
    if (!$rows) return '<section class="card"><h2>' . e($title) . '</h2><p class="muted pad-s">Ma\'lumot yo\'q.</p>' . $foot . '</section>';
    $max = max(array_column($rows, 1)) ?: 1;
    $sum = array_sum(array_column($rows, 1)) ?: 1;
    $html = '<section class="card"><h2>' . e($title) . '</h2><div class="bd"><div class="bd-h"><span></span><span>Kishi</span><span>Tashrif</span><span>Ko\'rish</span></div>';
    foreach ($rows as [$k, $people, $visits, $views]) {
        $on = ($f[$key] ?? null) === ($k === '' ? '-' : $k);
        $href = stats_url([$key => $k === '' ? '-' : $k]);
        $html .= '<a class="bd-r' . ($on ? ' on' : '') . '" href="' . e($href) . '" title="Faqat shuni ko\'rsatish">'
            . '<span class="bd-n"><b>' . e($label($k)) . '</b><i style="width:' . max(1, round($people / $max * 100, 1)) . '%"></i></span>'
            . '<span>' . num($people) . '<small>' . round($people / $sum * 100) . '%</small></span><span>' . num($visits) . '</span><span>' . num($views) . '</span></a>';
    }
    return $html . '</div>' . $foot . '</section>';
}

function stats_simple_card(string $title, string $sub, array $rows, callable $label, string $unit): string
{
    $items = [];
    foreach ($rows as [$k, $n]) $items[$label($k)] = $n;
    return '<section class="card"><h2>' . e($title) . '</h2><p class="help">' . e($sub) . '</p>' . bar_list($items, null, ' ' . $unit) . '</section>';
}

/** 24 columns, one per hour; values printed above the bars */
function hour_bars(array $hours): string
{
    $max = max(array_column($hours, 1)) ?: 1;
    $html = '<div class="hours" role="img" aria-label="Soatlar bo\'yicha kishilar">';
    foreach ($hours as $h => [$views, $people]) {
        $html .= '<div class="hr" title="' . sprintf('%02d:00', $h) . ' — ' . num($people) . ' kishi, ' . num($views) . ' ko\'rish"><b>' . ($people ? num($people) : '') . '</b><span><i style="height:' . ($people ? max(3, round($people / $max * 100)) : 0) . '%"></i></span><small>' . sprintf('%02d', $h) . '</small></div>';
    }
    $rows = '';
    foreach ($hours as $h => [$views, $people]) if ($views) $rows .= '<tr><td>' . sprintf('%02d:00–%02d:59', $h, $h) . '</td><td class="r">' . num($people) . '</td><td class="r">' . num($views) . '</td></tr>';
    return $html . '</div><details class="tview"><summary>Jadval ko\'rinishi</summary><table class="tbl"><thead><tr><th>Soat</th><th class="r">Kishi</th><th class="r">Ko\'rish</th></tr></thead><tbody>' . ($rows ?: '<tr><td colspan="3" class="muted">Ma\'lumot yo\'q</td></tr>') . '</tbody></table></details>';
}

function duration_label(int $sec): string
{
    if ($sec < 1) return '0 s';
    if ($sec < 60) return $sec . ' s';
    $m = intdiv($sec, 60);
    return $m < 60 ? $m . ' daq ' . ($sec % 60) . ' s' : intdiv($m, 60) . ' soat ' . ($m % 60) . ' daq';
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
