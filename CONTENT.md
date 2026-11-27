# Kontent bo'yicha qo'llanma

Saytdagi barcha matn va media kod ichidagi oddiy fayllarda saqlanadi. Admin panel yo'q: faylni tahrirlaysiz, saqlaysiz, GitHub'ga yuklaysiz va Vercel saytni o'zi yangilaydi. Lokal tekshirish uchun `npm run dev` ni ishga tushiring.

---

## 1. Yangi template qo'shish

Hammasi bitta faylda: **`content/templates.ts`**. `TEMPLATES` ro'yxatiga yangi yozuv qo'shing:

```ts
{
  slug: 'pistacho',                       // manzil: /templates/pistacho (kichik harf, bo'shliq o'rniga -)
  name: 'Pistacho',                       // ko'rinadigan nom
  sub: 'Fintech Template',                // qisqa tavsif (kartada va sahifa sarlavhasi ostida)
  group: 'ai',                            // filtr toifasi (pastdagi jadvalga qarang)
  cat: 'Fintech',                         // kartadagi badge
  agent: true,                            // Framer Agent template bo'lsa; bo'lmasa bu qatorni o'chiring
  url: 'https://www.framer.com/marketplace/templates/pistacho/',
  live: 'https://pistacho.framer.website/', // ixtiyoriy: "Live preview" tugmasi
  images: ['pistacho-1', 'pistacho-2', 'pistacho-3', 'pistacho-4'],
  best: 'Kimga mo\'ljallangani haqida bitta jumla.',
  description: [
    'Birinchi paragraf.',
    'Ikkinchi paragraf.',
  ],
  videos: [
    { src: '/video/pistacho-home.mp4', poster: 'pistacho-1', title: 'Home page' },
  ],
  pages: ['Home', 'About', 'Pricing', 'Contact', '404'],
},
```

**Filtr toifalari (`group`):**

| Qiymat | Katalogda |
|---|---|
| `agency` | Agency & Services |
| `ai` | AI & SaaS |
| `shop` | E‑commerce |
| `space` | Architecture & Real estate |
| `portfolio` | Portfolio |
| `launch` | Coming soon |

Yangi toifa kerak bo'lsa, `TemplateGroup` turiga va `TEMPLATE_GROUPS` ro'yxatiga qo'shing.

**Qo'shimcha maydonlar:**

- `pageCount: 12` — sahifalar nomini bilmasangiz, faqat sonini ko'rsatish uchun (`pages: []` qoldiring).
- `unit: 'sections'` — bir sahifali template'da "pages" o'rniga "sections" deb yozish uchun.

**Home sahifasida qaysi template'lar chiqadi:**

- `FEATURED` — "Latest templates" bo'limidagi 6 ta template, shu tartibda.
- `HERO_FEATURED` — hero'dagi "Featured template" tugmasi qaysi template'ga olib borishi.
- Hero'dagi "Just released" kartasi `components/home/Hero.tsx` ichida (`getTemplate('maverini')`).

Template qo'shilganda u avtomatik ravishda katalogda, filtr sonlarida, template nomlari lentasida va sitemap'da paydo bo'ladi.

---

## 2. Rasmlar

- Rasmlarni **`public/img/`** papkasiga **`.webp`** formatida qo'ying.
- `images` ro'yxatiga fayl nomini **`.webp` siz** yozing: `pistacho-1.webp` → `'pistacho-1'`.
- **Birinchi rasm — muqova:** kartalarda va galereyaning boshida chiqadi.
- Rasmlar sonida cheklov yo'q. 3–4 ta tavsiya qilinadi, istalgancha qo'shsa bo'ladi; galereya o'zi moslashadi.
- **Tavsiya etilgan o'lcham:** eni 1400–1600 px, sifat 75–80%. Galereya 16:9, kartalar 5:4 nisbatda kesib ko'rsatadi, shuning uchun muhim joyi markazda bo'lsin.
- **WebP ga o'girish:** [squoosh.app](https://squoosh.app) saytida qilish mumkin, yoki terminalda (ImageMagick o'rnatilgan bo'lsa):

```bash
magick input.jpg -resize 1600x -quality 78 public/img/pistacho-1.webp
```

---

## 3. Videolar

- Videolarni **`public/video/`** papkasiga **`.mp4`** (H.264) formatida qo'ying.
- `videos` ro'yxatiga qo'shing: `src` — video manzili, `poster` — video boshlanmasdan oldin ko'rinadigan rasm (`public/img` dagi nom), `title` — video ostidagi qisqa yozuv.
- Template'da video bo'lmasa `videos: []` qoldiring: "Videos" bo'limi o'zi yashirinadi.
- Videolar yengil bo'lsin (har biri 5–10 MB dan kam). Ovozsiz qisqa demo videolar uchun:

```bash
ffmpeg -i input.mov -vf "scale=1600:-2" -c:v libx264 -preset veryfast -crf 26 -movflags +faststart -an public/video/pistacho-home.mp4
```

- Katta yoki ko'p videolar uchun YouTube yoki Vimeo'ga yuklab, keyin `Videos.tsx` komponentiga embed qo'llab-quvvatlashini qo'shish mumkin.

---

## 4. Yangi maqola

**`content/articles/`** papkasida yangi `.md` fayl yarating. Fayl nomi maqolaning manzili bo'ladi: `my-new-article.md` → `/articles/my-new-article`.

```md
---
title: "Maqola sarlavhasi"
excerpt: "Ro'yxatda va sarlavha ostida chiqadigan bir-ikki jumlali qisqa tavsif."
category: Guides
date: 2026-12-01
cover: art7
---

Kirish paragrafi.

## Bo'lim sarlavhasi

Oddiy matn. **Qalin**, *kursiv* va [havola](https://framer.com) ishlaydi.

- Ro'yxat bandi
- Yana bir band
```

- `category` quyidagilardan biri bo'lsin: `Guides`, `Framer`, `SEO`, `Business`. Yangi toifa uchun `lib/articles.ts` dagi `ARTICLE_CATEGORIES` ga qo'shing.
- `cover` — `public/img` dagi rasm nomi (`.webp` siz). Maqola mavzusiga mos rasm tanlang.
- Maqolalar sana bo'yicha tartiblanadi; eng yangisi Articles sahifasida katta bo'lib chiqadi.
- O'qish vaqti so'zlar soniga qarab avtomatik hisoblanadi.

---

## 5. Umumiy matnlar va sozlamalar

| Nimani o'zgartirmoqchisiz | Qayerda |
|---|---|
| Email, domen, Framer profili, Instagram/Telegram havolalari | `lib/site.ts` |
| Menyudagi bandlar | `lib/site.ts` → `NAV` |
| Hero matni, statistikalar | `components/home/Hero.tsx` |
| Manifest matni | `components/home/Manifesto.tsx` |
| Bento plitkalari | `components/home/Bento.tsx` |
| Xizmatlar accordion'i | `components/home/Services.tsx` |
| Launch qadamlari | `components/launch/Timeline.tsx` |
| Launch savol-javoblari | `app/launch/page.tsx` |
| Footer havolalari | `components/ui/Footer.tsx` |
| Sayt tavsifi (SEO) | `lib/site.ts` → `description` va `app/layout.tsx` |
| Favicon | `app/icon.svg` |
| Ijtimoiy tarmoq rasmi | `public/og.png` (1200×630) |

---

## 6. Hozir vaqtinchalik bo'lgan narsalar

- **Template rasmlari:** hozircha Unsplash'dan olingan oq-qora suratlar. Haqiqiy screenshot'lar bilan almashtiring.
- **Videolar:** Maverini va Sundra'dagi videolar rasmlardan yasalgan 6 soniyalik namunalar.
- **Ijtimoiy tarmoqlar:** footer'dagi Instagram va Telegram havolalari bo'sh (`#`). `lib/site.ts` da to'ldiring.
