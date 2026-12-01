<?php
/**
 * Public site pages. Each function returns [html, meta] for views/site/layout.php.
 * Markup is a one-to-one port of the original React pages and components.
 */
declare(strict_types=1);

require_once __DIR__ . '/parts.php';

function delay_d(string $s): array { return ['--d' => $s]; }

/** schema.org BreadcrumbList from [[name, path], ...] */
function breadcrumb_ld(array $items): array
{
    $list = [];
    foreach (array_values($items) as $i => [$name, $path]) {
        $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => site_url($path)];
    }
    return ['@type' => 'BreadcrumbList', 'itemListElement' => $list];
}

/** Page SEO texts from Sozlamalar -> SEO, with defaults */
function seo_text(string $key, string $default): string
{
    $v = trim((string)(settings()['seo'][$key] ?? ''));
    return $v !== '' ? $v : $default;
}

function abs_url(string $u): string
{
    return str_starts_with($u, 'http') ? $u : site_url($u);
}
function delay_dl(string $s): array { return ['--dl' => $s]; }

/* ---------- Home ---------- */

function page_home(): array
{
    $home = page_data('home');
    $all = templates();
    $bySlug = fn(?string $s) => $s ? template_by_slug($s) : null;
    $first = $all[0] ?? null;
    $featuredTpl = $bySlug($home['hero']['featured'] ?? null) ?? $first;
    // "New templates" card: the chosen ones, or the 4 most recently added
    $newest = array_values(array_filter(array_map($bySlug, (array)($home['hero']['newTemplates'] ?? []))));
    if ($newest) $newest = array_slice($newest, 0, 6);
    else { $newest = $all; usort($newest, fn($a, $b) => $b['id'] <=> $a['id']); $newest = array_slice($newest, 0, 4); }
    $grid = array_values(array_filter(array_map($bySlug, $home['featured'] ?? [])));
    $arts = array_slice(articles(), 0, 3);

    $html = hero_html($home['hero'] ?? [], count($all), $featuredTpl, $newest)
        . marquee_html($all)
        . '<div class="wrap">';

    // Latest templates come right after the hero
    $html .= '<section class="work" id="work"><div class="work-h"><h2 class="h rv">Latest templates</h2>'
        . btn('View all templates', ['href' => '/templates', 'variant' => 'line', 'class' => 'rv', 'style' => delay_dl('.1s')])
        . '</div><div class="grid">';
    foreach ($grid as $i => $t) $html .= template_card($t, 'clip', delay_dl(($i % 2) * 0.14 . 's'));
    $html .= '</div></section>';

    $html .= manifesto_html($home['manifesto'] ?? [])
        . bento_html($home['bento'] ?? [], count($all))
        . services_html($home['services'] ?? []);

    if ($arts) {
        $html .= '<section class="sec" id="articles"><div class="sec-h"><h2 class="h rv">Latest articles</h2>'
            . btn('All articles', ['href' => '/articles', 'variant' => 'line', 'class' => 'rv', 'style' => delay_dl('.1s')])
            . '</div><div class="agrid">' . implode('', array_map('article_card', $arts)) . '</div></section>';
    }
    $html .= '</div>';
    $seo = settings()['seo'] ?? [];
    return [$html, [
        'canonical' => '/',
        'fullTitle' => trim((string)($seo['homeTitle'] ?? '')) ?: null,
        'description' => trim((string)($seo['homeDescription'] ?? '')) ?: null,
        'preload' => hero_media($home['hero'] ?? [], $featuredTpl)[0] ?: null,
        'jsonld' => [[
            '@type' => 'ItemList', 'name' => 'Latest Framer templates',
            'itemListElement' => array_map(fn($t, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => site_url('/templates/' . $t['slug']), 'name' => $t['name']], $grid, array_keys($grid)),
        ]],
    ]];
}

/**
 * What the hero shows: an uploaded video (over the uploaded image or the template's image),
 * else an uploaded image, else the chosen template's first image. Returns [image, video].
 */
function hero_media(array $h, ?array $featured): array
{
    $img = (string)($h['image'] ?? '') ?: (string)($featured['images'][0] ?? '');
    return [$img, (string)($h['video'] ?? '')];
}

function hero_html(array $h, int $count, ?array $featured, array $newest): string
{
    [$img, $video] = hero_media($h, $featured);
    $html = '<div class="hero-wrap"><section class="hero' . ($img ? ' media' : '') . '" id="top"><div class="hero-fig">';
    if ($img) {
        $html .= '<div class="ph"><img decoding="async" src="' . e($img) . '" alt="' . e(($featured['name'] ?? 'Templato') . ' — premium Framer template') . '" fetchpriority="high"/>'
            . ($video ? '<video class="ph-v" muted loop playsinline preload="none" data-src="' . e($video) . '" aria-hidden="true"></video>' : '') . '</div>';
    }
    if ($featured) {
        $html .= '<a class="feat glass-d fade" style="--d:1.2s" href="/templates/' . e($featured['slug']) . '">' . logo_badge()
            . '<span><small>Featured template</small><b>' . e($featured['name']) . '</b></span><i><b>' . icon('arrow-up-right') . '</b><b aria-hidden="true">' . icon('arrow-up-right') . '</b></i></a>';
    }
    $html .= '</div><div class="hero-in">' . top_bar('home') . '<div class="title">'
        . title_html([$h['line1'] ?? '', $h['line2'] ?? ''], ($h['sup'] ?? '') ?: null)
        . '<p class="lead fade" style="--d:.8s">' . e($h['lead'] ?? '') . '</p>'
        . btn('Browse templates', ['href' => '#work', 'class' => 'fade', 'style' => delay_d('.9s')]) . '</div>';
    if (!empty($h['note'])) $html .= '<p class="mid-r fade" style="--d:1s">' . e($h['note']) . '</p>';
    $thumbs = implode('', array_map(fn($p) => '<img decoding="async" src="' . e($p) . '" alt=""/>', $h['thumbs'] ?? []));
    $html .= '<div class="stat glass-l fade" style="--d:1.05s"><div class="stat-a"><b>' . $count . '</b><small>Templates live on the Framer Marketplace</small><div class="thumbs">' . $thumbs . '</div>'
        . '<a class="roll-h" href="/templates"><span class="roll"><span>Explore all</span><span aria-hidden="true">Explore all</span></span></a></div>'
        . '<div class="stat-b"><img decoding="async" src="' . e($h['launchImage'] ?? '') . '" alt=""/><div><b>' . e($h['launchValue'] ?? '') . '</b><small>' . e($h['launchLabel'] ?? '') . '</small></div></div></div>';
    if ($newest) {
        // Cards stacked in one place; site.js shows them one after another
        $items = '';
        $dots = '';
        foreach ($newest as $i => $t) {
            $items .= '<a class="new-it' . ($i === 0 ? ' on' : '') . '" href="/templates/' . e($t['slug']) . '"' . ($i ? ' tabindex="-1" aria-hidden="true"' : '') . '><div class="new-h"><div><small>New templates</small><b>' . e($t['name']) . '</b></div>'
                . ($t['agent'] ? '<span class="tag">Agent template</span>' : '') . '</div><div class="new-img"><img decoding="async"' . ($i ? ' loading="lazy"' : '') . ' src="' . e($t['images'][0] ?? '') . '" alt="' . e($t['name'] . ' template preview') . '"/><span class="round glass-d">' . icon('arrow-up-right') . '</span></div></a>';
            $dots .= '<button type="button"' . ($i === 0 ? ' class="on" aria-current="true"' : '') . ' aria-label="' . e($t['name']) . '"><i></i></button>';
        }
        $html .= '<div class="new glass-l fade" style="--d:1.15s" data-new-rotate><div class="new-stack">' . $items . '</div>'
            . (count($newest) > 1 ? '<div class="new-dots" role="group" aria-label="New templates">' . $dots . '</div>' : '') . '</div>';
    }
    return $html . '</div></section></div>';
}

/** Slow, endless row of template names. Pauses on hover. */
function marquee_html(array $templates): string
{
    $row = function (bool $hidden) use ($templates): string {
        $out = '<div class="strip-t"' . ($hidden ? ' aria-hidden="true"' : '') . '>';
        foreach ($templates as $t) {
            $out .= '<span style="display:contents"><a href="/templates/' . e($t['slug']) . '"' . ($hidden ? ' tabindex="-1"' : '') . '>' . e($t['name']) . '</a>' . logo_mark() . '</span>';
        }
        return $out . '</div>';
    };
    return '<div class="strip" aria-label="Our templates">' . $row(false) . $row(true) . '</div>';
}

/** Statement whose words light up one by one as you scroll */
function manifesto_html(array $m): string
{
    $words = preg_split('/\s+/', trim($m['text'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
    $html = '<section class="mani"><p class="big">' . implode('', array_map(fn($w) => '<span>' . e($w) . ' </span>', $words)) . '</p>';
    if (!empty($m['sub']) || !empty($m['subMuted'])) {
        $html .= '<p class="sub rv">' . e($m['sub'] ?? '') . ' ' . (!empty($m['subMuted']) ? '<em>' . e($m['subMuted']) . '</em>' : '') . '</p>';
    }
    return $html . '</section>';
}

const FEATURE_ICONS = ['database' => 'database', 'phone' => 'smartphone', 'search' => 'search', 'sparkles' => 'sparkles', 'layout' => 'layout-template', 'globe' => 'globe'];

function bento_html(array $b, int $count): string
{
    $avs = implode('', array_map(fn($p) => '<img decoding="async" loading="lazy" src="' . e($p) . '" alt=""/>', $b['avatars'] ?? []));
    $feats = '';
    foreach ($b['features'] ?? [] as $f) {
        $feats .= '<div class="feat-i">' . icon(FEATURE_ICONS[$f['icon'] ?? ''] ?? 'sparkles') . '<b>' . e($f['title'] ?? '') . '</b><span>' . e($f['text'] ?? '') . '</span></div>';
    }
    return '<section class="bento">'
        . '<div class="bt a rv"><span class="gl a">' . logo_mark() . '</span><h2>' . e($b['title'] ?? '') . '</h2><div><p>' . e($b['text'] ?? '') . '</p>' . btn('Browse templates', ['href' => '/templates', 'variant' => 'light']) . '</div></div>'
        . '<div class="bt b rv" style="--dl:.08s"><div class="avs">' . $avs . '</div><div class="row"><span class="num">' . $count . '</span><small style="text-align:right">Templates<br/>on Framer</small></div></div>'
        . '<div class="bt c rv" style="--dl:.16s"><span class="trophy">' . icon('trophy') . e($b['highlightLabel'] ?? '') . '</span><div><span class="num">' . e($b['highlightValue'] ?? '') . '</span><p style="margin-top:10px">' . e($b['highlightText'] ?? '') . '</p></div></div>'
        . '<div class="bt d rv" style="--dl:.12s"><img decoding="async" loading="lazy" src="' . e($b['image'] ?? '') . '" alt=""/></div>'
        . '<div class="bt e rv" style="--dl:.2s"><span class="trophy">' . icon('rocket') . 'Launch service</span><div><span class="num">' . e($b['launchValue'] ?? '') . '</span><p style="margin-top:10px">' . e($b['launchText'] ?? '') . '</p></div></div>'
        . '<div class="bt f rv" style="--dl:.1s"><div class="f-head"><h3>' . e($b['featuresTitle'] ?? '') . '</h3></div><div class="feats">' . $feats . '</div></div>'
        . '</section>';
}

function services_html(array $s): string
{
    $title = implode('', array_map(fn($l, $i) => '<span>' . ($i > 0 ? '<br/>' : '') . e($l) . '</span>', explode("\n", $s['title'] ?? ''), array_keys(explode("\n", $s['title'] ?? ''))));
    $cats = implode('', array_map(fn($c) => '<a href="/templates">' . e($c) . '</a>', $s['categories'] ?? []));
    $items = '';
    foreach (array_values($s['items'] ?? []) as $i => $it) {
        $open = $i === 0;
        $pics = implode('', array_map(fn($p) => '<div><img decoding="async" loading="lazy" src="' . e($p) . '" alt=""/></div>', $it['pics'] ?? []));
        $items .= '<div class="it ' . ($open ? 'open' : '') . '"><button class="it-h" aria-expanded="' . ($open ? 'true' : 'false') . '"><b>' . e($it['title'] ?? '') . '</b><span>' . e($it['short'] ?? '') . '</span><i>' . icon('plus') . '</i></button>'
            . '<div class="it-b"><div><div class="it-c"><p>' . e($it['text'] ?? '') . '<br/><a href="' . e($it['href'] ?? '#') . '">' . e($it['link'] ?? '') . '</a></p><div class="pics">' . $pics . '</div></div></div></div></div>';
    }
    return '<section class="svc" id="services"><div class="svc-top"><div class="rv"><h2 class="h">' . $title . '</h2>'
        . btn('Find your template', ['href' => '/templates', 'variant' => 'line', 'icon' => 'arrow-right']) . '</div>'
        . '<div class="svc-r rv" style="--dl:.15s"><p>' . e($s['text'] ?? '') . '</p><div class="cats">' . $cats . '</div></div></div>'
        . '<div class="acc rv">' . $items . '</div></section>';
}

/* ---------- Templates ---------- */

function page_templates(): array
{
    $all = templates();
    $chips = '';
    foreach (['all' => 'All'] + TEMPLATE_GROUPS as $k => $label) {
        $n = $k === 'all' ? count($all) : count(array_filter($all, fn($t) => $t['group'] === $k));
        $on = $k === 'all';
        $chips .= '<button class="chip ' . ($on ? 'on' : '') . '" aria-pressed="' . ($on ? 'true' : 'false') . '" data-group="' . e($k) . '">' . e($label) . '<b>' . $n . '</b></button>';
    }
    $cards = implode('', array_map(fn($t) => template_card($t, 'rv', [], ' data-group="' . e($t['group']) . '" data-search="' . e(mb_strtolower($t['name'] . ' ' . $t['sub'] . ' ' . $t['cat'])) . '"'), $all));
    $n = count($all);
    $inner = '<div class="phero-b">' . title_html(['All', 'Templates'], "($n)")
        . '<div><p class="lead fade" style="--d:.3s">' . (array_filter($all, fn($t) => (float)$t['price'] > 0) ? 'Framer templates by the Templato team, most of them free on the Framer Marketplace.' : 'Every Templato template is free on the Framer Marketplace.') . ' Pick one, duplicate it and make it yours.</p>'
        . btn('Launch it in 1 day', ['href' => '/launch', 'class' => 'fade', 'style' => delay_d('.4s')]) . '</div></div>';
    $html = '<div class="wrap">' . page_hero('templates', $inner)
        . '<div class="toolbar rv" data-catalog><div class="chips" role="group" aria-label="Filter by category">' . $chips . '</div>'
        . '<div class="tools-r"><label class="search">' . icon('search') . '<input type="search" placeholder="Search templates" aria-label="Search templates" value=""/></label>'
        . '<span class="count" aria-live="polite">' . $n . ' template' . ($n === 1 ? '' : 's') . '</span></div></div>'
        . '<div class="tgrid">' . $cards . '</div>'
        . band_cta('Found the one? We can launch it tomorrow.', 'Send your content and we set up the template, connect your domain and publish within one day.', 'See the launch service', '/launch')
        . '</div>';
    return [$html, [
        'fullTitle' => seo_text('templatesTitle', 'Framer Templates — Agency, AI, E-commerce, Portfolio | Templato'),
        'description' => seo_text('templatesDescription', 'Browse every Templato Framer template: agency, AI and SaaS, e-commerce, hotels and travel, real estate and portfolio, on the Framer Marketplace.'),
        'canonical' => '/templates',
        'jsonld' => [
            ['@type' => 'CollectionPage', '@id' => site_url('/templates#page'), 'url' => site_url('/templates'), 'name' => 'Framer Templates', 'isPartOf' => ['@id' => site_url('/#website')],
                'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => $n, 'itemListElement' => array_map(fn($t, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => site_url('/templates/' . $t['slug']), 'name' => $t['name']], $all, array_keys($all))]],
            breadcrumb_ld([['Home', '/'], ['Templates', '/templates']]),
        ],
    ]];
}

function page_template(string $slug): ?array
{
    $t = template_by_slug($slug);
    if (!$t) return null;
    $count = page_count($t);
    $facts = [
        ['Category', $t['cat']],
        [$t['unit'] === 'sections' ? 'Sections' : 'Pages', $count ?: 'See listing'],
        ['Images', count($t['images'])],
        ['Videos', count($t['videos']) ?: 'None yet'],
        ['Price', price_label($t)],
        ['Agent template', $t['agent'] ? 'Yes' : 'No'],
    ];
    if (!empty($t['author'])) $facts[] = ['Made by', $t['author']];
    $others = array_values(array_filter(templates(), fn($x) => $x['slug'] !== $t['slug']));
    usort($others, fn($a, $b) => ($b['group'] === $t['group']) <=> ($a['group'] === $t['group']));
    $related = array_slice($others, 0, 2);

    $getLabel = (float)$t['price'] > 0 ? 'Get it on Framer · ' . price_label($t) : 'Get it free on Framer';
    $btns = btn($getLabel, ['href' => $t['url']]) . ($t['live'] ? btn('Live preview', ['href' => $t['live'], 'variant' => 'light']) : '');
    $inner = '<div class="phero-b" id="dHead"><div><a class="back" href="/templates">' . icon('arrow-left') . 'All templates</a>'
        . title_html(explode(' ', mb_strtoupper($t['name']))) . '</div>'
        . '<div><p class="lead fade" style="--d:.3s">' . e($t['sub']) . ($t['agent'] ? '. Ready as a Framer Agent template.' : '') . '</p><div class="btns fade" style="--d:.4s">' . $btns . '</div></div></div>';

    $html = '<div class="wrap">' . page_hero('templates', $inner) . gallery_html($t['images'], $t['name'], (string)($t['coverVideo'] ?? ''));
    $html .= '<section class="sec"><div class="dgrid"><div class="rv"><h2 class="h">About this template</h2><p class="lead-d">' . e($t['best']) . '</p><div class="desc">'
        . implode('', array_map(fn($p) => '<p>' . e($p) . '</p>', $t['description'])) . '</div>';
    if ($t['pages']) {
        $html .= '<h3 class="sub-h">' . ($t['unit'] === 'sections' ? 'Sections' : 'Pages') . '</h3><div class="pagelist">' . implode('', array_map(fn($p) => '<span>' . e($p) . '</span>', $t['pages'])) . '</div>';
    }
    $html .= '</div><div class="rv" style="--dl:.1s"><dl class="facts">' . implode('', array_map(fn($f) => '<div><dt>' . e($f[0]) . '</dt><dd>' . e($f[1]) . '</dd></div>', $facts)) . '</dl>'
        . btn($getLabel, ['href' => $t['url'], 'class' => 'facts-btn']) . '</div></div></section>';
    if ($t['videos']) {
        $html .= '<section class="sec"><div class="sec-h"><h2 class="h rv">Videos</h2><p class="sec-p rv" style="--dl:.08s">See the motion and the pages in action.</p></div>' . videos_html($t['videos']) . '</section>';
    }
    $html .= band_cta('Want it live tomorrow?', 'Send us your content and we set this template up for you, connect your domain and publish within one day.', 'Start a 1-day launch', '/launch');
    $html .= '<section class="sec"><div class="sec-h"><h2 class="h rv">More templates</h2>' . btn('All templates', ['href' => '/templates', 'variant' => 'line', 'class' => 'rv'])
        . '</div><div class="tgrid">' . implode('', array_map('template_card', $related)) . '</div></section></div>';
    $seo = $t['seo'] ?? [];
    $product = array_filter([
        '@type' => 'Product', '@id' => site_url('/templates/' . $t['slug'] . '#product'),
        'name' => $t['name'] . ' — ' . $t['sub'], 'description' => $t['best'] . ' ' . implode(' ', $t['description']),
        'image' => array_map('abs_url', array_slice($t['images'], 0, 6)) ?: null,
        'url' => site_url('/templates/' . $t['slug']), 'category' => 'Framer template · ' . (TEMPLATE_GROUPS[$t['group']] ?? $t['cat']),
        'brand' => ['@type' => 'Brand', 'name' => 'Templato'],
        'offers' => $t['url'] ? ['@type' => 'Offer', 'price' => (string)(float)$t['price'], 'priceCurrency' => 'USD', 'availability' => 'https://schema.org/InStock', 'url' => $t['url'], 'seller' => ['@id' => site_url('/#organization')]] : null,
        'subjectOf' => !empty($t['coverVideo']) ? ['@type' => 'VideoObject', 'name' => $t['name'] . ' preview', 'description' => $t['sub'], 'contentUrl' => abs_url($t['coverVideo']), 'thumbnailUrl' => abs_url($t['images'][0] ?? '/og.png'), 'uploadDate' => date('c', strtotime($t['updated_at']))] : null,
    ]);
    return [$html, [
        'title' => trim((string)($seo['title'] ?? '')) ?: $t['name'] . ' — ' . $t['sub'],
        'description' => trim((string)($seo['description'] ?? '')) ?: $t['best'],
        'canonical' => '/templates/' . $t['slug'],
        'image' => ($seo['image'] ?? '') ?: ($t['images'][0] ?? null),
        'imageAlt' => $t['name'] . ' Framer template preview',
        'noindex' => !empty($seo['noindex']),
        'preload' => $t['images'][0] ?? null,
        'jsonld' => [$product, breadcrumb_ld([['Home', '/'], ['Templates', '/templates'], [$t['name'], '/templates/' . $t['slug']]])],
    ]];
}

/** Main image with crossfade, arrows, thumbnails, keyboard arrows and swipe (behaviour in site.js) */
function gallery_html(array $images, string $name, string $video = ''): string
{
    $n = count($images);
    if (!$n) return '';
    $html = '<section class="gal clip" aria-label="' . e($name . ' gallery') . '" data-gallery="' . e(json_enc(array_values($images))) . '" data-name="' . e($name) . '">'
        . '<div class="gal-main" tabindex="0" aria-roledescription="carousel"><img class="gal-cur" decoding="async" fetchpriority="high" src="' . e($images[0]) . '" alt="' . e("$name Framer template preview 1 of $n") . '"/>'
        . ($video !== '' ? '<video class="gal-v" muted loop playsinline preload="none" data-src="' . e($video) . '" aria-hidden="true"></video>' : '');
    if ($n > 1) {
        $html .= '<div class="gal-ui"><span class="gal-count" aria-live="polite">1 / ' . $n . '</span><span class="gal-nav">'
            . '<button class="gal-btn" aria-label="Previous image">' . icon('arrow-left') . '</button><button class="gal-btn" aria-label="Next image">' . icon('arrow-right') . '</button></span></div>';
    }
    $html .= '</div>';
    if ($n > 1) {
        $html .= '<div class="gal-thumbs">';
        foreach ($images as $k => $m) {
            $html .= '<button class="' . ($k === 0 ? 'on' : '') . '" aria-label="Show image ' . ($k + 1) . '" aria-current="' . ($k === 0 ? 'true' : 'false') . '"><img decoding="async" loading="lazy" src="' . e($m) . '" alt=""/></button>';
        }
        $html .= '</div>';
    }
    return $html . '</section>';
}

/** Video grid. Only one video plays at a time (site.js). */
function videos_html(array $videos): string
{
    $html = '<div class="vgrid">';
    foreach ($videos as $v) {
        $html .= '<figure class="vcard rv"><video preload="none" playsinline="" poster="' . e($v['poster'] ?? '') . '" src="' . e($v['src'] ?? '') . '"></video>'
            . '<button class="vplay" aria-label="' . e('Play ' . ($v['title'] ?? '')) . '"><span>' . icon('play') . '</span></button><figcaption>' . e($v['title'] ?? '') . '</figcaption></figure>';
    }
    return $html . '</div>';
}

/* ---------- Launch ---------- */

const STEP_ICONS = ['template' => 'layout-template', 'upload' => 'folder-up', 'wand' => 'wand-sparkles', 'globe' => 'globe', 'rocket' => 'rocket', 'check' => 'check', 'message' => 'message-circle', 'palette' => 'palette'];

function page_launch(): array
{
    $l = page_data('launch');
    $inner = '<div class="phero-b">' . title_html(['Launch', 'in 1 day']) . '<div><p class="lead fade" style="--d:.3s">' . e($l['lead'] ?? '') . '</p>'
        . btn('Start your launch', ['href' => '/contact', 'class' => 'fade', 'style' => delay_d('.4s')]) . '</div></div>';
    $steps = '';
    foreach ($l['steps'] ?? [] as $s) {
        $chips = !empty($s['chips']) ? '<div class="tl-chips">' . implode('', array_map(fn($c) => '<span>' . e($c) . '</span>', $s['chips'])) . '</div>' : '';
        $link = !empty($s['linkHref']) && !empty($s['linkLabel']) ? '<a class="tl-link" href="' . e($s['linkHref']) . '">' . e($s['linkLabel']) . icon('arrow-right') . '</a>' : '';
        $steps .= '<li class="tl-step rv"><span class="tl-dot">' . icon(STEP_ICONS[$s['icon'] ?? ''] ?? 'check') . '</span><div class="tl-body"><h3>' . e($s['title'] ?? '') . '</h3><p>' . e($s['text'] ?? '') . '</p>' . $chips . $link . '</div></li>';
    }
    $html = '<div class="wrap">' . page_hero('launch', $inner)
        . '<section class="sec tl-wrap"><div class="tl-side"><h2 class="h rv">' . e($l['stepsTitle'] ?? '') . '</h2><p class="sec-p rv" style="--dl:.08s">' . e($l['stepsText'] ?? '') . '</p>'
        . btn('Start your launch', ['href' => '/contact', 'variant' => 'light', 'class' => 'rv', 'style' => delay_dl('.16s')]) . '</div>'
        . '<ol class="tl"><li class="tl-line" aria-hidden="true"><span></span></li>' . $steps . '</ol></section>';
    if (!empty($l['faq'])) {
        $html .= faq_block($l['faqTitle'] ?? '', $l['faqIntro'] ?? '', array_map(fn($f) => [$f['q'] ?? '', $f['a'] ?? ''], $l['faq']));
    }
    $html .= band_cta($l['ctaTitle'] ?? '', $l['ctaText'] ?? '', 'Start your launch', '/contact') . '</div>';
    $seo = $l['seo'] ?? [];
    $desc = trim((string)($seo['description'] ?? '')) ?: 'Send your content and Templato sets up your Framer template, connects your domain and publishes your site within one day.';
    $ld = [
        ['@type' => 'Service', '@id' => site_url('/launch#service'), 'name' => 'Framer template launch in 1 day', 'serviceType' => 'Website setup and launch', 'description' => $desc,
            'provider' => ['@id' => site_url('/#organization')], 'areaServed' => 'Worldwide', 'url' => site_url('/launch')],
        breadcrumb_ld([['Home', '/'], ['Launch', '/launch']]),
    ];
    if (!empty($l['faq'])) {
        $ld[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f['q'] ?? '', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a'] ?? '']], $l['faq'])];
    }
    return [$html, [
        'title' => trim((string)($seo['title'] ?? '')) ?: 'Launch your Framer site in 1 day',
        'description' => $desc,
        'canonical' => '/launch',
        'image' => ($seo['image'] ?? '') ?: null,
        'noindex' => !empty($seo['noindex']),
        'jsonld' => $ld,
    ]];
}

/* ---------- Articles ---------- */

function page_articles(): array
{
    $arts = articles();
    $n = count($arts);
    $inner = '<div class="phero-b">' . title_html(['Articles'], "($n)") . '<div><p class="lead fade" style="--d:.3s">Guides and notes on choosing, editing and launching Framer templates.</p></div></div>';
    $chips = '';
    foreach (array_merge(['All'], ARTICLE_CATEGORIES) as $c) {
        $on = $c === 'All';
        $chips .= '<button class="chip ' . ($on ? 'on' : '') . '" aria-pressed="' . ($on ? 'true' : 'false') . '" data-cat="' . e($c) . '">' . e($c) . '</button>';
    }
    $html = '<div class="wrap">' . page_hero('articles', $inner) . '<div class="toolbar rv" data-articles><div class="chips" role="group" aria-label="Filter articles">' . $chips . '</div></div>';
    if ($n) {
        $f = $arts[0];
        $html .= '<a class="feat-art rv" data-cur="Read" href="/articles/' . e($f['slug']) . '"><div class="im"><img decoding="async" src="' . e($f['cover']) . '" alt="' . e($f['title']) . '"/></div><div>'
            . article_meta($f) . '<h2>' . e($f['title']) . '</h2><p>' . e($f['excerpt']) . '</p></div></a>';
    }
    $html .= '<div class="agrid">';
    foreach ($arts as $i => $a) {
        $html .= article_card($a, ' data-cat="' . e($a['category']) . '"' . ($i === 0 ? ' style="display:none"' : ''));
    }
    $html .= '</div></div>';
    return [$html, [
        'fullTitle' => seo_text('articlesTitle', 'Framer Guides and Articles | Templato'),
        'description' => seo_text('articlesDescription', 'Guides and notes on choosing, editing and launching Framer templates: CMS, SEO, branding and one-day launches.'),
        'canonical' => '/articles',
        'jsonld' => [
            ['@type' => 'Blog', '@id' => site_url('/articles#blog'), 'url' => site_url('/articles'), 'name' => 'Templato articles', 'publisher' => ['@id' => site_url('/#organization')],
                'blogPost' => array_map(fn($a) => ['@type' => 'BlogPosting', 'headline' => $a['title'], 'url' => site_url('/articles/' . $a['slug']), 'datePublished' => $a['date']], array_slice($arts, 0, 20))],
            breadcrumb_ld([['Home', '/'], ['Articles', '/articles']]),
        ],
    ]];
}

function page_article(string $slug): ?array
{
    $a = article_by_slug($slug);
    if (!$a) return null;
    $related = array_slice(array_values(array_filter(articles(), fn($x) => $x['slug'] !== $a['slug'])), 0, 3);
    $inner = '<header class="ahead"><a class="back" href="/articles">' . icon('arrow-left') . 'All articles</a>' . article_meta($a)
        . '<h1 class="at">' . e($a['title']) . '</h1><p>' . e($a['excerpt']) . '</p></header>';
    $html = '<div class="pbar"></div><div class="wrap">' . page_hero('articles', $inner, 'art')
        . '<article><div class="acover clip"><img decoding="async" fetchpriority="high" src="' . e($a['cover']) . '" alt="' . e($a['title']) . '"/></div><div class="prose" id="article-body">' . markdown($a['body']) . '</div></article>'
        . '<section class="sec"><div class="sec-h"><h2 class="h rv">Keep reading</h2>' . btn('All articles', ['href' => '/articles', 'variant' => 'line', 'class' => 'rv'])
        . '</div><div class="agrid">' . implode('', array_map('article_card', $related)) . '</div></section></div>';
    $seo = $a['seo'] ?? [];
    $modified = date('c', strtotime($a['updated_at']));
    return [$html, [
        'title' => trim((string)($seo['title'] ?? '')) ?: $a['title'],
        'description' => trim((string)($seo['description'] ?? '')) ?: $a['excerpt'],
        'canonical' => '/articles/' . $a['slug'],
        'image' => ($seo['image'] ?? '') ?: $a['cover'],
        'imageAlt' => $a['title'],
        'type' => 'article',
        'published' => date('c', strtotime($a['date'] . ' 09:00:00')),
        'modified' => $modified,
        'noindex' => !empty($seo['noindex']),
        'preload' => $a['cover'],
        'jsonld' => [
            ['@type' => 'BlogPosting', '@id' => site_url('/articles/' . $a['slug'] . '#article'), 'headline' => $a['title'], 'description' => $a['excerpt'],
                'image' => [abs_url($a['cover'])], 'datePublished' => date('c', strtotime($a['date'] . ' 09:00:00')), 'dateModified' => $modified,
                'author' => ['@type' => 'Organization', 'name' => 'Templato', 'url' => site_url('/')], 'publisher' => ['@id' => site_url('/#organization')],
                'mainEntityOfPage' => site_url('/articles/' . $a['slug']), 'articleSection' => $a['category'], 'wordCount' => str_word_count(strip_tags(markdown($a['body']))), 'inLanguage' => 'en'],
            breadcrumb_ld([['Home', '/'], ['Articles', '/articles'], [$a['title'], '/articles/' . $a['slug']]]),
        ],
    ]];
}

/* ---------- Contact ---------- */

function page_contact(): array
{
    $s = settings();
    $topics = $s['contactTopics'] ?: ['General question'];
    $inner = '<div class="phero-b">' . title_html(["Let's", 'talk']) . '<div><p class="lead fade" style="--d:.3s">' . e($s['contactLead']) . '</p></div></div>';
    $chips = '';
    foreach ($topics as $i => $t) {
        $chips .= '<button type="button" class="chip ' . ($i === 0 ? 'on' : '') . '" aria-pressed="' . ($i === 0 ? 'true' : 'false') . '">' . e($t) . '</button>';
    }
    $form = '<form class="form rv " novalidate="" data-contact data-email="' . e($s['email']) . '"><div class="fbody" style="display:flex;flex-direction:column;gap:20px">'
        . '<div class="field"><span class="lb">What can we help with?</span><div class="chips">' . $chips . '</div></div>'
        . '<div class="frow"><div class="field "><label for="cname">Name</label><input id="cname" autocomplete="name" value=""/><span class="err">Please add your name.</span></div>'
        . '<div class="field "><label for="cemail">Email</label><input id="cemail" type="email" autocomplete="email" value=""/><span class="err">Please add a valid email.</span></div></div>'
        . '<div class="field "><label for="cmsg">Message</label><textarea id="cmsg" placeholder="Which template, what you need and when you&#x27;d like to launch"></textarea><span class="err">A few words about your project, please.</span></div>'
        . btn('Send message', ['type' => 'submit', 'variant' => 'light', 'icon' => 'arrow-right']) . '</div>'
        . '<div class="done"><h3>Your message is ready</h3><p class="done-p">Send it from your email app, or copy it and send it to ' . e($s['email']) . '.</p><pre></pre><div class="btns">'
        . btn('Open email app', ['href' => 'mailto:' . $s['email'], 'variant' => 'light', 'attrs' => ' data-mailto'])
        . btn('Copy message', ['variant' => 'line', 'icon' => 'copy', 'attrs' => ' data-copy'])
        . btn('Edit', ['variant' => 'line', 'icon' => null, 'attrs' => ' data-edit'])
        . '</div><span class="copied" aria-live="polite"></span></div></form>';
    $ticks = implode('', array_map(fn($t) => '<li>' . icon('check') . e($t) . '</li>', $s['contactSteps']));
    $side = '<div class="side"><div class="icard light rv" style="--dl:.08s"><span class="ic">' . icon('mail') . '</span><div><h3>Email</h3><p class="mailbig">' . e($s['email']) . '</p></div></div>'
        . '<div class="icard rv" style="--dl:.16s"><div><h3 style="margin-bottom:22px">What happens next</h3><ul class="ticks">' . $ticks . '</ul></div></div>'
        . '<a class="icard rv" style="--dl:.24s;min-height:0" href="' . e($s['framerProfile']) . '"><div class="row" style="align-items:center"><div><h3>Our Framer profile</h3><p>All templates on the Framer Marketplace</p></div><span class="ic">' . icon('arrow-up-right') . '</span></div></a></div>';
    $html = '<div class="wrap">' . page_hero('contact', $inner) . '<section class="sec"><div class="cgrid">' . $form . $side . '</div></section></div>';
    return [$html, [
        'fullTitle' => seo_text('contactTitle', 'Contact Templato — Framer Template Setup and Launch'),
        'description' => seo_text('contactDescription', 'Contact Templato about a template setup, a one-day launch or a custom Framer site. We reply by email with a clear quote.'),
        'canonical' => '/contact',
        'jsonld' => [
            ['@type' => 'ContactPage', 'url' => site_url('/contact'), 'name' => 'Contact Templato', 'about' => ['@id' => site_url('/#organization')]],
            breadcrumb_ld([['Home', '/'], ['Contact', '/contact']]),
        ],
    ]];
}

/** POST /api/contact: saves the message (visible in the admin) and emails it */
function api_contact(): never
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(405, ['error' => 'Method not allowed']);
    $body = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($body)) json_response(400, ['error' => 'Invalid form']);
    $clean = fn($v, int $max) => mb_substr(trim(str_replace(["\r", "\0"], '', (string)($v ?? ''))), 0, $max);
    $topic = $clean($body['topic'] ?? '', 80);
    $name = $clean($body['name'] ?? '', 120);
    $email = $clean($body['email'] ?? '', 200);
    $message = $clean($body['message'] ?? '', 5000);
    if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($message) < 10) {
        json_response(400, ['error' => 'Invalid form']);
    }
    // Simple flood guard: at most 5 messages per IP per 10 minutes
    $ip = client_ip();
    $recent = db()->prepare('SELECT COUNT(*) FROM messages WHERE ip = ? AND created_at > (NOW() - INTERVAL 10 MINUTE)');
    $recent->execute([$ip]);
    if ((int)$recent->fetchColumn() >= 5) json_response(429, ['error' => 'Too many messages']);

    $page = $clean($body['page'] ?? '', 255);
    $referrer = $clean($body['referrer'] ?? '', 255);
    $utm = $clean($body['utm'] ?? '', 255);
    db()->prepare('INSERT INTO messages (topic, name, email, message, ip, source_page, referrer, utm, status, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'new\', NOW())')
        ->execute([$topic, $name, $email, $message, $ip, $page, $referrer, $utm]);
    $id = (int)db()->lastInsertId();
    db()->prepare('INSERT INTO lead_events (lead_id, type, body) VALUES (?, \'created\', ?)')->execute([$id, 'Kontakt formasi orqali keldi' . ($page !== '' ? ' (birinchi sahifa: ' . $page . ')' : '')]);

    $oneLine = fn($v) => preg_replace('/[\r\n]+/', ' ', $v);
    $subject = '=?UTF-8?B?' . base64_encode('Templato — ' . ($topic !== '' ? $oneLine($topic) : 'New message')) . '?=';
    $headers = implode("\r\n", [
        'From: ' . config('mail_from', 'Templato <hello@templato.cv>'),
        'Reply-To: ' . $oneLine($email),
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ]);
    $to = (string)config('mail_to', settings()['email']);
    $text = "Topic: $topic\nName: $name\nEmail: $email\n\n$message\n\n---\nFirst page: $page\nReferrer: $referrer\nUTM: $utm\nAdmin: " . site_url('/admin/leads/' . $id);
    $mailed = $to !== '' && @mail($to, $subject, $text, $headers);
    if ($mailed) db()->prepare('UPDATE messages SET mailed = 1 WHERE id = ?')->execute([$id]);
    json_response(200, ['ok' => true]);
}

/* ---------- 404, sitemap, robots ---------- */

function page_not_found(): array
{
    $inner = '<div class="phero-b">' . title_html(['Page', 'not found'], '(404)') . '<div><p class="lead fade" style="--d:.3s">This page does not exist or has moved. The templates are still where you left them.</p>'
        . btn('Browse templates', ['href' => '/templates', 'class' => 'fade', 'style' => delay_d('.4s')]) . '</div></div>';
    return ['<div class="wrap">' . page_hero(null, $inner) . '</div>', ['title' => 'Page not found', 'noindex' => true, 'canonical' => '/404']];
}

/** Last change of any content, for the sitemap of the static pages */
function content_updated(string $table): string
{
    $v = db()->query("SELECT MAX(updated_at) FROM $table")->fetchColumn();
    return gmdate('c', $v ? strtotime((string)$v) : time());
}

function sitemap_xml(): string
{
    $pagesMod = content_updated('pages');
    $tplMod = max(content_updated('templates'), $pagesMod);
    $artMod = content_updated('articles');
    $urls = [
        [site_url('/'), max($tplMod, $artMod), []],
        [site_url('/templates'), $tplMod, []],
        [site_url('/launch'), $pagesMod, []],
        [site_url('/articles'), $artMod, []],
        [site_url('/contact'), $pagesMod, []],
    ];
    foreach (templates() as $t) {
        if (!empty($t['seo']['noindex'])) continue;
        $urls[] = [site_url('/templates/' . $t['slug']), gmdate('c', strtotime($t['updated_at'])), array_map(fn($i) => [abs_url($i), $t['name'] . ' Framer template'], array_slice($t['images'], 0, 8))];
    }
    foreach (articles() as $a) {
        if (!empty($a['seo']['noindex'])) continue;
        $urls[] = [site_url('/articles/' . $a['slug']), gmdate('c', strtotime($a['updated_at'])), $a['cover'] ? [[abs_url($a['cover']), $a['title']]] : []];
    }
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
    foreach ($urls as [$loc, $mod, $images]) {
        $xml .= '<url><loc>' . e($loc) . '</loc><lastmod>' . $mod . '</lastmod>';
        foreach ($images as [$src]) $xml .= '<image:image><image:loc>' . e($src) . '</image:loc></image:image>';
        $xml .= "</url>\n";
    }
    return $xml . '</urlset>';
}

/** RSS feed of the articles (/feed.xml) */
function feed_xml(): string
{
    $items = '';
    foreach (array_slice(articles(), 0, 30) as $a) {
        $items .= '<item><title>' . e($a['title']) . '</title><link>' . e(site_url('/articles/' . $a['slug'])) . '</link><guid isPermaLink="true">' . e(site_url('/articles/' . $a['slug'])) . '</guid>'
            . '<pubDate>' . date(DATE_RSS, strtotime($a['date'] . ' 09:00:00')) . '</pubDate><category>' . e($a['category']) . '</category><description>' . e($a['excerpt']) . '</description></item>';
    }
    return '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel><title>Templato articles</title><link>' . e(site_url('/articles')) . '</link>'
        . '<atom:link href="' . e(site_url('/feed.xml')) . '" rel="self" type="application/rss+xml"/><description>Guides on choosing, editing and launching Framer templates.</description><language>en</language>' . $items . '</channel></rss>';
}

function robots_txt(): string
{
    return "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /api/\n\nSitemap: " . site_url('/sitemap.xml') . "\n";
}
