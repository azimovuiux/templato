<?php
/**
 * Bulk import of templates from CSV, Excel (.xlsx) or ZIP.
 * - CSV / XLSX: one row per template (columns below). Existing slugs are updated, new ones created.
 * - ZIP: a CSV/XLSX inside plus the images it names, OR just folders: each folder becomes a template,
 *   its images (sorted by name) the gallery, and an .mp4 inside the video cover.
 * Two steps: upload -> preview (nothing saved yet) -> confirm.
 */
declare(strict_types=1);

const IMPORT_COLUMNS = [
    'name' => 'Nomi (majburiy)',
    'slug' => 'Manzil; bo\'sh bo\'lsa nomdan yasaladi',
    'sub' => 'Qisqa tavsif',
    'group' => 'agency, ai, shop, space, portfolio, launch',
    'cat' => 'Badge',
    'agent' => 'ha / yo\'q',
    'url' => 'Framer Marketplace havolasi',
    'live' => 'Live preview havolasi',
    'best' => 'Kimlar uchun (bitta jumla)',
    'description' => 'Paragraflar; ajratish uchun | belgisi',
    'pages' => 'Sahifalar; vergul bilan',
    'pageCount' => 'Sahifalar soni',
    'images' => 'Rasm fayllari yoki https havolalar; vergul bilan',
    'coverVideo' => 'Video muqova fayli',
    'order' => 'Tartib raqami',
    'unit' => 'pages yoki sections (bir sahifali template)',
    'price' => 'Narx USD, 0 = bepul',
    'author' => 'Muallif',
    'published' => 'ha / yo\'q (standart: yo\'q, qoralama)',
];

/**
 * Work folder for one import, inside the project (storage/ is private and not in git).
 * Shared hosts often forbid the system /tmp (open_basedir), so it is not used.
 */
function import_dir(): string
{
    $dir = ROOT . '/storage/import/' . preg_replace('/[^A-Za-z0-9]/', '', session_id());
    if (!is_dir($dir) && !@mkdir($dir, 0700, true)) {
        throw new RuntimeException('storage/import papkasini yaratib bo\'lmadi. Repo papkasida "storage" ga yozish ruxsatini tekshiring.');
    }
    return $dir;
}

/** Reads an uploaded CSV / XLSX / ZIP into rows (ZIP contents are extracted into $dir) */
function import_parse(string $path, string $originalName, string $dir): array
{
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $rows = match ($ext) {
        'csv', 'txt' => read_csv($path),
        'xlsx' => read_xlsx($path),
        'zip' => (function () use ($path, $dir) {
            $files = extract_zip($path, $dir);
            $sheet = array_values(array_filter($files, fn($p) => preg_match('/\.(csv|xlsx)$/i', $p)))[0] ?? null;
            if ($sheet) return str_ends_with(strtolower($sheet), '.xlsx') ? read_xlsx($dir . '/' . $sheet) : read_csv($dir . '/' . $sheet);
            return rows_from_folders($files);
        })(),
        default => throw new RuntimeException('Faqat .csv, .xlsx yoki .zip fayl.'),
    };
    if (!$rows) throw new RuntimeException('Faylda template topilmadi. Birinchi qatorda ustun nomlari bo\'lishi kerak (namunani yuklab oling).');
    if (count($rows) > 300) throw new RuntimeException('Bir martada ko\'pi bilan 300 ta template.');
    return $rows;
}

/**
 * POST /admin/templates/import/chunk: the browser sends the file in 1 MB pieces,
 * so imports work even when the server's PHP upload limit is small (2 MB by default).
 */
function admin_import_chunk(): never
{
    $name = basename((string)($_POST['name'] ?? ''));
    $index = (int)($_POST['index'] ?? -1);
    $total = (int)($_POST['total'] ?? 0);
    if (!preg_match('/\.(csv|txt|xlsx|zip)$/i', $name) || $index < 0 || $total < 1 || $total > 300 || $index >= $total) json_response(400, ['error' => 'Noto\'g\'ri so\'rov.']);
    $chunk = $_FILES['chunk'] ?? null;
    if (!$chunk || ($chunk['error'] ?? 4) !== UPLOAD_ERR_OK) json_response(400, ['error' => upload_error_message((int)($chunk['error'] ?? 4))]);
    try {
        $dir = import_dir();
        if ($index === 0) {
            rrmdir($dir);
            $dir = import_dir();
            unset($_SESSION['import']);
        }
        $part = $dir . '/upload.part';
        if ($index > 0 && (!is_file($part) || ($_SESSION['import_chunks'] ?? -1) !== $index - 1)) json_response(409, ['error' => 'Yuklash uzilib qoldi. Qaytadan urinib ko\'ring.']);
        if (file_put_contents($part, file_get_contents($chunk['tmp_name']), $index === 0 ? 0 : FILE_APPEND) === false) throw new RuntimeException('Faylni saqlab bo\'lmadi.');
        if (filesize($part) > 400 * 1024 * 1024) throw new RuntimeException('Fayl juda katta (400 MB dan oshdi).');
        $_SESSION['import_chunks'] = $index;
        if ($index < $total - 1) json_response(200, ['ok' => true]);
        unset($_SESSION['import_chunks']);
        $rows = import_parse($part, $name, $dir);
        @unlink($part);
        $_SESSION['import'] = ['rows' => $rows, 'file' => $name];
        json_response(200, ['ok' => true, 'redirect' => '/admin/templates/import']);
    } catch (Throwable $ex) {
        json_response(400, ['error' => $ex->getMessage()]);
    }
}

function rrmdir(string $dir): void
{
    if (!is_dir($dir)) return;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    }
    @rmdir($dir);
}

function admin_import_sample(): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="templato-import-namuna.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array_keys(IMPORT_COLUMNS));
    fputcsv($out, ['Pistacho', 'pistacho', 'Fintech Template', 'ai', 'Fintech', 'ha', 'https://www.framer.com/marketplace/templates/pistacho/', 'https://pistacho.framer.website/',
        'Fintech startups that want a clear, trustworthy site.', 'First paragraph.|Second paragraph.', 'Home, About, Pricing, Contact, 404', '', 'pistacho/1.webp, pistacho/2.webp', 'pistacho/cover.mp4', '200', 'yo\'q']);
    fclose($out);
    exit;
}

/* ---------------- Readers ---------------- */

/** Rows of a CSV file as associative arrays keyed by lower-case header */
function read_csv(string $file): array
{
    $raw = (string)file_get_contents($file);
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    if (!mb_check_encoding($raw, 'UTF-8')) $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1251');
    $first = strtok($raw, "\n") ?: '';
    $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : (substr_count($first, "\t") > substr_count($first, ',') ? "\t" : ',');
    $h = fopen('php://memory', 'r+');
    fwrite($h, $raw);
    rewind($h);
    $rows = [];
    while (($r = fgetcsv($h, 0, $delim, '"', '')) !== false) $rows[] = $r;
    fclose($h);
    return rows_to_assoc($rows);
}

/** First sheet of an .xlsx file (ZipArchive + SimpleXML, no libraries) */
function read_xlsx(string $file): array
{
    if (!class_exists('ZipArchive')) throw new RuntimeException('Serverda ZIP kengaytmasi yo\'q. Faylni CSV qilib saqlang.');
    $zip = new ZipArchive();
    if ($zip->open($file) !== true) throw new RuntimeException('Excel faylni ochib bo\'lmadi.');
    $shared = [];
    if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
        $sx = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET);
        foreach ($sx->si as $si) {
            $text = isset($si->t) ? (string)$si->t : '';
            foreach ($si->r ?? [] as $r) $text .= (string)$r->t;
            $shared[] = $text;
        }
    }
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    if ($sheet === false) throw new RuntimeException('Excel faylda varaq topilmadi.');
    $sx = simplexml_load_string($sheet, 'SimpleXMLElement', LIBXML_NONET);
    $rows = [];
    foreach ($sx->sheetData->row as $row) {
        $cells = [];
        foreach ($row->c as $c) {
            $ref = (string)$c['r'];
            $col = 0;
            foreach (str_split(preg_replace('/\d/', '', $ref)) as $ch) $col = $col * 26 + (ord($ch) - 64);
            $type = (string)$c['t'];
            $v = $type === 'inlineStr' ? (string)$c->is->t : (string)$c->v;
            if ($type === 's') $v = $shared[(int)$v] ?? '';
            $cells[$col - 1] = $v;
        }
        if ($cells) {
            $max = max(array_keys($cells));
            $line = [];
            for ($k = 0; $k <= $max; $k++) $line[] = $cells[$k] ?? '';
            $rows[] = $line;
        }
    }
    return rows_to_assoc($rows);
}

function rows_to_assoc(array $rows): array
{
    if (!$rows) return [];
    $aliases = ['nomi' => 'name', 'title' => 'name', 'subtitle' => 'sub', 'category' => 'group', 'badge' => 'cat', 'link' => 'url', 'framer' => 'url', 'preview' => 'live',
        'video' => 'coverVideo', 'covervideo' => 'coverVideo', 'cover_video' => 'coverVideo', 'pagecount' => 'pageCount', 'page_count' => 'pageCount', 'sort' => 'order', 'sort_order' => 'order'];
    $head = array_map(function ($h) use ($aliases) {
        $k = strtolower(trim((string)$h));
        return $aliases[$k] ?? (array_key_exists($k, IMPORT_COLUMNS) ? $k : ($k === 'covervideo' ? 'coverVideo' : $k));
    }, array_shift($rows));
    $out = [];
    foreach ($rows as $r) {
        if (!array_filter($r, fn($v) => trim((string)$v) !== '')) continue;
        $row = [];
        foreach ($head as $i => $k) if ($k !== '') $row[$k] = trim((string)($r[$i] ?? ''));
        $out[] = $row;
    }
    return $out;
}

/* ---------------- ZIP handling ---------------- */

/** Extracts allowed files from a ZIP into $dir safely. Returns the list of relative paths. */
function extract_zip(string $file, string $dir): array
{
    if (!class_exists('ZipArchive')) throw new RuntimeException('Serverda ZIP kengaytmasi yo\'q.');
    $zip = new ZipArchive();
    if ($zip->open($file) !== true) throw new RuntimeException('ZIP faylni ochib bo\'lmadi.');
    $files = [];
    $total = 0;
    for ($k = 0; $k < $zip->numFiles && $k < 2000; $k++) {
        $st = $zip->statIndex($k);
        $name = str_replace('\\', '/', (string)$st['name']);
        if (str_ends_with($name, '/') || str_contains($name, '__MACOSX') || preg_match('#(^|/)\.#', $name)) continue;
        if (str_contains($name, '..') || str_starts_with($name, '/')) continue;
        if (!preg_match('/\.(webp|jpe?g|png|gif|avif|mp4|webm|csv|xlsx)$/i', $name)) continue;
        $total += (int)$st['size'];
        if ($total > 800 * 1024 * 1024) throw new RuntimeException('ZIP ichidagi fayllar juda katta (800 MB dan oshdi).');
        $target = $dir . '/' . $name;
        @mkdir(dirname($target), 0700, true);
        $stream = $zip->getStream($st['name']);
        if (!$stream) continue;
        $outF = fopen($target, 'w');
        stream_copy_to_stream($stream, $outF);
        fclose($outF);
        fclose($stream);
        $files[] = $name;
    }
    $zip->close();
    natcasesort($files);
    return array_values($files);
}

/** Templates described by folders: folder name = template name, images = gallery, .mp4 = video cover */
function rows_from_folders(array $files): array
{
    $byFolder = [];
    foreach ($files as $f) {
        $parts = explode('/', $f);
        if (count($parts) < 2) continue;
        $folder = $parts[count($parts) - 2];
        $byFolder[$folder][] = $f;
    }
    $rows = [];
    foreach ($byFolder as $folder => $list) {
        $images = array_values(array_filter($list, fn($p) => preg_match('/\.(webp|jpe?g|png|gif|avif)$/i', $p)));
        $video = array_values(array_filter($list, fn($p) => preg_match('/\.(mp4|webm)$/i', $p)))[0] ?? '';
        if (!$images && !$video) continue;
        $rows[] = ['name' => ucwords(trim(preg_replace('/[-_]+/', ' ', $folder))), 'images' => implode(',', $images), 'coverVideo' => $video];
    }
    return $rows;
}

/* ---------------- Turning rows into templates ---------------- */

function yes(string $v): bool
{
    return in_array(mb_strtolower(trim($v)), ['1', 'ha', 'yes', 'true', 'x', '+', 'да'], true);
}

/** Validates one row; returns [data for create_template, problems[], existing id or null] */
function import_row(array $r, string $dir): array
{
    $problems = [];
    $name = trim($r['name'] ?? '');
    if ($name === '') $problems[] = 'Nomi yo\'q';
    $slug = slugify(($r['slug'] ?? '') !== '' ? $r['slug'] : $name);
    $existing = $name !== '' ? template_by_slug($slug, true) : null;
    $group = strtolower(trim($r['group'] ?? ''));
    if ($group !== '' && !isset(TEMPLATE_GROUPS[$group])) {
        $found = array_search(mb_strtolower($group), array_map('mb_strtolower', TEMPLATE_GROUPS), true);
        if ($found === false) $problems[] = 'Toifa noma\'lum: ' . $group;
        $group = $found ?: 'agency';
    }
    foreach (['url', 'live'] as $k) {
        if (($r[$k] ?? '') !== '' && !preg_match('#^https?://\S+$#i', $r[$k])) $problems[] = $k . ' havola emas';
    }
    $media = function (string $ref) use ($dir, &$problems): ?array {
        $ref = trim($ref);
        if ($ref === '') return null;
        if (preg_match('#^https?://#i', $ref)) return ['url', $ref];
        if (preg_match('#^/(img|video|uploads)/#', $ref) && !str_contains($ref, '..') && is_file(PUB . $ref)) return ['path', $ref];
        $local = $dir . '/' . ltrim(str_replace('\\', '/', $ref), '/');
        if (!str_contains($ref, '..') && is_file($local)) return ['file', $local];
        // Allow just the file name when it is unique inside the ZIP
        $matches = is_dir($dir) ? glob($dir . '/{,*/,*/*/}' . basename($ref), GLOB_BRACE) : [];
        if (count($matches) === 1) return ['file', $matches[0]];
        $problems[] = 'Fayl topilmadi: ' . $ref;
        return null;
    };
    $images = array_values(array_filter(array_map($media, preg_split('/[,;\n]+/', $r['images'] ?? '', -1, PREG_SPLIT_NO_EMPTY))));
    $video = $media($r['coverVideo'] ?? '');
    $data = [
        'name' => $name, 'slug' => $slug, 'sub' => $r['sub'] ?? '', 'group' => $group ?: 'agency', 'cat' => $r['cat'] ?? '',
        'agent' => yes($r['agent'] ?? ''), 'url' => $r['url'] ?? '', 'live' => $r['live'] ?? '', 'best' => $r['best'] ?? '',
        'description' => array_values(array_filter(array_map('trim', explode('|', $r['description'] ?? '')))),
        'pages' => array_values(array_filter(array_map('trim', explode(',', $r['pages'] ?? '')))),
        'pageCount' => ctype_digit($r['pageCount'] ?? '') ? (int)$r['pageCount'] : null,
        'unit' => strtolower($r['unit'] ?? '') === 'sections' ? 'sections' : 'pages',
        'price' => is_numeric($r['price'] ?? '') ? (float)$r['price'] : '',
        'author' => $r['author'] ?? '',
        'published' => yes($r['published'] ?? ''),
        '_images' => $images, '_video' => $video,
    ];
    if (ctype_digit($r['order'] ?? '')) $data['sort_order'] = (int)$r['order'];
    return [$data, $problems, $existing['id'] ?? null];
}

/** Copies one media reference into uploads. Returns the public path or null. */
function import_media(array $ref, string $kind): ?string
{
    [$type, $value] = $ref;
    if ($type === 'path') return $value;
    $tmp = $value;
    if ($type === 'url') {
        // Only public https addresses: the server must not be used to reach internal networks
        $host = (string)parse_url($value, PHP_URL_HOST);
        $ip = $host !== '' ? gethostbyname($host) : '';
        if (!str_starts_with(strtolower($value), 'https://') || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return null;
        $tmp = import_dir() . '/dl-' . bin2hex(random_bytes(6));
        $ctx = stream_context_create(['http' => ['timeout' => 20, 'follow_location' => 0, 'header' => "User-Agent: Templato-Import\r\n"]]);
        $bytes = @file_get_contents($value, false, $ctx, 0, ($kind === 'video' ? 60 : 8) * 1024 * 1024 + 1);
        if ($bytes === false) return null;
        file_put_contents($tmp, $bytes);
    }
    [$path] = store_media_file($tmp, basename(parse_url($value, PHP_URL_PATH) ?: $value), $kind, false);
    if ($type === 'url') @unlink($tmp);
    return $path;
}

/* ---------------- Screen ---------------- */

function admin_import(): never
{
    $dir = import_dir();
    $state = $_SESSION['import'] ?? null;

    if (is_post() && ($_POST['step'] ?? '') === 'cancel') {
        rrmdir($dir);
        unset($_SESSION['import']);
        redirect('/admin/templates/import');
    }

    if (is_post() && ($_POST['step'] ?? '') === 'confirm' && $state) {
        @set_time_limit(300);
        $created = $updated = $skipped = 0;
        foreach ($state['rows'] as $r) {
            [$data, $problems, $existingId] = import_row($r, $dir);
            if ($data['name'] === '') { $skipped++; continue; }
            $images = array_values(array_filter(array_map(fn($ref) => import_media($ref, 'image'), $data['_images'])));
            $video = $data['_video'] ? import_media($data['_video'], 'video') : null;
            unset($data['_images'], $data['_video']);
            if ($existingId) {
                $t = template_by_slug($data['slug'], true);
                $merged = array_merge($t, array_filter($data, fn($v) => $v !== '' && $v !== [] && $v !== null));
                if ($images) $merged['images'] = $images;
                if ($video) $merged['coverVideo'] = $video;
                $merged['published'] = $data['published'] || $t['published'];
                $save = array_intersect_key($merged, TEMPLATE_DEFAULTS);
                db()->prepare('UPDATE templates SET name = ?, sort_order = ?, published = ?, data = ? WHERE id = ?')
                    ->execute([$merged['name'], (int)($data['sort_order'] ?? $t['order']), (int)$merged['published'], json_enc($save), $existingId]);
                $updated++;
            } else {
                $data['images'] = $images;
                $data['coverVideo'] = $video ?? '';
                create_template($data);
                $created++;
            }
        }
        rrmdir($dir);
        unset($_SESSION['import']);
        log_activity('templates_import', "$created yangi, $updated yangilandi");
        flash("Import tugadi: $created ta yangi, $updated ta yangilandi" . ($skipped ? ", $skipped ta o'tkazib yuborildi" : '') . '.');
        redirect('/admin/templates');
    }

    $error = '';
    if (is_post() && ($_POST['step'] ?? '') === 'upload') {
        rrmdir($dir);
        $dir = import_dir();
        $f = $_FILES['file'] ?? null;
        if (empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) $error = upload_error_message(UPLOAD_ERR_INI_SIZE);
        elseif (!$f || ($f['error'] ?? 4) !== UPLOAD_ERR_OK) $error = upload_error_message((int)($f['error'] ?? 4));
        else {
            try {
                $rows = import_parse($f['tmp_name'], (string)$f['name'], $dir);
                $_SESSION['import'] = ['rows' => $rows, 'file' => (string)$f['name']];
                redirect('/admin/templates/import');
            } catch (Throwable $ex) {
                $error = $ex->getMessage();
            }
        }
    }

    $body = back_link('/admin/templates', 'Template\'lar') . page_head('Template\'larni import qilish', '<a class="b ghost" href="/admin/templates/import/sample.csv">' . icon('download') . 'Namuna CSV</a>', 'CSV, Excel (.xlsx) yoki ZIP faylidan bir nechta template\'ni birdaniga qo\'shish yoki yangilash.');
    if ($error) $body .= '<div class="alert err">' . icon('circle-alert') . e($error) . '</div>';

    if ($state) {
        $rows = '';
        $ok = 0;
        foreach ($state['rows'] as $i => $r) {
            [$data, $problems, $existingId] = import_row($r, $dir);
            if ($data['name'] !== '') $ok++;
            $rows .= '<tr' . ($problems ? ' class="warn"' : '') . '><td class="muted">' . ($i + 1) . '</td><td><b>' . e($data['name'] ?: '—') . '</b><div class="muted">/templates/' . e($data['slug']) . '</div></td>'
                . '<td>' . ($existingId ? '<span class="pill">Yangilanadi</span>' : '<span class="pill ok">Yangi</span>') . '</td>'
                . '<td>' . count($data['_images']) . ' rasm' . ($data['_video'] ? ' + video' : '') . '</td>'
                . '<td>' . ($data['published'] ? 'Saytda' : 'Qoralama') . '</td>'
                . '<td class="muted">' . ($problems ? e(implode('; ', $problems)) : 'Tayyor') . '</td></tr>';
        }
        $body .= '<section class="card"><div class="card-h"><h2>Ko\'rib chiqish: ' . e($state['file']) . '</h2><span class="muted">' . count($state['rows']) . ' qator</span></div>'
            . '<p class="help">Hali hech narsa saqlanmadi. Tekshirib, "Import qilish" ni bosing. Muammoli qatorlar sariq; nomi bo\'lmaganlari o\'tkazib yuboriladi, topilmagan rasmlarsiz qo\'shiladi.</p>'
            . '<div class="scroll-x"><table class="tbl"><thead><tr><th>#</th><th>Template</th><th>Amal</th><th>Media</th><th>Holat</th><th>Tekshiruv</th></tr></thead><tbody>' . $rows . '</tbody></table></div>'
            . '<div class="row-end"><form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="step" value="cancel"/><button class="b ghost" type="submit">Bekor qilish</button></form>'
            . '<form method="post" class="inline" data-busy="Import qilinmoqda…">' . csrf_field() . '<input type="hidden" name="step" value="confirm"/><button class="b primary" type="submit">' . icon('check') . $ok . ' ta template\'ni import qilish</button></form></div></section>';
        send_admin(admin_page('Import', $body));
    }

    $cols = '';
    foreach (IMPORT_COLUMNS as $k => $v) $cols .= '<tr><td><code>' . e($k) . '</code></td><td>' . e($v) . '</td></tr>';
    $limit = server_upload_limit_mb();
    $body .= '<form method="post" enctype="multipart/form-data" class="card" data-busy="Fayl o\'qilmoqda…" data-chunked-import>' . csrf_field() . '<input type="hidden" name="step" value="upload"/>'
        . '<label class="dropzone big" data-file-drop>' . icon('upload') . '<span><b>Faylni shu yerga tashlang yoki bosib tanlang</b><small>.csv, .xlsx yoki .zip · katta fayllar bo\'laklab yuklanadi</small></span>'
        . '<input type="file" name="file" accept=".csv,.xlsx,.zip,text/csv,application/zip,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required hidden data-filename/></label>'
        . '<div class="dz-progress"></div><div class="row-end"><button class="b primary" type="submit">' . icon('arrow-right') . 'Davom etish</button></div></form>'
        . '<div class="cols"><section class="card"><h2>Uch xil usul</h2><ol class="steps">'
        . '<li><b>CSV yoki Excel.</b> Har qator bitta template. Rasmlar uchun to\'liq https havolalarni yozing yoki ZIP usulini ishlating.</li>'
        . '<li><b>ZIP: jadval + rasmlar.</b> ZIP ichiga CSV/XLSX va rasmlarni soling, <code>images</code> ustunida fayl nomlarini yozing (masalan <code>pistacho/1.webp</code>).</li>'
        . '<li><b>ZIP: faqat papkalar.</b> Har bir papka bitta template bo\'ladi: papka nomi template nomi, ichidagi rasmlar (nomi bo\'yicha tartibda) galereya, <code>.mp4</code> esa video muqova. Hammasi qoralama bo\'lib qo\'shiladi.</li>'
        . '</ol><p class="help">Mavjud manzil (slug) bilan mos kelgan qatorlar yangilanadi: bo\'sh katakchalar eski qiymatni o\'zgartirmaydi.</p></section>'
        . '<section class="card"><h2>Ustunlar</h2><table class="tbl compact"><tbody>' . $cols . '</tbody></table></section></div>';
    send_admin(admin_page('Import', $body));
}
