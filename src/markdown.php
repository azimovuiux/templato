<?php
/**
 * Small, safe Markdown to HTML converter for article bodies.
 * Supports: headings (#..######), paragraphs, bullet and numbered lists, blockquotes,
 * code blocks (```), horizontal rules (---), images ![alt](src), links [text](url),
 * **bold**, *italic*, `code`. Raw HTML is always escaped.
 */
declare(strict_types=1);

function markdown(string $src): string
{
    $lines = preg_split('/\r\n|\r|\n/', $src);
    $html = '';
    $n = count($lines);
    $i = 0;
    while ($i < $n) {
        $line = $lines[$i];
        if (trim($line) === '') { $i++; continue; }

        // Code block
        if (preg_match('/^\s*```/', $line)) {
            $code = [];
            $i++;
            while ($i < $n && !preg_match('/^\s*```/', $lines[$i])) $code[] = $lines[$i++];
            $i++;
            $html .= '<pre><code>' . htmlspecialchars(implode("\n", $code), ENT_QUOTES) . '</code></pre>';
            continue;
        }
        // Heading
        if (preg_match('/^(#{1,6})\s+(.*?)\s*#*\s*$/', $line, $m)) {
            $level = strlen($m[1]);
            $html .= "<h$level>" . md_inline($m[2]) . "</h$level>";
            $i++;
            continue;
        }
        // Horizontal rule
        if (preg_match('/^\s*([-*_])(\s*\1){2,}\s*$/', $line)) {
            $html .= '<hr>';
            $i++;
            continue;
        }
        // Blockquote
        if (preg_match('/^\s*>/', $line)) {
            $quote = [];
            while ($i < $n && preg_match('/^\s*>\s?(.*)$/', $lines[$i], $m)) { $quote[] = $m[1]; $i++; }
            $html .= '<blockquote>' . markdown(implode("\n", $quote)) . '</blockquote>';
            continue;
        }
        // Lists
        if (preg_match('/^\s*([-*+]|\d+[.)])\s+/', $line, $m)) {
            $ordered = ctype_digit($m[1][0]);
            $pattern = $ordered ? '/^\s*\d+[.)]\s+(.*)$/' : '/^\s*[-*+]\s+(.*)$/';
            $items = [];
            while ($i < $n) {
                if (preg_match($pattern, $lines[$i], $m)) { $items[] = $m[1]; $i++; continue; }
                // continuation line of the previous item
                if (trim($lines[$i]) !== '' && preg_match('/^\s{2,}\S/', $lines[$i]) && $items) {
                    $items[count($items) - 1] .= ' ' . trim($lines[$i]);
                    $i++;
                    continue;
                }
                break;
            }
            $tag = $ordered ? 'ol' : 'ul';
            $html .= "<$tag>" . implode('', array_map(fn($t) => '<li>' . md_inline($t) . '</li>', $items)) . "</$tag>";
            continue;
        }
        // Paragraph: collect until a blank line or another block starts
        $para = [];
        while ($i < $n && trim($lines[$i]) !== '' && !preg_match('/^\s*(#{1,6}\s|```|>|([-*+]|\d+[.)])\s+)/', $lines[$i])) {
            $para[] = trim($lines[$i]);
            $i++;
        }
        if (!$para) { $para[] = trim($lines[$i]); $i++; }
        // A paragraph that is only an image becomes a standalone image
        $text = implode("\n", $para);
        $html .= '<p>' . str_replace("\n", ' ', md_inline($text)) . '</p>';
    }
    return $html;
}

function md_safe_url(string $url): string
{
    $url = trim($url);
    if (preg_match('/^(https?:|mailto:|tel:|\/|#)/i', $url) || !preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) return $url;
    return '#';
}

function md_inline(string $text): string
{
    $tokens = [];
    $keep = function (string $html) use (&$tokens): string {
        $tokens[] = $html;
        return "\x01" . (count($tokens) - 1) . "\x02";
    };
    // Inline code first, so nothing inside it is formatted
    $text = preg_replace_callback('/`([^`]+)`/', fn($m) => $keep('<code>' . htmlspecialchars($m[1], ENT_QUOTES) . '</code>'), $text);
    // Images and links
    $text = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)(?:\s+"[^"]*")?\)/', fn($m) => $keep(
        '<img src="' . htmlspecialchars(md_safe_url($m[2]), ENT_QUOTES) . '" alt="' . htmlspecialchars($m[1], ENT_QUOTES) . '" loading="lazy" decoding="async">'
    ), $text);
    $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)(?:\s+"[^"]*")?\)/', function ($m) use ($keep) {
        $url = md_safe_url($m[2]);
        $external = preg_match('/^https?:/i', $url) ? ' rel="noopener"' : '';
        return $keep('<a href="' . htmlspecialchars($url, ENT_QUOTES) . '"' . $external . '>') . $m[1] . $keep('</a>');
    }, $text);
    $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE);
    $text = preg_replace('/\*\*(.+?)\*\*|__(.+?)__/', '<strong>$1$2</strong>', $text);
    $text = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?!\*)|(?<!\w)_(?!\s)(.+?)(?<!\s)_(?!\w)/', '<em>$1$2</em>', $text);
    return preg_replace_callback("/\x01(\d+)\x02/", fn($m) => $tokens[(int)$m[1]], $text);
}
