# Admin panel bo'yicha qo'llanma

Saytdagi barcha kontent **https://templato.cv/admin** orqali boshqariladi. O'zgarishlar saqlangan zahoti saytda ko'rinadi: build yoki deploy kutish shart emas.

Birinchi kirish (admin hisobini yaratish) README.md dagi "Plesk'ga o'rnatish" bo'limida.

## Bo'limlar

| Bo'lim | Nima qilinadi |
|---|---|
| **Bosh panel** | Template, maqola va o'qilmagan xabarlar soni, so'nggi xabarlar, tezkor tugmalar |
| **Template'lar** | Template qo'shish, tahrirlash, yashirish, o'chirish |
| **Maqolalar** | Maqola yozish, tahrirlash, yashirish, o'chirish |
| **Bosh sahifa** | Hero, manifest, bento, xizmatlar, "Latest templates" ro'yxati |
| **Launch sahifasi** | Kirish matni, qadamlar, savol-javoblar, pastki banner |
| **Sozlamalar** | Sayt tavsifi (SEO), kontakt email, Framer profili, ijtimoiy tarmoqlar, kontakt sahifasi matnlari |
| **Xabarlar** | Kontakt formasidan kelgan xabarlar. Email yetib bormasa ham bu yerda saqlanadi |
| **Foydalanuvchilar** | Admin'ga kira oladiganlar, yangi foydalanuvchi qo'shish, parolni o'zgartirish |

Majburiy maydonlar `*` bilan belgilangan. Xato bo'lsa, maydon qizil bo'ladi va saqlanmaydi.

## Template qo'shish

**Template'lar → Yangi template**.

- **Nomi** yozilganda **manzil (slug)** o'zi to'ladi: `/templates/<slug>`. Keyin o'zgartirsangiz, eski havola ishlamay qoladi (bosh sahifadagi havolalar avtomatik yangilanadi).
- **Tartib raqami**: katalogdagi o'rni, kichik son oldinda. Hozirgilar 10, 20, 30... qilib qo'yilgan, orasiga 15 kabi son bilan qo'shish mumkin.
- **Saytda ko'rsatilsin** belgisini olib tashlasangiz, template saytdan yashiriladi, lekin o'chmaydi.
- **Rasmlar**: "Rasm qo'shish" → fayl tanlang. **Birinchi rasm muqova** (kartalar va galereya boshi). Tartibni ↑ ↓ tugmalari bilan o'zgartirasiz.
- **Tavsif paragraflari**, **Sahifalar**: har biri alohida qator, "qo'shish" tugmasi bilan.
- **Videolar**: "Video qo'shish" → yozuv, MP4 fayl va poster rasm.

Bosh sahifada ko'rsatish uchun: **Bosh sahifa → "Latest templates" bo'limidagi template'lar** ga qo'shing.

**Rasmlar:** WebP yoki JPG, eni 1400–1600 px. Galereya 16:9, kartalar 5:4 nisbatda kesadi, shuning uchun muhim joyi markazda bo'lsin. Katta fayllarni [squoosh.app](https://squoosh.app) da siqib oling. Bitta rasm 8 MB gacha.

**Videolar:** MP4 (H.264), qisqa va siqilgan, 60 MB gacha. Server chegarasi kichik bo'lsa, README dagi PHP sozlamalarini qarang.

## Maqola yozish

**Maqolalar → Yangi maqola**. Sarlavha, toifa, sana, qisqa tavsif, muqova rasmi va matn.

Matn oddiy belgilar bilan formatlanadi ("Ko'rib chiqish" tugmasi natijani ko'rsatadi):

| Yozasiz | Saytda |
|---|---|
| `## Bo'lim sarlavhasi` | Sarlavha |
| `**qalin**`, `*kursiv*` | **qalin**, *kursiv* |
| `[havola matni](https://framer.com)` | Havola |
| `- band` (har biri yangi qatordan) | Ro'yxat |
| `1. band` | Raqamli ro'yxat |
| `> iqtibos` | Iqtibos |

Paragraflar orasida bo'sh qator qoldiring. Matn ichiga rasm qo'shish uchun "Rasm yuklab, matnga qo'shish" tugmasini bosing.

Maqolalar sana bo'yicha tartiblanadi, eng yangisi Articles sahifasida katta bo'lib chiqadi. O'qish vaqti avtomatik hisoblanadi.

## Muhim

- Faqat haqiqiy faktlarni yozing: soxta statistika, sharhlar yoki da'volar qo'shmang.
- Bento'dagi **"#1" plitkasi** "Louver" template'i haqida yozilgan, lekin bunday template katalogda yo'q. **Bosh sahifa → Bento** da haqiqiy faktga almashtiring.
- Template rasmlari hozircha Unsplash'dan olingan namunalar; haqiqiy screenshot'lar bilan almashtiring.
- O'chirilgan rasm fayllari serverda qoladi (`public/uploads`), ular hech narsaga xalaqit bermaydi.

## Admin'da yo'q, kodda o'zgaradigan narsalar

| Nima | Qayerda |
|---|---|
| Admin maydonlari (yangi maydon qo'shish) | `src/admin_schema.php` |
| Filtr toifalari, maqola toifalari, menyu | `src/content.php` |
| Ichki sahifalarning katta sarlavhalari (ALL TEMPLATES, LET'S TALK...) | `src/site.php` |
| Dizayn (ranglar, o'lchamlar, animatsiya) | `public/assets/site.css`, `public/assets/site.js` |
| Favicon / ijtimoiy tarmoq rasmi | `public/icon.svg` / `public/og.png` (1200×630) |
