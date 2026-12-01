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

/** SEO fields shared by templates, articles and pages (folded by default) */
function seo_group(string $what): array
{
    return f('group', 'SEO (Google uchun)', ['collapsed' => true, 'help' => 'Ixtiyoriy. Bo\'sh qolsa, sarlavha va tavsif avtomatik olinadi.', 'fields' => [
        'title' => f('text', 'SEO sarlavha', ['max' => 70, 'help' => 'Google natijalarida chiqadigan sarlavha. 50–60 belgi ideal. Bo\'sh qolsa: ' . $what . '.']),
        'description' => f('textarea', 'SEO tavsif', ['max' => 170, 'help' => 'Google natijalarida sarlavha ostidagi matn. 140–160 belgi ideal.']),
        'image' => f('image', 'Ulashish rasmi (Open Graph)', ['help' => 'Telegram, Facebook, LinkedIn\'da ulashilganda chiqadi. 1200×630 tavsiya. Bo\'sh qolsa, muqova rasm ishlatiladi.']),
        'noindex' => f('checkbox', 'Google\'da ko\'rsatilmasin (noindex)', ['help' => 'Faqat maxsus holatlar uchun. Odatda belgilanmaydi.']),
    ]]);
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
        'images' => f('images', 'Rasmlar', ['required' => true, 'help' => 'Birinchisi muqova. Tartibni sudrab o\'zgartiring. WebP yoki JPG, eni ~1600 px. Galereya 16:9, kartalar 5:4 kesadi.']),
        'price' => f('number', 'Narx (USD)', ['default' => 0, 'help' => 'Framer Marketplace\'dagi narx. 0 = bepul.']),
        'author' => f('text', 'Muallif', ['help' => 'Framer\'dagi muallif, masalan "Mahmud Azimov". Template sahifasida ko\'rsatiladi.']),
        'coverVideo' => f('video', 'Video muqova', ['help' => 'Ixtiyoriy. Kartaga sichqoncha kelganda o\'ynaydi va template sahifasida birinchi rasm ustida aylanadi. Qisqa (5–15 s), ovozsiz MP4, 1280–1600 px, 2–6 MB.']),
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
        'seo' => seo_group('"Nomi — Qisqa tavsif"'),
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
        'seo' => seo_group('maqola sarlavhasi'),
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
        'seo' => f('group', 'SEO: sahifalar sarlavhasi va tavsifi', ['help' => 'Google natijalarida chiqadigan matnlar. Bo\'sh qolsa standart matn ishlatiladi.', 'fields' => [
            'homeTitle' => f('text', 'Bosh sahifa: sarlavha', ['max' => 70, 'help' => '50–60 belgi. Masalan: Templato — Premium Framer Templates']),
            'homeDescription' => f('textarea', 'Bosh sahifa: tavsif', ['max' => 170]),
            'templatesTitle' => f('text', 'Templates sahifasi: sarlavha', ['max' => 70]),
            'templatesDescription' => f('textarea', 'Templates sahifasi: tavsif', ['max' => 170]),
            'articlesTitle' => f('text', 'Articles sahifasi: sarlavha', ['max' => 70]),
            'articlesDescription' => f('textarea', 'Articles sahifasi: tavsif', ['max' => 170]),
            'contactTitle' => f('text', 'Contact sahifasi: sarlavha', ['max' => 70]),
            'contactDescription' => f('textarea', 'Contact sahifasi: tavsif', ['max' => 170]),
            'ogImage' => f('image', 'Standart ulashish rasmi', ['help' => '1200×630. Bo\'sh qolsa /og.png ishlatiladi.']),
        ]]),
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
            'featured' => f('relation', 'Hero template\'i', ['required' => true, 'help' => 'Hero\'da shu template ko\'rsatiladi va "Featured template" tugmasi unga olib boradi. Pastda rasm yoki video yuklamasangiz, template\'ning birinchi rasmi chiqadi.']),
            'image' => f('image', 'O\'z rasmingiz (ixtiyoriy)', ['help' => 'Yuklasangiz, template rasmi o\'rniga shu chiqadi. Kamida 1920 px eni, gorizontal.']),
            'video' => f('video', 'O\'z videongiz (ixtiyoriy)', ['help' => 'Yuklasangiz, rasm ustida ovozsiz takrorlanib o\'ynaydi. Qisqa (6–15 s), 1920 px, 3–8 MB MP4.']),
            'preview' => f('hero_preview', 'Saytda hozir shunday ko\'rinadi'),
            'newTemplates' => f('relations', '"New templates" kartasi', ['item' => 'Template', 'help' => 'Hero\'ning o\'ng pastidagi kartada navbat bilan almashib turadi (3–4 ta yaxshi). Bo\'sh qolsa, oxirgi qo\'shilgan 4 ta template chiqadi.']),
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
        'seo' => seo_group('"Launch in 1 day"'),
    ];
}
