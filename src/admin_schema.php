<?php
/**
 * Admin form schemas: which fields each section has.
 * Field types: text, textarea, url, number, checkbox, select, slug, date, markdown,
 *              image, video, list (strings), images (list of images), repeater (list of groups),
 *              group (nested fields), relation (one template), relations (list of templates).
 * Labels are in Uzbek (admin language); the site content itself is in English.
 */
declare(strict_types=1);

function f(string $type, string $label, array $o = []): array
{
    return ['type' => $type, 'label' => $label] + $o;
}

function schema_template(): array
{
    return [
        'name' => f('text', 'Nomi', ['required' => true]),
        'slug' => f('slug', 'Manzil (slug)', ['required' => true, 'from' => 'name', 'help' => 'Sahifa manzili: /templates/<slug>. Kichik lotin harflari, raqamlar va "-".']),
        'sort_order' => f('number', 'Tartib raqami', ['required' => true, 'default' => 100, 'help' => 'Katalog va nomlar lentasidagi o\'rni: kichik son oldinda.']),
        'published' => f('checkbox', 'Saytda ko\'rsatilsin', ['default' => true]),
        'sub' => f('text', 'Qisqa tavsif (subtitle)', ['required' => true, 'help' => 'Kartada va sarlavha ostida, masalan "Interior Design Studio Template".']),
        'group' => f('select', 'Filtr toifasi', ['options' => TEMPLATE_GROUPS, 'default' => 'agency']),
        'cat' => f('text', 'Badge', ['required' => true, 'help' => 'Kartadagi toifa yozuvi, masalan "Architecture".']),
        'agent' => f('checkbox', 'Framer Agent template'),
        'url' => f('url', 'Framer Marketplace havolasi', ['required' => true]),
        'live' => f('url', 'Live preview havolasi', ['help' => 'Ixtiyoriy. Bo\'lsa "Live preview" tugmasi chiqadi.']),
        'images' => f('images', 'Rasmlar', ['required' => true, 'help' => 'Birinchisi muqova. WebP yoki JPG, eni ~1600 px. Galereya 16:9, kartalar 5:4 kesadi.']),
        'best' => f('textarea', 'Kimlar uchun (Best for)', ['required' => true, 'help' => 'Bitta jumla. SEO tavsifi ham shu.']),
        'description' => f('list', 'Tavsif paragraflari', ['multiline' => true, 'item' => 'Paragraf']),
        'pages' => f('list', 'Sahifalar', ['item' => 'Sahifa nomi', 'help' => 'Masalan: Home, About, Contact.']),
        'pageCount' => f('number', 'Sahifalar soni', ['help' => 'Ixtiyoriy: faqat soni ma\'lum bo\'lsa (Sahifalar ro\'yxatini bo\'sh qoldiring).']),
        'unit' => f('select', 'Hisoblash birligi', ['options' => ['pages' => 'Sahifalar', 'sections' => 'Bo\'limlar (bir sahifali template)'], 'default' => 'pages']),
        'videos' => f('repeater', 'Videolar', ['item' => 'Video', 'title_field' => 'title', 'fields' => [
            'title' => f('text', 'Video ostidagi yozuv', ['required' => true]),
            'src' => f('video', 'Video fayl (MP4)', ['required' => true]),
            'poster' => f('image', 'Poster rasm', ['required' => true, 'help' => 'Video boshlanishidan oldin ko\'rinadi.']),
        ]]),
    ];
}

function schema_article(): array
{
    return [
        'title' => f('text', 'Sarlavha', ['required' => true]),
        'slug' => f('slug', 'Manzil (slug)', ['required' => true, 'from' => 'title', 'help' => 'Sahifa manzili: /articles/<slug>.']),
        'published' => f('checkbox', 'Saytda ko\'rsatilsin', ['default' => true]),
        'category' => f('select', 'Toifa', ['options' => array_combine(ARTICLE_CATEGORIES, ARTICLE_CATEGORIES), 'default' => 'Guides']),
        'date' => f('date', 'Sana', ['required' => true]),
        'excerpt' => f('textarea', 'Qisqa tavsif', ['required' => true, 'help' => 'Kartalarda va qidiruv natijalarida chiqadi.']),
        'cover' => f('image', 'Muqova rasmi', ['required' => true, 'help' => 'Maqola mavzusiga mos rasm.']),
        'body' => f('markdown', 'Matn', ['required' => true]),
    ];
}

function schema_settings(): array
{
    return [
        'description' => f('textarea', 'Sayt tavsifi (SEO)', ['required' => true]),
        'email' => f('text', 'Kontakt email', ['required' => true]),
        'framerProfile' => f('url', 'Framer profili havolasi', ['required' => true]),
        'social' => f('repeater', 'Ijtimoiy tarmoqlar (footer)', ['item' => 'Havola', 'title_field' => 'label', 'fields' => [
            'label' => f('text', 'Nomi', ['required' => true]),
            'href' => f('url', 'Havola', ['required' => true]),
        ]]),
        'contactLead' => f('textarea', 'Kontakt sahifasi: kirish matni', ['required' => true]),
        'contactTopics' => f('list', 'Kontakt formasi mavzulari', ['item' => 'Mavzu']),
        'contactSteps' => f('list', 'Kontakt sahifasi: "What happens next"', ['item' => 'Qadam']),
    ];
}

function schema_home(): array
{
    return [
        'hero' => f('group', 'Hero (birinchi ekran)', ['fields' => [
            'line1' => f('text', 'Sarlavha, 1-qator', ['required' => true]),
            'line2' => f('text', 'Sarlavha, 2-qator', ['required' => true]),
            'sup' => f('text', 'Sarlavhadan keyingi kichik yozuv', ['help' => 'Masalan (\'26).']),
            'lead' => f('textarea', 'Kirish matni', ['required' => true]),
            'note' => f('textarea', 'O\'ng tomondagi qisqa yozuv'),
            'image' => f('image', 'Hero rasmi', ['required' => true]),
            'featured' => f('relation', '"Featured template" tugmasi', ['required' => true]),
            'justReleased' => f('relation', '"Just released" kartasi', ['required' => true]),
            'thumbs' => f('images', 'Statistika kartasidagi kichik rasmlar'),
            'launchImage' => f('image', 'Launch kartasi rasmi', ['required' => true]),
            'launchValue' => f('text', 'Launch kartasi qiymati', ['required' => true]),
            'launchLabel' => f('text', 'Launch kartasi yozuvi', ['required' => true]),
        ]]),
        'manifesto' => f('group', 'Manifest', ['fields' => [
            'text' => f('textarea', 'Asosiy matn', ['required' => true, 'help' => 'Scroll qilinganda so\'zlar birma-bir yonadi.']),
            'sub' => f('text', 'Ostidagi qator'),
            'subMuted' => f('text', 'Shu qatorning xira davomi'),
        ]]),
        'bento' => f('group', 'Bento plitkalari', ['fields' => [
            'title' => f('text', 'Sarlavha', ['required' => true]),
            'text' => f('textarea', 'Matn', ['required' => true]),
            'avatars' => f('images', 'Kichik dumaloq rasmlar'),
            'image' => f('image', 'Katta rasm', ['required' => true]),
            'highlightLabel' => f('text', 'Yutuq kartasi: yorlig\'i', ['required' => true]),
            'highlightValue' => f('text', 'Yutuq kartasi: qiymati', ['required' => true]),
            'highlightText' => f('textarea', 'Yutuq kartasi: matni', ['required' => true, 'help' => 'Faqat haqiqiy faktlar yozing.']),
            'launchValue' => f('text', 'Launch kartasi qiymati', ['required' => true]),
            'launchText' => f('textarea', 'Launch kartasi matni', ['required' => true]),
            'featuresTitle' => f('text', 'Imkoniyatlar sarlavhasi', ['required' => true]),
            'features' => f('repeater', 'Imkoniyatlar', ['item' => 'Imkoniyat', 'title_field' => 'title', 'fields' => [
                'icon' => f('select', 'Ikonka', ['options' => ['database' => 'Database', 'phone' => 'Telefon', 'search' => 'Qidiruv', 'sparkles' => 'Uchqun', 'layout' => 'Layout', 'globe' => 'Globus'], 'default' => 'sparkles']),
                'title' => f('text', 'Sarlavha', ['required' => true]),
                'text' => f('textarea', 'Matn', ['required' => true]),
            ]]),
        ]]),
        'services' => f('group', 'Xizmatlar', ['fields' => [
            'title' => f('textarea', 'Sarlavha', ['required' => true, 'help' => 'Har bir yangi qator saytda ham yangi qatordan chiqadi.']),
            'text' => f('textarea', 'Matn', ['required' => true]),
            'categories' => f('list', 'Toifa havolalari', ['item' => 'Toifa']),
            'items' => f('repeater', 'Xizmatlar ro\'yxati', ['item' => 'Xizmat', 'title_field' => 'title', 'fields' => [
                'title' => f('text', 'Sarlavha', ['required' => true]),
                'short' => f('text', 'Qisqa matn', ['required' => true]),
                'text' => f('textarea', 'To\'liq matn', ['required' => true]),
                'pics' => f('images', 'Rasmlar'),
                'href' => f('text', 'Havola manzili', ['required' => true, 'help' => 'Masalan /templates']),
                'link' => f('text', 'Havola matni', ['required' => true]),
            ]]),
        ]]),
        'featured' => f('relations', '"Latest templates" bo\'limidagi template\'lar', ['help' => 'Bosh sahifada shu tartibda chiqadi.']),
    ];
}

function schema_launch(): array
{
    return [
        'lead' => f('textarea', 'Kirish matni', ['required' => true]),
        'stepsTitle' => f('text', 'Qadamlar sarlavhasi', ['required' => true]),
        'stepsText' => f('textarea', 'Qadamlar kirish matni', ['required' => true]),
        'steps' => f('repeater', 'Qadamlar', ['item' => 'Qadam', 'title_field' => 'title', 'fields' => [
            'icon' => f('select', 'Ikonka', ['options' => ['template' => 'Template', 'upload' => 'Papka yuklash', 'wand' => 'Sehrli tayoqcha', 'globe' => 'Globus', 'rocket' => 'Raketa', 'check' => 'Belgi', 'message' => 'Xabar', 'palette' => 'Palitra'], 'default' => 'check']),
            'title' => f('text', 'Sarlavha', ['required' => true]),
            'text' => f('textarea', 'Matn', ['required' => true]),
            'chips' => f('list', 'Teglar', ['item' => 'Teg']),
            'linkHref' => f('text', 'Havola manzili', ['help' => 'Ixtiyoriy, masalan /templates']),
            'linkLabel' => f('text', 'Havola matni'),
        ]]),
        'faqTitle' => f('text', 'Savol-javob sarlavhasi', ['required' => true]),
        'faqIntro' => f('text', 'Savol-javob kirish matni', ['required' => true]),
        'faq' => f('repeater', 'Savollar', ['item' => 'Savol', 'title_field' => 'q', 'fields' => [
            'q' => f('text', 'Savol', ['required' => true]),
            'a' => f('textarea', 'Javob', ['required' => true]),
        ]]),
        'ctaTitle' => f('text', 'Pastki banner sarlavhasi', ['required' => true]),
        'ctaText' => f('textarea', 'Pastki banner matni', ['required' => true]),
    ];
}
