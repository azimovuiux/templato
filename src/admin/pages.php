<?php
/**
 * Page editors (Bosh sahifa, Launch sahifasi, Sozlamalar) split into sections.
 * The overview lists the page's sections in the order they appear on the site;
 * each section opens on its own with only its fields and a picture of that part of the site.
 * The stored data keeps its shape: a section saves only its own keys into the page document.
 */
declare(strict_types=1);

/** Section map for each editable page */
function page_defs(): array
{
    return [
        'home' => [
            'title' => 'Bosh sahifa', 'base' => '/admin/pages/home', 'view' => '/', 'perm' => 'content', 'schema' => 'schema_home',
            'intro' => 'Bo\'limlar saytdagi tartibda. Bittasini bosing: faqat o\'sha qism ochiladi.',
            'sections' => [
                'hero' => ['title' => 'Hero', 'where' => 'Birinchi ekran: katta sarlavha, rasm yoki video, "Featured template" tugmasi.', 'icon' => 'image',
                    'pick' => ['hero.line1', 'hero.line2', 'hero.sup', 'hero.lead', 'hero.note', 'hero.featured', 'hero.image', 'hero.video', 'hero.preview']],
                'cards' => ['title' => 'Hero kartalari', 'where' => 'Hero pastidagi kartalar: chapda template soni va Launch kartasi, o\'ngda almashib turadigan "New templates".', 'icon' => 'layout-dashboard',
                    'pick' => ['hero.newTemplates', 'hero.thumbs', 'hero.launchImage', 'hero.launchValue', 'hero.launchLabel'], 'preview' => ['/', '.hero']],
                'marquee' => ['title' => 'Template nomlari lentasi', 'where' => 'Hero ostida aylanib turadigan nomlar.', 'icon' => 'arrow-right',
                    'auto' => 'Saytda ko\'rsatilgan barcha template nomlaridan avtomatik tuziladi.', 'link' => ['/admin/templates', 'Template\'lar']],
                'latest' => ['title' => 'Latest templates', 'where' => '"Latest templates" ro\'yxati, hero\'dan keyin.', 'icon' => 'layout-template',
                    'pick' => ['featured'], 'preview' => ['/', '#work']],
                'manifesto' => ['title' => 'Manifest', 'where' => 'Scroll qilinganda so\'zlari birma-bir yonadigan katta matn.', 'icon' => 'file-text',
                    'pick' => ['manifesto'], 'preview' => ['/', '.mani']],
                'bento' => ['title' => 'Bento plitkalari', 'where' => 'Rasm, raqamlar va imkoniyatlar plitkalari.', 'icon' => 'layout-grid',
                    'pick' => ['bento'], 'preview' => ['/', '.bento']],
                'services' => ['title' => 'Xizmatlar', 'where' => 'Ochiladigan xizmatlar ro\'yxati.', 'icon' => 'sparkles',
                    'pick' => ['services'], 'preview' => ['/', '#services']],
                'articles' => ['title' => 'Latest articles', 'where' => 'Sahifa oxiridagi maqolalar.', 'icon' => 'file-text',
                    'auto' => 'Oxirgi 3 ta chiqarilgan maqola avtomatik ko\'rsatiladi.', 'link' => ['/admin/articles', 'Maqolalar']],
                'seo' => ['title' => 'Google\'dagi ko\'rinishi', 'where' => 'Bosh sahifaning qidiruvdagi sarlavhasi va tavsifi.', 'icon' => 'search',
                    'auto' => 'Sozlamalar va SEO bo\'limida turadi.', 'link' => ['/admin/settings/seo', 'SEO sozlamalari'], 'perm' => 'settings'],
            ],
        ],
        'launch' => [
            'title' => 'Launch sahifasi', 'base' => '/admin/pages/launch', 'view' => '/launch', 'perm' => 'content', 'schema' => 'schema_launch',
            'intro' => 'Bo\'limlar saytdagi tartibda. Bittasini bosing: faqat o\'sha qism ochiladi.',
            'sections' => [
                'intro' => ['title' => 'Kirish', 'where' => 'Sahifa tepasidagi "Launch in 1 day" ostidagi matn.', 'icon' => 'rocket',
                    'pick' => ['lead'], 'preview' => ['/launch', '.phero']],
                'steps' => ['title' => 'Qadamlar', 'where' => 'Ishning bosqichlari, chiziq bo\'ylab.', 'icon' => 'arrow-down',
                    'pick' => ['stepsTitle', 'stepsText', 'steps'], 'preview' => ['/launch', '.tl-wrap']],
                'faq' => ['title' => 'Savol-javoblar', 'where' => 'Ochiladigan savollar. Google\'da FAQ sifatida ham chiqishi mumkin.', 'icon' => 'message-circle',
                    'pick' => ['faqTitle', 'faqIntro', 'faq'], 'preview' => ['/launch', '.faq-wrap']],
                'cta' => ['title' => 'Pastki banner', 'where' => 'Sahifa oxiridagi "Start your launch" banneri.', 'icon' => 'send',
                    'pick' => ['ctaTitle', 'ctaText'], 'preview' => ['/launch', '.band-cta']],
                'seo' => ['title' => 'Google\'dagi ko\'rinishi', 'where' => 'Qidiruvdagi sarlavha, tavsif va ulashish rasmi.', 'icon' => 'search',
                    'pick' => ['seo']],
            ],
        ],
        'settings' => [
            'title' => 'Sozlamalar va SEO', 'base' => '/admin/settings', 'view' => '/contact', 'perm' => 'settings', 'schema' => 'schema_settings',
            'intro' => 'Butun saytga tegishli sozlamalar. Bittasini bosing: faqat o\'sha qism ochiladi.',
            'sections' => [
                'site' => ['title' => 'Sayt ma\'lumotlari', 'where' => 'Sayt tavsifi, kontakt email va Framer profili havolasi.', 'icon' => 'settings',
                    'pick' => ['description', 'email', 'framerProfile']],
                'social' => ['title' => 'Ijtimoiy tarmoqlar', 'where' => 'Footer\'dagi havolalar, har bir sahifa pastida.', 'icon' => 'globe',
                    'pick' => ['social'], 'preview' => ['/contact', '#foot']],
                'contact' => ['title' => 'Kontakt sahifasi', 'where' => 'Kirish matni, forma mavzulari va "What happens next".', 'icon' => 'mail',
                    'pick' => ['contactLead', 'contactTopics', 'contactSteps'], 'preview' => ['/contact', '.phero']],
                'seo' => ['title' => 'SEO', 'where' => 'Sahifalarning Google\'dagi sarlavha va tavsiflari, standart ulashish rasmi.', 'icon' => 'search',
                    'pick' => ['seo']],
            ],
        ],
    ];
}

/** Builds the schema of one section: whole top-level keys or single fields of a group ("hero.line1") */
function section_schema(array $schema, array $pick): array
{
    $sub = [];
    foreach ($pick as $path) {
        [$k, $field] = array_pad(explode('.', $path, 2), 2, null);
        if ($field === null) { $sub[$k] = $schema[$k]; continue; }
        $sub[$k] ??= ['fields' => []] + $schema[$k];
        if (!isset($sub[$k]['_partial'])) { $sub[$k]['fields'] = []; $sub[$k]['_partial'] = true; }
        $sub[$k]['fields'][$field] = $schema[$k]['fields'][$field];
    }
    return $sub;
}

/* ---------------- Overview ---------------- */

function admin_page_overview(string $page): never
{
    $def = page_defs()[$page];
    $values = page_data($page);
    $saved = (string)($_GET['saved'] ?? '');
    $rows = '';
    foreach ($def['sections'] as $key => $s) {
        if (!empty($s['perm']) && !can($s['perm'])) continue;
        $thumb = section_thumb($page, $key, $values);
        $pic = '<span class="sec-pic">' . ($thumb ? '<img src="' . e($thumb) . '" alt="" loading="lazy"/>' : icon($s['icon'])) . '</span>';
        $text = '<span class="sec-t"><b>' . e($s['title']) . '</b><small>' . e($s['where']) . '</small>';
        if (!empty($s['auto'])) {
            $rows .= '<a class="sec-row auto" href="' . e($s['link'][0]) . '">' . $pic . $text . '<em>' . e($s['auto']) . '</em></span>'
                . '<span class="sec-go muted">' . e($s['link'][1]) . icon('chevron-right') . '</span></a>';
            continue;
        }
        $summary = section_summary($page, $key, $values);
        $rows .= '<a class="sec-row' . ($saved === $key ? ' just' : '') . '" href="' . e($def['base'] . '/' . $key) . '">' . $pic . $text
            . ($summary !== '' ? '<em>' . e($summary) . '</em>' : '') . '</span><span class="sec-go"><span class="b ghost sm">' . icon('pencil') . 'Tahrirlash</span></span></a>';
    }
    $actions = '<a class="b ghost" href="' . e($def['view']) . '" target="_blank" rel="noopener">' . icon('eye') . 'Saytda ko\'rish</a>';
    $body = page_head($def['title'], $actions, e($def['intro'])) . '<div class="sec-list">' . $rows . '</div>';
    send_admin(admin_page($def['title'], $body));
}

/** Short "what is there now" line for a section card */
function section_summary(string $page, string $key, array $v): string
{
    $cut = fn($s, $n = 90) => mb_strimwidth(trim(preg_replace('/\s+/', ' ', (string)$s)), 0, $n, '…');
    $count = fn($a, $one) => is_array($a) && $a ? count($a) . ' ta ' . $one : 'Bo\'sh';
    $tpl = fn($slug) => $slug ? (template_by_slug((string)$slug, true)['name'] ?? '') : '';
    $h = $v['hero'] ?? [];
    return match ("$page.$key") {
        'home.hero' => trim(($h['line1'] ?? '') . ' ' . ($h['line2'] ?? '')) . ' · '
            . (!empty($h['video']) ? 'o\'z videongiz' : (!empty($h['image']) ? 'o\'z rasmingiz' : ($tpl($h['featured'] ?? '') ? $tpl($h['featured']) . ' template rasmi' : 'rasm yo\'q'))),
        'home.cards' => 'New templates: ' . (is_array($h['newTemplates'] ?? null) && $h['newTemplates'] ? implode(', ', array_filter(array_map($tpl, $h['newTemplates']))) : 'avtomatik, oxirgi 4 ta') . ' · Launch: ' . trim(($h['launchValue'] ?? '') . ' ' . ($h['launchLabel'] ?? '')),
        'home.latest' => is_array($v['featured'] ?? null) && $v['featured']
            ? count($v['featured']) . ' ta: ' . $cut(implode(', ', array_filter(array_map($tpl, $v['featured']))), 80) : 'Bo\'sh',
        'home.manifesto' => $cut($v['manifesto']['text'] ?? ''),
        'home.bento' => $cut($v['bento']['title'] ?? '') . ' · ' . $count($v['bento']['features'] ?? [], 'imkoniyat'),
        'home.services' => $count($v['services']['items'] ?? [], 'xizmat') . ($v['services']['items'] ?? [] ? ': ' . $cut(implode(', ', array_column($v['services']['items'], 'title')), 70) : ''),
        'launch.intro' => $cut($v['lead'] ?? ''),
        'launch.steps' => $count($v['steps'] ?? [], 'qadam'),
        'launch.faq' => $count($v['faq'] ?? [], 'savol'),
        'launch.cta' => $cut($v['ctaTitle'] ?? ''),
        'launch.seo' => ($v['seo']['title'] ?? '') !== '' ? $cut($v['seo']['title']) : 'Avtomatik (bo\'sh maydonlar sahifa matnidan olinadi)',
        'settings.site' => (string)($v['email'] ?? ''),
        'settings.social' => is_array($v['social'] ?? null) && $v['social'] ? implode(', ', array_column($v['social'], 'label')) : 'Bo\'sh',
        'settings.contact' => $count($v['contactTopics'] ?? [], 'mavzu') . ' · ' . $count($v['contactSteps'] ?? [], 'qadam'),
        'settings.seo' => count(array_filter(array_diff_key($v['seo'] ?? [], ['ogImage' => 1]), fn($x) => trim((string)$x) !== '')) . ' / 8 maydon to\'ldirilgan',
        default => '',
    };
}

/** Small picture for a section card, taken from that section's own content */
function section_thumb(string $page, string $key, array $v): ?string
{
    $h = $v['hero'] ?? [];
    $tplImg = fn($slug) => $slug ? ((template_by_slug((string)$slug, true)['images'][0] ?? null) ?: null) : null;
    return match ("$page.$key") {
        'home.hero' => ($h['image'] ?? '') ?: $tplImg($h['featured'] ?? ''),
        'home.cards' => $tplImg($h['newTemplates'][0] ?? ''),
        'home.latest' => $tplImg($v['featured'][0] ?? ''),
        'home.bento' => ($v['bento']['image'] ?? '') ?: null,
        'home.services' => ($v['services']['items'][0]['pics'][0] ?? '') ?: null,
        'launch.seo' => ($v['seo']['image'] ?? '') ?: null,
        'settings.seo' => ($v['seo']['ogImage'] ?? '') ?: null,
        default => null,
    };
}

/* ---------------- One section ---------------- */

function admin_page_section(string $page, string $key): never
{
    $def = page_defs()[$page];
    $s = $def['sections'][$key] ?? null;
    if (!$s || !empty($s['auto'])) redirect($def['base']);
    $schema = ($def['schema'])();
    $sub = section_schema($schema, $s['pick']);
    $values = page_data($page);
    $errors = [];
    if (is_post()) {
        $norm = normalize($sub, (array)($_POST['f'] ?? []), $errors);
        if (!$errors) {
            foreach ($sub as $k => $f) {
                $values[$k] = ($f['type'] === 'group' && !empty($f['_partial']))
                    ? array_merge(is_array($values[$k] ?? null) ? $values[$k] : [], $norm[$k])
                    : $norm[$k];
            }
            unset($values['hero']['preview']);
            db()->prepare('REPLACE INTO pages (name, data) VALUES (?, ?)')->execute([$page, json_enc($values)]);
            page_data($page, $values);
            log_activity('page_save', $def['title'] . ': ' . $s['title']);
            flash($s['title'] . ' saqlandi.');
            redirect($def['base'] . '?saved=' . rawurlencode($key));
        }
        // Keep what was typed so nothing is lost on a validation error
        foreach ($sub as $k => $f) {
            $values[$k] = ($f['type'] === 'group' && !empty($f['_partial'])) ? array_merge($values[$k] ?? [], $norm[$k] ?? []) : ($norm[$k] ?? null);
        }
    }

    // Fields of this section only; groups are flattened so the page shows one plain form
    $fields = '';
    foreach ($sub as $k => $f) {
        if ($f['type'] === 'group') {
            if (empty($f['_partial']) && !empty($f['help'])) $fields .= '<p class="help sect-help">' . e($f['help']) . '</p>';
            $fields .= render_fields($f['fields'], is_array($values[$k] ?? null) ? $values[$k] : [], 'f[' . $k . ']', $errors, 0, $k);
        } else {
            $fields .= render_fields([$k => $f], $values, 'f', $errors);
        }
    }

    // Where am I: back link, the page's sections as a row, the section title and its place on the site
    $steps = '';
    foreach ($def['sections'] as $k => $x) {
        if (!empty($x['auto'])) continue;
        $steps .= '<a href="' . e($def['base'] . '/' . $k) . '"' . ($k === $key ? ' class="on" aria-current="page"' : '') . '>' . e($x['title']) . '</a>';
    }
    $top = '<a class="back" href="' . e($def['base']) . '">' . icon('arrow-left') . e($def['title']) . '</a>'
        . '<nav class="sec-steps" aria-label="' . e($def['title']) . ' bo\'limlari">' . $steps . '</nav>';
    $viewUrl = $s['preview'][0] ?? $def['view'];
    $actions = '<a class="b ghost" href="' . e($viewUrl) . '" target="_blank" rel="noopener">' . icon('eye') . 'Saytda ko\'rish</a><button class="b primary" type="submit" form="edit">' . icon('check') . 'Saqlash</button>';
    $errBox = $errors ? '<div class="alert err">' . icon('circle-alert') . 'Ba\'zi maydonlarda xato bor. Qizil bilan belgilangan joylarni to\'g\'rilang.</div>' : '';

    $preview = '';
    if (!empty($s['preview'])) {
        [$url, $sel] = $s['preview'];
        $preview = '<aside class="site-pv"><div class="site-pv-h"><b>Saytda shu joy</b><a href="' . e($url) . '" target="_blank" rel="noopener">' . icon('external-link') . 'Ochish</a></div>'
            . '<div class="site-pv-f" data-site-preview="' . e($sel) . '"><iframe src="' . e($url) . '" title="Saytdagi ko\'rinishi" tabindex="-1" loading="lazy"></iframe></div>'
            . '<p class="help">Saqlangan holat ko\'rsatiladi. Saqlaganingizdan keyin yangilanadi.</p></aside>';
    }
    $form = '<form id="edit" class="edit" method="post" novalidate>' . csrf_field()
        . '<div class="sec-edit' . ($preview ? ' has-pv' : '') . '"><section class="card form-card">' . $fields . '</section>' . $preview . '</div>'
        . '<div class="bar"><span class="bar-note">Ctrl + S bilan ham saqlash mumkin</span><a class="b ghost" href="' . e($def['base']) . '">Bekor qilish</a><button class="b primary" type="submit">' . icon('check') . 'Saqlash</button></div></form>';
    $title = $s['title'] . ' · ' . $def['title'];
    send_admin(admin_page($title, $top . page_head($s['title'], $actions, e($s['where'])) . $errBox . $form), $errors ? 422 : 200);
}
