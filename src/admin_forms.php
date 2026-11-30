<?php
/**
 * Schema-driven admin forms: render_fields() draws a form from a schema (admin_schema.php),
 * normalize() turns the posted values back into clean data and collects validation errors.
 * Repeaters and lists are edited in the browser by public/assets/admin.js.
 */
declare(strict_types=1);

const ASSET_PATH = '#^/(img|video|uploads)/[A-Za-z0-9._/-]+$#';

/* ---------------- Rendering ---------------- */

function render_fields(array $schema, array $values, string $prefix, array $errors, int $depth = 0, string $path = ''): string
{
    $html = '';
    foreach ($schema as $key => $field) {
        $name = $prefix === '' ? $key : $prefix . '[' . $key . ']';
        $p = $path === '' ? (string)$key : $path . '.' . $key;
        $value = array_key_exists($key, $values) ? $values[$key] : ($field['default'] ?? null);
        $html .= render_field($field, $value, $name, $errors, $depth, $p);
    }
    return $html;
}

/**
 * Top-level form layout: plain fields share one card, every group gets its own card with a heading.
 * Groups marked 'collapsed' start folded (SEO, advanced).
 */
function render_sections(array $schema, array $values, array $errors): string
{
    $html = '';
    $plain = [];
    $flush = function () use (&$plain, &$html, $values, $errors) {
        if ($plain) $html .= '<section class="card form-card">' . render_fields($plain, $values, 'f', $errors) . '</section>';
        $plain = [];
    };
    foreach ($schema as $key => $f) {
        if ($f['type'] !== 'group') { $plain[$key] = $f; continue; }
        $flush();
        $v = is_array($values[$key] ?? null) ? $values[$key] : [];
        $hasErr = (bool)array_filter(array_keys($errors), fn($k) => str_starts_with((string)$k, $key . '.'));
        $open = empty($f['collapsed']) || $hasErr;
        $html .= '<details class="card form-card sect"' . ($open ? ' open' : '') . '><summary><span><b>' . e($f['label']) . '</b>' . (!empty($f['help']) ? '<small>' . e($f['help']) . '</small>' : '') . '</span>' . icon('chevron-down') . '</summary>'
            . '<div class="sect-b">' . render_fields($f['fields'], $v, 'f[' . $key . ']', $errors, 0, $key) . '</div></details>';
    }
    $flush();
    return $html;
}

function field_label(array $f, ?string $for = null): string
{
    $req = !empty($f['required']) ? ' <em class="req" title="Majburiy">*</em>' : '';
    return ($for ? '<label class="lbl" for="' . e($for) . '">' : '<span class="lbl">') . e($f['label']) . $req . ($for ? '</label>' : '</span>');
}

function field_help(array $f): string
{
    return !empty($f['help']) ? '<p class="help">' . e($f['help']) . '</p>' : '';
}

function field_error(array $errors, string $path): string
{
    return isset($errors[$path]) ? '<p class="err">' . e($errors[$path]) . '</p>' : '';
}

function field_id(string $name): string
{
    return 'f_' . trim(preg_replace('/[^A-Za-z0-9_]+/', '_', $name), '_');
}

function render_field(array $f, mixed $value, string $name, array $errors, int $depth, string $path): string
{
    $id = field_id($name);
    $err = field_error($errors, $path);
    $cls = 'field t-' . $f['type'] . ($err ? ' has-err' : '');
    $req = !empty($f['required']) ? ' required' : '';
    switch ($f['type']) {
        case 'text':
        case 'url':
        case 'slug':
            $type = $f['type'] === 'url' ? 'url' : 'text';
            $extra = $f['type'] === 'slug' ? ' data-slug-from="' . e($f['from'] ?? '') . '" pattern="[a-z0-9]+(-[a-z0-9]+)*" spellcheck="false"' : '';
            if (($f['from'] ?? '') === '' && $f['type'] !== 'slug') $extra = '';
            $input = '<input id="' . e($id) . '" type="' . $type . '" name="' . e($name) . '" value="' . e((string)$value) . '"' . $req . $extra . (isset($f['max']) ? ' data-max="' . (int)$f['max'] . '"' : '') . ' data-key="' . e(basename(str_replace(['[', ']'], ['/', ''], $name))) . '"/>';
            return '<div class="' . $cls . '">' . field_label($f, $id) . $input . field_help($f) . $err . '</div>';
        case 'number':
            return '<div class="' . $cls . '">' . field_label($f, $id) . '<input id="' . e($id) . '" type="number" name="' . e($name) . '" value="' . e($value === null ? '' : (string)$value) . '"' . $req . '/>' . field_help($f) . $err . '</div>';
        case 'date':
            return '<div class="' . $cls . '">' . field_label($f, $id) . '<input id="' . e($id) . '" type="date" name="' . e($name) . '" value="' . e((string)($value ?: date('Y-m-d'))) . '"' . $req . '/>' . field_help($f) . $err . '</div>';
        case 'textarea':
            return '<div class="' . $cls . '">' . field_label($f, $id) . '<textarea id="' . e($id) . '" name="' . e($name) . '" rows="3"' . $req . (isset($f['max']) ? ' data-max="' . (int)$f['max'] . '"' : '') . '>' . e((string)$value) . '</textarea>' . field_help($f) . $err . '</div>';
        case 'markdown':
            return '<div class="' . $cls . '">' . field_label($f, $id)
                . '<div class="md-tabs"><button type="button" class="on" data-md="write">Yozish</button><button type="button" data-md="preview">Ko\'rib chiqish</button></div>'
                . '<textarea id="' . e($id) . '" name="' . e($name) . '" rows="22" class="md"' . $req . '>' . e((string)$value) . '</textarea><div class="md-preview prose" hidden></div>'
                . '<p class="help">Formatlash: <code>## Sarlavha</code>, <code>**qalin**</code>, <code>*kursiv*</code>, <code>[havola](https://...)</code>, <code>- ro\'yxat</code>, <code>1. raqamli ro\'yxat</code>, <code>&gt; iqtibos</code>, rasm: <code>![tavsif](/uploads/...)</code>. Rasm qo\'shish uchun tugma:</p>'
                . '<div class="md-img">' . image_widget('', '', 'image', true) . '</div>' . $err . '</div>';
        case 'checkbox':
            return '<div class="' . $cls . '"><label class="check"><input type="hidden" name="' . e($name) . '" value="0"/><input type="checkbox" name="' . e($name) . '" value="1"' . ($value ? ' checked' : '') . '/> ' . e($f['label']) . '</label>' . field_help($f) . $err . '</div>';
        case 'select':
            $opts = '';
            foreach ($f['options'] as $k => $label) $opts .= '<option value="' . e($k) . '"' . ((string)$value === (string)$k ? ' selected' : '') . '>' . e($label) . '</option>';
            return '<div class="' . $cls . '">' . field_label($f, $id) . '<select id="' . e($id) . '" name="' . e($name) . '">' . $opts . '</select>' . field_help($f) . $err . '</div>';
        case 'relation':
            return '<div class="' . $cls . '">' . field_label($f) . field_help($f) . template_picker($name, (string)$value, !empty($f['required'])) . $err . '</div>';
        case 'hero_preview':
            return '<div class="field t-hero-pv">' . field_label($f) . '<div class="hero-pv" data-hero-preview><div class="hpv-media"><img alt="" hidden/><video muted loop playsinline autoplay hidden></video><span class="hpv-shade"></span><b class="hpv-title"></b></div><p class="hpv-src"></p></div></div>';
        case 'image':
        case 'video':
            return '<div class="' . $cls . '">' . field_label($f) . image_widget($name, (string)$value, $f['type']) . field_help($f) . $err . '</div>';
        case 'list':
        case 'images':
        case 'relations':
            return '<div class="' . $cls . '">' . field_label($f) . field_help($f) . list_widget($f, is_array($value) ? $value : [], $name) . $err . '</div>';
        case 'group':
            return '<fieldset class="group"><legend>' . e($f['label']) . '</legend>' . render_fields($f['fields'], is_array($value) ? $value : [], $name, $errors, $depth, $path) . '</fieldset>';
        case 'repeater':
            $ph = '__I' . $depth . '__';
            $items = '';
            foreach (array_values(is_array($value) ? $value : []) as $i => $item) {
                $items .= repeater_item($f, is_array($item) ? $item : [], $name . '[' . $i . ']', $errors, $depth, $path . '.' . $i);
            }
            $tpl = repeater_item($f, [], $name . '[' . $ph . ']', [], $depth, '');
            return '<div class="' . $cls . ' repeater" data-ph="' . e($ph) . '">' . field_label($f) . field_help($f) . $err
                . '<div class="rep-items" data-sortable>' . $items . '</div><template>' . $tpl . '</template>'
                . '<button type="button" class="b ghost add">' . icon('plus') . e(($f['item'] ?? 'Element') . ' qo\'shish') . '</button></div>';
    }
    return '';
}

function grip(): string
{
    return '<span class="grip" title="Sudrab tartibni o\'zgartiring" aria-hidden="true">' . icon('grip-vertical') . '</span>';
}

function item_tools(): string
{
    return '<span class="tools"><button type="button" class="ib up" title="Yuqoriga">' . icon('arrow-up') . '</button><button type="button" class="ib down" title="Pastga">' . icon('arrow-down') . '</button><button type="button" class="ib del" title="O\'chirish">' . icon('trash-2') . '</button></span>';
}

function repeater_item(array $f, array $item, string $name, array $errors, int $depth, string $path): string
{
    $title = (string)($item[$f['title_field'] ?? ''] ?? '');
    return '<div class="rep-item"><div class="rep-h">' . grip() . '<button type="button" class="rep-toggle">' . e($title !== '' ? $title : ($f['item'] ?? 'Element')) . '</button>' . item_tools() . '</div>'
        . '<div class="rep-b" data-title-field="' . e($f['title_field'] ?? '') . '">' . render_fields($f['fields'], $item, $name, $errors, $depth + 1, $path) . '</div></div>';
}

function list_widget(array $f, array $values, string $name): string
{
    $row = function (string $v) use ($f, $name): string {
        $n = $name . '[]';
        $input = match ($f['type']) {
            'images' => image_widget($n, $v, 'image'),
            'relations' => relation_select($n, $v),
            default => !empty($f['multiline'])
                ? '<textarea name="' . e($n) . '" rows="3">' . e($v) . '</textarea>'
                : '<input type="text" name="' . e($n) . '" value="' . e($v) . '"/>',
        };
        return '<div class="li">' . grip() . $input . item_tools() . '</div>';
    };
    $items = implode('', array_map(fn($v) => $row((string)$v), $values));
    $label = $f['type'] === 'images' ? 'Rasm qo\'shish' : (($f['item'] ?? 'Element') . ' qo\'shish');
    if ($f['type'] === 'images') {
        return '<div class="list" data-drop-images><div class="list-items grid" data-sortable>' . $items . '</div><template>' . $row('') . '</template>'
            . '<label class="dropzone small" tabindex="0">' . icon('images') . '<span><b>Rasmlarni shu yerga tashlang</b> yoki bosib tanlang. Bir nechtasini birdaniga tanlash mumkin.</span>'
            . '<input type="file" accept="image/webp,image/jpeg,image/png,image/gif,image/avif" multiple hidden/></label><div class="dz-progress"></div></div>';
    }
    return '<div class="list"><div class="list-items" data-sortable>' . $items . '</div><template>' . $row('') . '</template>'
        . '<button type="button" class="b ghost add">' . icon('plus') . e($label) . '</button></div>';
}

/** Image or video picker: hidden input with the path, preview, upload and remove buttons */
function image_widget(string $name, string $value, string $kind, bool $insertOnly = false): string
{
    $accept = $kind === 'video' ? 'video/mp4,video/webm' : 'image/webp,image/jpeg,image/png,image/gif,image/avif';
    $preview = $kind === 'video'
        ? '<video src="' . e($value) . '" muted playsinline preload="metadata"' . ($value ? '' : ' hidden') . '></video>'
        : '<img src="' . e($value) . '" alt=""' . ($value ? '' : ' hidden') . '/>';
    return '<div class="media' . ($insertOnly ? ' insert' : '') . '" data-kind="' . e($kind) . '">'
        . ($insertOnly ? '' : '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '"/><div class="pv">' . $preview . '<span class="empty"' . ($value ? ' hidden' : '') . '>' . icon($kind === 'video' ? 'video' : 'image') . '</span></div>')
        . '<div class="media-b"><label class="b ghost sm">' . icon('upload') . ($insertOnly ? 'Rasm yuklab, matnga qo\'shish' : 'Yuklash') . '<input type="file" accept="' . e($accept) . '" hidden/></label>'
        . ($insertOnly ? '' : '<button type="button" class="b ghost sm clear">' . icon('x') . 'Olib tashlash</button><small class="path">' . e($value) . '</small>') . '<span class="up-state"></span></div></div>';
}

/**
 * Visual template picker: the chosen template as a card, a searchable grid of all templates.
 * Tiles carry the template's first image (used by the hero preview).
 */
function template_picker(string $name, string $value, bool $required): string
{
    $tiles = '';
    $cur = null;
    foreach (templates(true) as $t) {
        $img = (string)($t['images'][0] ?? '');
        if ($t['slug'] === $value) $cur = $t;
        $tiles .= '<button type="button" class="tp-tile' . ($t['slug'] === $value ? ' on' : '') . '" data-slug="' . e($t['slug']) . '" data-name="' . e($t['name']) . '" data-img="' . e($img) . '" data-q="' . e(mb_strtolower($t['name'] . ' ' . ($t['author'] ?? '') . ' ' . ($t['cat'] ?? ''))) . '">'
            . '<span class="tp-img">' . ($img ? '<img src="' . e($img) . '" alt="" loading="lazy"/>' : icon('image')) . '</span>'
            . '<span class="tp-t"><b>' . e($t['name']) . '</b><small>' . e(trim(($t['author'] ?? '') . ($t['published'] ? '' : ' · yashirin'), ' ·')) . '</small></span></button>';
    }
    $curImg = (string)($cur['images'][0] ?? '');
    return '<div class="tpick" data-tpick>'
        . '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '"' . ($required ? ' data-required' : '') . '/>'
        . '<button type="button" class="tp-cur" aria-expanded="false"><span class="tp-img">' . ($curImg ? '<img src="' . e($curImg) . '" alt=""/>' : icon('layout-grid')) . '</span>'
        . '<span class="tp-t"><b>' . e($cur['name'] ?? 'Template tanlanmagan') . '</b><small>' . ($cur ? e(($cur['author'] ?? '') ?: 'Template') : 'Bosib tanlang') . '</small></span><span class="b ghost sm">' . icon('repeat') . 'O\'zgartirish</span></button>'
        . '<div class="tp-panel" hidden><input type="search" class="tp-q" placeholder="Nomi, muallifi yoki toifasi bo\'yicha qidirish…"/><div class="tp-grid">' . $tiles . '</div><p class="tp-none" hidden>Hech narsa topilmadi.</p></div></div>';
}

function relation_select(string $name, string $value, ?string $id = null): string
{
    $opts = '<option value="">— tanlang —</option>';
    foreach (templates(true) as $t) {
        $opts .= '<option value="' . e($t['slug']) . '"' . ($t['slug'] === $value ? ' selected' : '') . '>' . e($t['name'] . ($t['published'] ? '' : ' (yashirin)')) . '</option>';
    }
    return '<select' . ($id ? ' id="' . e($id) . '"' : '') . ' name="' . e($name) . '">' . $opts . '</select>';
}

/* ---------------- Normalising and validation ---------------- */

function normalize(array $schema, array $input, array &$errors, string $path = ''): array
{
    $out = [];
    foreach ($schema as $key => $f) {
        $p = $path === '' ? (string)$key : $path . '.' . $key;
        $out[$key] = normalize_field($f, $input[$key] ?? null, $errors, $p);
    }
    return $out;
}

function str_in(mixed $v, int $max = 20000): string
{
    if (is_array($v)) return '';
    $s = str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ''], (string)$v);
    return mb_substr(trim($s), 0, $max);
}

function normalize_field(array $f, mixed $v, array &$errors, string $p): mixed
{
    $required = !empty($f['required']);
    $fail = function (string $msg) use (&$errors, $p) { $errors[$p] ??= $msg; };
    switch ($f['type']) {
        case 'text':
        case 'textarea':
            $s = str_in($v, $f['type'] === 'text' ? 500 : 5000);
            if ($required && $s === '') $fail('Bu maydonni to\'ldiring.');
            return $s;
        case 'markdown':
            $s = str_in($v, 200000);
            if ($required && $s === '') $fail('Matn bo\'sh bo\'lmasin.');
            return $s === '' ? '' : $s . "\n";
        case 'slug':
            $s = strtolower(str_in($v, 120));
            if ($s === '') $fail('Manzilni kiriting.');
            elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $s)) $fail('Faqat kichik lotin harflari, raqamlar va "-" ishlating.');
            return $s;
        case 'url':
            $s = str_in($v, 500);
            if ($s === '') { if ($required) $fail('Havolani kiriting.'); return ''; }
            if (!preg_match('#^(https?://[^\s]+|mailto:[^\s]+|/[^\s]*)$#i', $s)) $fail('To\'liq havola kiriting, masalan https://...');
            return $s;
        case 'number':
            $s = str_in($v, 20);
            if ($s === '') { if ($required) $fail('Sonni kiriting.'); return $required ? (int)($f['default'] ?? 0) : null; }
            if (!preg_match('/^-?\d+$/', $s)) { $fail('Butun son kiriting.'); return null; }
            return (int)$s;
        case 'checkbox':
            return is_array($v) ? in_array('1', $v, true) : $v === '1';
        case 'select':
            $s = str_in($v, 100);
            return array_key_exists($s, $f['options']) ? $s : (string)($f['default'] ?? array_key_first($f['options']));
        case 'date':
            $s = str_in($v, 10);
            $d = DateTime::createFromFormat('Y-m-d', $s);
            if (!$d || $d->format('Y-m-d') !== $s) { $fail('Sanani tanlang.'); return date('Y-m-d'); }
            return $s;
        case 'image':
        case 'video':
            $s = str_in($v, 500);
            if ($s !== '' && (!preg_match(ASSET_PATH, $s) || str_contains($s, '..'))) { $fail('Fayl noto\'g\'ri.'); return ''; }
            if ($required && $s === '') $fail($f['type'] === 'video' ? 'Video yuklang.' : 'Rasm yuklang.');
            return $s;
        case 'hero_preview':
            return null;
        case 'relation':
            $s = str_in($v, 120);
            if ($s !== '' && !template_by_slug($s, true)) $s = '';
            if ($required && $s === '') $fail('Template\'ni tanlang.');
            return $s;
        case 'list':
        case 'images':
        case 'relations':
            $items = [];
            foreach (is_array($v) ? $v : [] as $item) {
                $s = str_in($item, 5000);
                if ($s === '') continue;
                if ($f['type'] === 'images' && (!preg_match(ASSET_PATH, $s) || str_contains($s, '..'))) continue;
                if ($f['type'] === 'relations' && !template_by_slug($s, true)) continue;
                $items[] = $s;
            }
            if ($required && !$items) $fail($f['type'] === 'images' ? 'Kamida bitta rasm yuklang.' : 'Kamida bitta element qo\'shing.');
            return $items;
        case 'group':
            return normalize($f['fields'], is_array($v) ? $v : [], $errors, $p);
        case 'repeater':
            $items = [];
            $i = 0;
            foreach (is_array($v) ? $v : [] as $item) {
                if (!is_array($item)) continue;
                $items[] = normalize($f['fields'], $item, $errors, $p . '.' . $i++);
            }
            if ($required && !$items) $fail('Kamida bitta element qo\'shing.');
            return $items;
    }
    return null;
}
