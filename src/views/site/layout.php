<?php
/**
 * Site document: head (SEO, fonts, styles), persistent chrome and scripts.
 * Variables: $content (page HTML), $meta (title, description, canonical, image, type, published, noindex)
 */
$s = settings();
$siteTitle = 'Templato — Framer Templates';
$title = isset($meta['title']) ? $meta['title'] . ' — Templato' : $siteTitle;
$ogTitle = $meta['title'] ?? $siteTitle;
$description = $meta['description'] ?? $s['description'];
$canonical = site_url($meta['canonical'] ?? '');
$image = $meta['image'] ?? '/og.png';
$image = str_starts_with($image, 'http') ? $image : site_url($image);
$isDefaultImage = !isset($meta['image']);
$type = $meta['type'] ?? 'website';
$footerLinks = [['Templates', '/templates'], ['Launch', '/launch'], ['Articles', '/articles'], ['Contact', '/contact']];
$menu = NAV + ['contact' => ['Contact', '/contact']];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1"/>
<script>try{if(localStorage.getItem('templato-mode')!=='dark')document.documentElement.classList.add('lm')}catch(e){document.documentElement.classList.add('lm')}</script>
<link rel="preload" href="/assets/fonts/Geist-Variable.woff2" as="font" type="font/woff2" crossorigin/>
<link rel="stylesheet" href="<?= e(asset('/assets/site.css')) ?>"/>
<meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)"/>
<meta name="theme-color" content="#0b0b0b" media="(prefers-color-scheme: dark)"/>
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($description) ?>"/>
<?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex"/>
<?php else: ?><link rel="canonical" href="<?= e($canonical) ?>"/>
<?php endif ?>
<meta property="og:title" content="<?= e($ogTitle) ?>"/>
<meta property="og:description" content="<?= e($description) ?>"/>
<meta property="og:site_name" content="Templato"/>
<meta property="og:image" content="<?= e($image) ?>"/>
<?php if ($isDefaultImage): ?><meta property="og:image:width" content="1200"/>
<meta property="og:image:height" content="630"/>
<meta property="og:image:alt" content="Templato — Framer Templates"/>
<?php endif ?>
<meta property="og:type" content="<?= e($type) ?>"/>
<?php if (!empty($meta['published'])): ?><meta property="article:published_time" content="<?= e($meta['published']) ?>"/>
<?php endif ?>
<meta name="twitter:card" content="summary_large_image"/>
<meta name="twitter:title" content="<?= e($ogTitle) ?>"/>
<meta name="twitter:description" content="<?= e($description) ?>"/>
<meta name="twitter:image" content="<?= e($image) ?>"/>
<link rel="icon" href="/icon.svg" sizes="any" type="image/svg+xml"/>
</head>
<body>
<nav class="fnav glass-d " aria-label="Sticky"><a class="logo" href="/"><?= logo_badge() ?>Templato</a><div class="links"><?php foreach (array_slice(NAV, 1) as [$label, $href]): ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php endforeach ?></div><?= mode_toggle() ?><?= btn('Browse', ['href' => '/templates', 'variant' => 'light']) ?><?= burger() ?></nav>
<main><div class="route "><?= $content ?></div></main>
<footer id="foot" class=""><div class="ft"><div class="ft-row"><a class="ft-brand ri" style="--k:0" href="/"><span style="display:flex;align-items:center;gap:10px"><?= logo_badge() ?>Templato</span></a><nav class="ft-nav" aria-label="Footer"><?php foreach ($footerLinks as $i => [$label, $href]): ?><a class="ri" style="--k:<?= $i + 1 ?>" href="<?= e($href) ?>"><span><?= e($label) ?></span></a><?php endforeach ?></nav><a class="up" href="#top" aria-label="Back to top"><b><?= icon('arrow-up') ?></b><b aria-hidden="true"><?= icon('arrow-up') ?></b></a></div><div class="ft-line"></div><div class="ft-row ft-sub"><span>© <?= date('Y') ?> Templato</span><a href="mailto:<?= e($s['email']) ?>"><?= e($s['email']) ?></a><span class="ft-soc"><?php foreach ($s['social'] as $soc): ?><a href="<?= e($soc['href']) ?>"><?= e($soc['label']) ?></a><?php endforeach ?></span></div></div></footer>
<div class="mm " id="mm" role="dialog" aria-modal="true" aria-label="Menu" aria-hidden="true"><div class="mm-top"><a class="logo" href="/"><?= logo_badge() ?>Templato</a><span class="mbar-r"><?= mode_toggle() ?><button class="burger x" aria-label="Close menu"><i></i><i></i></button></span></div><nav class="mm-links"><?php foreach ($menu as [$label, $href]): ?><a href="<?= e($href) ?>"><span class="t"><span><?= e($label) ?></span></span><?= icon('arrow-up-right') ?></a><?php endforeach ?></nav><div class="mm-bot"><?= btn('Browse templates', ['href' => '/templates', 'variant' => 'light']) ?><small><?= e($s['email']) ?></small></div></div>
<div class="cur-view" aria-hidden="true"><span>View</span></div>
<script src="<?= e(asset('/assets/lenis.min.js')) ?>" defer></script>
<script src="<?= e(asset('/assets/site.js')) ?>" defer></script>
</body>
</html>
