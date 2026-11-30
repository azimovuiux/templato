<?php
/**
 * Reusable site blocks (ports of the original React components; same markup and classes).
 */
declare(strict_types=1);

/** Menu inside the grey hero panel: logo + pill menu with sliding indicator, date, mode switch, contact */
function top_bar(?string $active): string
{
    $links = '';
    foreach (NAV as $key => [$label, $href]) {
        $hot = $active === $key ? ' class="hot"' : '';
        $current = $active === $key ? ' aria-current="page"' : '';
        $links .= '<a' . $hot . ' href="' . e($href) . '" data-k="' . e($key) . '"' . $current . '>' . e($label) . '</a>';
    }
    return '<div class="mbar fade" style="--d:.05s"><a class="logo" href="/">' . logo_badge() . 'Templato</a><span class="mbar-r">' . mode_toggle() . burger() . '</span></div>'
        . '<nav class="nav fade" style="--d:.05s" aria-label="Main" data-active="' . e($active ?? '') . '"><span class="ind"></span><a class="nl" href="/" aria-label="Templato home">' . logo_badge() . '</a>' . $links . '</nav>'
        . '<div class="top-r fade" style="--d:.1s"><div class="date"><br/></div>' . mode_toggle() . btn('Contact us', ['href' => '/contact', 'variant' => 'dark']) . '</div>';
}

function mode_toggle(): string
{
    return '<button class="mode" aria-label="Switch colour mode">' . icon('moon') . icon('sun') . '</button>';
}

function burger(string $class = ''): string
{
    return '<button class="' . e(trim('burger ' . $class)) . '" aria-label="Open menu" aria-controls="mm" aria-expanded="false"><i></i><i></i></button>';
}

/** Grey hero panel used by inner pages */
function page_hero(?string $active, string $inner, string $class = ''): string
{
    return '<section class="' . e(trim('phero ' . $class)) . '" id="top"><div class="phero-top">' . top_bar($active) . '</div>' . $inner . '</section>';
}

/** Grey call-to-action band */
function band_cta(string $title, string $text, string $label, string $href): string
{
    return '<section class="band-cta rv"><div><h2>' . e($title) . '</h2><p>' . e($text) . '</p></div>' . btn($label, ['href' => $href, 'variant' => 'dark']) . '</section>';
}

/** Questions and answers. $items: [[question, answer], ...] */
function faq_block(string $title, string $intro, array $items): string
{
    $html = '<section class="sec faq-wrap"><div class="rv"><h2 class="h">' . e($title) . '</h2><p class="sec-p">' . e($intro) . '</p></div><div class="faq rv" style="--dl:.1s">';
    foreach ($items as [$q, $a]) {
        $html .= '<details><summary>' . e($q) . icon('plus') . '</summary><p>' . e($a) . '</p></details>';
    }
    return $html . '</div></section>';
}

/** Template card: image with name, subtitle and badges. The pointer turns into "View" over it. */
function template_card(array $t, string $reveal = 'rv', array $style = [], string $extra = ''): string
{
    $pages = pages_label($t);
    $badges = '<span>' . e($t['cat']) . '</span>' . ($pages ? '<span>' . e($pages) . '</span>' : '') . ($t['agent'] ? '<span>Agent template</span>' : '');
    return '<a class="tpl ' . e($reveal) . '" data-cur="View" href="/templates/' . e($t['slug']) . '"' . vars($style) . $extra . '>'
        . '<img decoding="async" loading="lazy" src="' . e($t['images'][0] ?? '') . '" alt="' . e($t['name'] . ' template preview') . '"/>'
        . (!empty($t['coverVideo']) ? '<video class="tpl-v" muted loop playsinline preload="none" data-src="' . e($t['coverVideo']) . '" aria-hidden="true"></video>' : '')
        . '<div class="tpl-i"><h3>' . e($t['name']) . '</h3><p class="tsub">' . e($t['sub']) . '</p><div class="badges">' . $badges . '</div></div></a>';
}

function article_meta(array $a): string
{
    return '<div class="meta"><span class="c">' . e($a['category']) . '</span><span>' . e($a['dateText']) . '</span><span>' . (int)$a['read'] . ' min read</span></div>';
}

function article_card(array $a, string $extra = ''): string
{
    return '<a class="acard rv" data-cur="Read" href="/articles/' . e($a['slug']) . '"' . $extra . '><div class="im"><img decoding="async" loading="lazy" src="' . e($a['cover']) . '" alt=""/></div>'
        . article_meta($a) . '<h3>' . e($a['title']) . '</h3><p>' . e($a['excerpt']) . '</p></a>';
}
