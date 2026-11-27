# Kontent bo'yicha qo'llanma (admin panel)

Saytdagi template'lar, maqolalar, bosh sahifa va Launch sahifasi matnlari, sayt sozlamalari **admin panel** orqali tahrirlanadi. Admin panel ochiq kodli [Keystatic](https://keystatic.com) asosida qurilgan. Ma'lumotlar bazasi yo'q: hamma narsa shu repodagi fayllarda saqlanadi.

- **Kompyuterda:** `npm run dev` → **http://localhost:3000/keystatic**. Saqlaganingizda fayllar kompyuteringizda o'zgaradi. Keyin ularni GitHub'ga yuklaysiz.
- **Saytning o'zida:** **https://templato.cv/keystatic** (GitHub rejimi sozlangandan keyin, README.md ga qarang). GitHub akkaunt bilan kirasiz. Har bir "Save" GitHub'ga commit bo'ladi, Vercel saytni 1–2 daqiqada yangilaydi.

Admin menyusi:

| Bo'lim | Nima tahrirlanadi | Fayl |
|---|---|---|
| **Templates** | Barcha template'lar | `content/templates/<slug>.json` |
| **Articles** | Maqolalar | `content/articles/<slug>.md` |
| **Home page** | Hero, manifest, bento, xizmatlar, "Latest templates" ro'yxati | `content/home.json` |
| **Launch page** | Kirish matni, qadamlar, savol-javob, pastki banner | `content/launch.json` |
| **Site settings** | Email, Framer profili, ijtimoiy tarmoqlar, kontakt sahifasi matnlari | `content/settings.json` |

Yuklangan rasmlar `public/img/...` ga, videolar `public/video/...` ga avtomatik joylanadi va nomlanadi. Fayl nomlari haqida o'ylash shart emas.

---

## 1. Yangi template qo'shish

**Templates → Add**. Maydonlar:

| Maydon | Izoh |
|---|---|
| Name / URL slug | Nom va manzil (`/templates/<slug>`). Slug nomdan avtomatik yasaladi |
| Order | Katalogdagi o'rni: kichik son oldinda (hozirgilar 10, 20, 30... qilib qo'yilgan, orasiga 15 kabi son bilan qo'shish mumkin) |
| Subtitle | Qisqa tavsif: kartada va sahifa sarlavhasi ostida |
| Filter category | Katalog filtri (Agency, AI & SaaS, E‑commerce...) |
| Badge | Kartadagi toifa yozuvi |
| Framer Agent template | Belgilansa "Agent template" badge'i chiqadi |
| Framer Marketplace link / Live preview link | Tugmalar uchun havolalar. Live preview ixtiyoriy |
| Images | Rasmlar. **Birinchisi muqova.** Tartibni sudrab o'zgartirish mumkin |
| Best for | Kimga mo'ljallangani, bitta jumla. SEO tavsifi ham shu |
| Description | Har bir band alohida paragraf |
| Pages / Page count / Count as | Sahifalar nomlari, yoki faqat soni. Bir sahifali template uchun "Sections" |
| Videos | Video fayl (MP4), poster rasm va qisqa yozuv. Bo'sh bo'lsa "Videos" bo'limi chiqmaydi |

Template saqlanganda u avtomatik katalogda, filtr sonlarida, nomlar lentasida va sitemap'da paydo bo'ladi. Bosh sahifada ko'rsatish uchun **Home page → "Latest templates" grid** ga qo'shing.

**Rasmlar:** WebP, eni 1400–1600 px, sifat 75–80%. Galereya 16:9, kartalar 5:4 nisbatda kesadi, muhim joyi markazda bo'lsin. JPG/PNG ni WebP ga [squoosh.app](https://squoosh.app) da o'girish mumkin.

**Videolar:** yengil bo'lsin (har biri 5–10 MB dan kam). Ovozsiz qisqa demo uchun:

```bash
ffmpeg -i input.mov -vf "scale=1600:-2" -c:v libx264 -preset veryfast -crf 26 -movflags +faststart -an home.mp4
```

---

## 2. Yangi maqola

**Articles → Add**. Chap tomonda matn muharriri (sarlavhalar, qalin/kursiv, ro'yxatlar, havolalar, iqtibos, rasm), o'ng tomonda: sarlavha, slug, qisqa tavsif (excerpt), toifa, sana va muqova rasmi.

- Maqolalar sana bo'yicha tartiblanadi, eng yangisi Articles sahifasida katta bo'lib chiqadi.
- O'qish vaqti so'zlar soniga qarab avtomatik hisoblanadi.
- Muqova rasmi maqola mavzusiga mos bo'lsin.

---

## 3. Sahifa matnlari va sozlamalar

- **Home page:** hero (sarlavha qatorlari, kirish matni, rasm, "Featured template" va "Just released" template'lari), manifest, bento plitkalari, xizmatlar accordion'i, bosh sahifadagi template'lar ro'yxati.
- **Launch page:** kirish matni, qadamlar (ikonka, matn, teglar, havola), savol-javoblar, pastki banner.
- **Site settings:** kontakt emaili, Framer profili, footer'dagi ijtimoiy tarmoqlar, kontakt sahifasi kirish matni, forma mavzulari va "What happens next" qadamlari.

Faqat haqiqiy faktlarni yozing: soxta statistika, sharhlar yoki da'volar qo'shmang.

---

## 4. Admin'da yo'q, kodda o'zgaradigan narsalar

| Nima | Qayerda |
|---|---|
| Filtr toifalari ro'yxati, maqola toifalari, ikonka variantlari | `lib/options.ts` |
| Admin maydonlari (yangi maydon qo'shish) | `keystatic.config.tsx` |
| Menyudagi bandlar | `lib/site.ts` → `NAV` |
| Ichki sahifalarning katta sarlavhalari (ALL TEMPLATES, LET'S TALK...) | `app/(site)/.../page.tsx` |
| Footer havolalari | `components/ui/Footer.tsx` |
| Favicon / ijtimoiy tarmoq rasmi | `app/icon.svg` / `public/og.png` (1200×630) |

---

## 5. Hozir vaqtinchalik bo'lgan narsalar

- **Template rasmlari:** hozircha Unsplash'dan olingan oq-qora suratlar. Haqiqiy screenshot'lar bilan admin orqali almashtiring.
- **Videolar:** Maverini va Sundra'dagi videolar rasmlardan yasalgan 6 soniyalik namunalar.
- **Bento'dagi "#1" plitkasi:** "Louver" template'i haqida yozilgan, lekin bunday template katalogda yo'q. **Home page → Bento** da haqiqiy faktga almashtiring.
- **Ijtimoiy tarmoqlar:** Instagram va Telegram havolalari bo'sh edi, olib tashlandi. **Site settings → Social links** ga qo'shing.
