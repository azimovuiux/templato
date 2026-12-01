<?php
/**
 * Site document: head (SEO, structured data, analytics), persistent chrome and scripts.
 * Variables: $content (page HTML), $meta:
 *   title, description, canonical, image, imageAlt, type, published, modified, noindex,
 *   preload (LCP image URL), jsonld (array of schema.org nodes for the @graph)
 */
$s = settings();
$seo = $s['seo'] ?? [];
$int = integrations();
$siteTitle = 'Templato — Framer Templates';
$fullTitle = isset($meta['title']) ? $meta['title'] . ' — Templato' : ($meta['fullTitle'] ?? $siteTitle);
$ogTitle = $meta['title'] ?? ($meta['fullTitle'] ?? $siteTitle);
$description = trim((string)($meta['description'] ?? '')) ?: $s['description'];
$canonical = site_url($meta['canonical'] ?? '');
$defaultImage = ($seo['ogImage'] ?? '') ?: '/og.png';
$image = ($meta['image'] ?? '') ?: $defaultImage;
$abs = fn(string $u) => str_starts_with($u, 'http') ? $u : site_url($u);
$isDefaultImage = $image === '/og.png';
$type = $meta['type'] ?? 'website';
$footerLinks = [['Templates', '/templates'], ['Launch', '/launch'], ['Articles', '/articles'], ['Contact', '/contact']];
$menu = NAV + ['contact' => ['Contact', '/contact']];

// Structured data: Organization + WebSite on every page, plus whatever the page adds
$orgId = site_url('/#organization');
$sameAs = array_values(array_unique(array_filter(array_merge([$s['framerProfile']], array_column($s['social'], 'href')), fn($u) => is_string($u) && str_starts_with($u, 'http'))));
$graph = [
    array_filter([
        '@type' => 'Organization', '@id' => $orgId, 'name' => 'Templato', 'url' => site_url('/'),
        'logo' => ['@type' => 'ImageObject', 'url' => site_url('/logo.png'), 'width' => 512, 'height' => 512],
        'email' => $s['email'] ?: null, 'sameAs' => $sameAs ?: null,
    ]),
    ['@type' => 'WebSite', '@id' => site_url('/#website'), 'url' => site_url('/'), 'name' => 'Templato', 'description' => $s['description'], 'publisher' => ['@id' => $orgId], 'inLanguage' => 'en'],
];
foreach ($meta['jsonld'] ?? [] as $node) $graph[] = $node;
$jsonld = json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1"/>
<script>try{if(localStorage.getItem('templato-mode')!=='dark')document.documentElement.classList.add('lm')}catch(e){document.documentElement.classList.add('lm')}</script>
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e($description) ?>"/>
<?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex, follow"/>
<?php else: ?><meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1"/>
<link rel="canonical" href="<?= e($canonical) ?>"/>
<?php endif ?>
<link rel="preload" href="/assets/fonts/Geist-Variable.woff2" as="font" type="font/woff2" crossorigin/>
<?php if (!empty($meta['preload'])): ?><link rel="preload" href="<?= e($meta['preload']) ?>" as="image" fetchpriority="high"/>
<?php endif ?>
<link rel="stylesheet" href="<?= e(asset('/assets/site.css')) ?>"/>
<meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)"/>
<meta name="theme-color" content="#0c0a09" media="(prefers-color-scheme: dark)"/>
<meta property="og:type" content="<?= e($type) ?>"/>
<meta property="og:site_name" content="Templato"/>
<meta property="og:locale" content="en_US"/>
<meta property="og:url" content="<?= e($canonical) ?>"/>
<meta property="og:title" content="<?= e($ogTitle) ?>"/>
<meta property="og:description" content="<?= e($description) ?>"/>
<meta property="og:image" content="<?= e($abs($image)) ?>"/>
<meta property="og:image:alt" content="<?= e($meta['imageAlt'] ?? $ogTitle) ?>"/>
<?php if ($isDefaultImage): ?><meta property="og:image:width" content="1200"/>
<meta property="og:image:height" content="630"/>
<?php endif ?>
<?php if (!empty($meta['published'])): ?><meta property="article:published_time" content="<?= e($meta['published']) ?>"/>
<?php endif ?>
<?php if (!empty($meta['modified'])): ?><meta property="article:modified_time" content="<?= e($meta['modified']) ?>"/>
<?php endif ?>
<meta name="twitter:card" content="summary_large_image"/>
<meta name="twitter:title" content="<?= e($ogTitle) ?>"/>
<meta name="twitter:description" content="<?= e($description) ?>"/>
<meta name="twitter:image" content="<?= e($abs($image)) ?>"/>
<?php if ($int['gsc_verification']): ?><meta name="google-site-verification" content="<?= e($int['gsc_verification']) ?>"/>
<?php endif ?>
<?php if ($int['bing_verification']): ?><meta name="msvalidate.01" content="<?= e($int['bing_verification']) ?>"/>
<?php endif ?>
<?php if ($int['yandex_verification']): ?><meta name="yandex-verification" content="<?= e($int['yandex_verification']) ?>"/>
<?php endif ?>
<link rel="icon" href="/icon.svg" sizes="any" type="image/svg+xml"/>
<link rel="apple-touch-icon" href="/logo.png"/>
<link rel="alternate" type="application/rss+xml" title="Templato articles" href="<?= e(site_url('/feed.xml')) ?>"/>
<script type="application/ld+json"><?= $jsonld ?></script>
<?php if ($int['ga4_measurement_id']): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($int['ga4_measurement_id']) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config',<?= json_encode($int['ga4_measurement_id']) ?>);</script>
<?php endif ?>
</head>
<body>
<nav class="fnav glass-d " aria-label="Sticky"><a class="logo" href="/"><?= logo_badge() ?>Templato</a><div class="links"><?php foreach (array_slice(NAV, 1) as [$label, $href]): ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php endforeach ?></div><?= mode_toggle() ?><?= btn('Browse', ['href' => '/templates', 'variant' => 'light']) ?><?= burger() ?></nav>
<main><div class="route "><?= $content ?></div></main>
<footer id="foot" class=""><div class="ft"><div class="ft-row"><a class="ft-brand ri" style="--k:0" href="/"><span style="display:flex;align-items:center;gap:10px"><?= logo_badge() ?>Templato</span></a><nav class="ft-nav" aria-label="Footer"><?php foreach ($footerLinks as $i => [$label, $href]): ?><a class="ri" style="--k:<?= $i + 1 ?>" href="<?= e($href) ?>"><span><?= e($label) ?></span></a><?php endforeach ?></nav><a class="up" href="#top" aria-label="Back to top"><b><?= icon('arrow-up') ?></b><b aria-hidden="true"><?= icon('arrow-up') ?></b></a></div><div class="ft-line"></div><div class="ft-row ft-sub"><span>© <?= date('Y') ?> Templato</span><a href="mailto:<?= e($s['email']) ?>"><?= e($s['email']) ?></a><span class="ft-soc"><?php foreach ($s['social'] as $soc): ?><a href="<?= e($soc['href']) ?>" rel="me noopener"><?= e($soc['label']) ?></a><?php endforeach ?></span></div></div></footer>
<div class="mm " id="mm" role="dialog" aria-modal="true" aria-label="Menu" aria-hidden="true"><div class="mm-top"><a class="logo" href="/"><?= logo_badge() ?>Templato</a><span class="mbar-r"><?= mode_toggle() ?><button class="burger x" aria-label="Close menu"><i></i><i></i></button></span></div><nav class="mm-links"><?php foreach ($menu as [$label, $href]): ?><a href="<?= e($href) ?>"><span class="t"><span><?= e($label) ?></span></span><?= icon('arrow-up-right') ?></a><?php endforeach ?></nav><div class="mm-bot"><?= btn('Browse templates', ['href' => '/templates', 'variant' => 'light']) ?><small><?= e($s['email']) ?></small></div></div>
<div class="cur-view" aria-hidden="true"><span>View</span></div>
<script src="<?= e(asset('/assets/lenis.min.js')) ?>" defer></script>
<script src="<?= e(asset('/assets/site.js')) ?>" defer></script>
</body>
</html>
