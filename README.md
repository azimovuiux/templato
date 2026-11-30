# Templato — templato.cv

Templato agentligining Framer template'larini sotish uchun sayt. Next.js 16 + React 19 + TypeScript'da yozilgan, barcha sahifalar oldindan statik generatsiya qilinadi (tez yuklanadi, SEO uchun yaxshi).

Kontent **admin panel** orqali boshqariladi: `/keystatic` (ochiq kodli [Keystatic](https://keystatic.com)). Admin'dan foydalanish **CONTENT.md** da yozilgan.

## Tez boshlash

Kompyuteringizda **Node.js 20 yoki undan yangi** versiya o'rnatilgan bo'lishi kerak.

```bash
npm install        # paketlarni o'rnatish (bir marta)
npm run dev        # ishlab chiqish rejimi: http://localhost:3000
npm run build      # production build (xatolarni tekshiradi)
npm run start      # build'dan keyin production serverni ishga tushirish
```

## Sahifalar

| Manzil | Nima bor |
|---|---|
| `/` | Home: hero (featured template), template nomlari lentasi, manifest, bento, xizmatlar, so'nggi template'lar va maqolalar |
| `/templates` | Barcha template'lar: toifa bo'yicha filtr, qidiruv, ikki ustunli katalog |
| `/templates/[slug]` | Bitta template: galereya, tavsif, sahifalar ro'yxati, ma'lumotlar, videolar, o'xshash template'lar |
| `/launch` | 1 kunda launch xizmati: scroll bilan to'ladigan qadamlar timeline'i, savol-javob |
| `/articles` | Maqolalar: toifa filtri, asosiy maqola va ro'yxat |
| `/articles/[slug]` | Maqola: o'qish progress chizig'i, matn, "Keep reading" |
| `/contact` | Kontakt formasi (email orqali yuboradi, sozlanmagan bo'lsa tayyor xat ko'rsatadi) |
| `/sitemap.xml`, `/robots.txt` | Avtomatik yaratiladi |
| `/keystatic` | **Admin panel**: template, maqola, sahifa matnlari va sozlamalar |

## Papkalar tuzilishi

```
app/                    Next.js App Router
  layout.tsx            Hujjat asosi: shrift, metadata, rejim skripti
  (site)/               Saytning o'zi
    layout.tsx          Navbar, footer, mobil menyu, kursor, smooth scroll (SiteChrome)
    template.tsx        Har bir sahifani o'raydi: kirish animatsiyasi va scroll reveal'lar
    page.tsx            Home
    templates/ launch/ articles/ contact/
  keystatic/            Admin panel sahifasi (/keystatic)
  api/keystatic/        Admin panel API'si
  api/contact/route.ts  Kontakt formasi uchun server endpoint
  globals.css           Barcha dizayn (light va dark rejim shu yerda)
  sitemap.ts robots.ts icon.svg not-found.tsx
components/
  ui/                   Logo, tugma, menyular, footer, SiteChrome, rejim almashtirgich, kursor
  home/ templates/ launch/ articles/ contact/
  Cards.tsx Blocks.tsx  Template va maqola kartalari, hero paneli, CTA, FAQ
content/                ADMIN TAHRIRLAYDIGAN FAYLLAR
  templates/*.json      Har bir template alohida fayl
  articles/*.md         Har bir maqola alohida fayl
  home.json launch.json settings.json
keystatic.config.tsx    Admin panel sxemasi: qaysi bo'limlar va maydonlar bor
lib/
  content.ts            Kontentni o'qish (faqat serverda)
  site.ts               Sayt sozlamalari, menyu, yordamchi funksiyalar
  options.ts            Toifalar va ikonka ro'yxatlari
  admin.ts              Admin qachon yoqilganligini belgilaydi
public/
  img/  video/          Rasm va videolar (admin yuklaganlari ham shu yerga tushadi)
  og.png                Ijtimoiy tarmoqlarda ulashilganda chiqadigan rasm
```

## Sozlamalar (.env)

`.env.example` faylidan nusxa olib `.env.local` yarating:

| O'zgaruvchi | Nima uchun |
|---|---|
| `NEXT_PUBLIC_SITE_URL` | Sayt manzili (`https://templato.cv`). Sitemap, canonical va OG havolalar uchun |
| `RESEND_API_KEY` | Ixtiyoriy. Kontakt formasi xatlarni [Resend](https://resend.com) orqali emailga yuborishi uchun |
| `CONTACT_TO_EMAIL` | Xatlar keladigan email |
| `CONTACT_FROM_EMAIL` | Jo'natuvchi nomi va manzili (Resend'da tasdiqlangan domen bo'lishi kerak) |
| `NEXT_PUBLIC_KEYSTATIC_STORAGE` | `github` bo'lsa admin GitHub rejimida ishlaydi (production uchun). Bo'sh bo'lsa lokal rejim |
| `KEYSTATIC_GITHUB_CLIENT_ID`, `KEYSTATIC_GITHUB_CLIENT_SECRET`, `KEYSTATIC_SECRET`, `NEXT_PUBLIC_KEYSTATIC_GITHUB_APP_SLUG` | GitHub rejimi uchun. Pastdagi qadamlar bilan avtomatik yaratiladi |

`RESEND_API_KEY` bo'lmasa ham forma ishlaydi: foydalanuvchiga tayyor xatni ko'rsatadi, uni email ilovasida ochish yoki nusxalash mumkin.

## Vercel'ga joylash va templato.cv domeni

1. Loyihani GitHub'ga yuklang (yangi repo).
2. [vercel.com](https://vercel.com) → **Add New → Project** → repo'ni tanlang. Framework avtomatik **Next.js** deb aniqlanadi, hech narsa o'zgartirmang.
3. **Environment Variables** bo'limiga `.env` dagi qiymatlarni kiriting (kamida `NEXT_PUBLIC_SITE_URL`).
4. **Deploy**. Bir-ikki daqiqada preview manzil beriladi.
5. **Settings → Domains** → `templato.cv` qo'shing. Vercel ko'rsatgan DNS yozuvlarini (A yoki CNAME) domen sotib olingan joydagi DNS sozlamalariga kiriting. `www.templato.cv` ni ham qo'shib, asosiy domenga yo'naltirib qo'yish tavsiya qilinadi.

Har safar GitHub'ga yangi o'zgarish yuklanganda Vercel saytni o'zi qayta build qiladi.

## cPanel'ga joylash (Setup Node.js App)

Sayt Node.js ilovasi, shuning uchun uni faqat Git orqali papkaga ko'chirishning o'zi yetmaydi. cPanel'da uni Node.js ilovasi sifatida ishga tushirish kerak:

1. **Git Version Control** repo'ni masalan `/home/<user>/templato` ga klonlaydi (`public_html` ichiga emas).
2. **Setup Node.js App → Create Application**:
   - Node.js version: **20** yoki undan yangi
   - Application mode: **Production**
   - Application root: `templato` (repo klonlangan papka)
   - Application URL: `templato.cv`
   - Application startup file: `server.js`
   - Environment variables: `NEXT_PUBLIC_SITE_URL` = `https://templato.cv`
3. **Create** tugmasini bosing, keyin **Run NPM Install** ni bosing.
4. Sahifa tepasida ko'rsatilgan buyruq bilan terminalda virtual muhitga kiring (`source /home/<user>/nodevenv/templato/20/bin/activate && cd /home/<user>/templato`), keyin build qiling: `npm run build`.
5. Setup Node.js App'da **Restart** ni bosing.

Har bir yangilanishdan keyin: cPanel Git'da **Update from Remote**, terminalda yuqoridagi virtual muhitda `npm ci && npm run build`, keyin **Restart**.

## Admin panel (Keystatic)

Admin ikki rejimda ishlaydi:

| Rejim | Qachon | Qanday saqlaydi |
|---|---|---|
| **Lokal** | `npm run dev` (standart) | Fayllar to'g'ridan-to'g'ri kompyuteringizda o'zgaradi. Keyin `git commit` va `git push` qilasiz |
| **GitHub** | Saytning o'zida, `NEXT_PUBLIC_KEYSTATIC_STORAGE=github` | GitHub akkaunt bilan kirasiz. Har bir "Save" repoga commit bo'ladi, Vercel saytni qayta build qiladi (1–2 daqiqa) |

Xavfsizlik: production'da GitHub rejimi yoqilmagan yoki uning kalitlari to'liq qo'yilmagan bo'lsa `/keystatic` va `/api/keystatic` **404** qaytaradi.  Kalitlar yetishmasa ham sayt baribir deploy bo'ladi, faqat admin yopiq turadi. Shunda hech kim login'siz fayllarni o'zgartira olmaydi. GitHub rejimida faqat repoga yozish huquqi bor GitHub foydalanuvchilari tahrirlay oladi. Yangi muharrir qo'shish uchun uni repoga collaborator qilib qo'shing.

### GitHub rejimini yoqish (bir marta)

1. Repoda `main` branch bo'lsin. Admin o'zgarishlarni default branch'ga commit qiladi, Vercel esa production'ni shu branch'dan build qiladi.
2. Kompyuteringizda `.env.local` faylida `NEXT_PUBLIC_KEYSTATIC_STORAGE=github` qo'ying va `npm run dev` ni ishga tushiring.
3. **http://localhost:3000/keystatic** ni oching. Keystatic GitHub App yaratishni taklif qiladi: ilova nomini kiriting va GitHub'da tasdiqlang. U `.env` fayliga to'rtta qiymat yozadi: `KEYSTATIC_GITHUB_CLIENT_ID`, `KEYSTATIC_GITHUB_CLIENT_SECRET`, `KEYSTATIC_SECRET`, `NEXT_PUBLIC_KEYSTATIC_GITHUB_APP_SLUG`. `.env` git'ga tushmaydi.
4. GitHub'da yaratilgan App'ni `azimovuiux/templato` repoga o'rnating (Install App → Only select repositories).
5. App sozlamalarida (**GitHub → Settings → Developer settings → GitHub Apps → ilovangiz**) **Callback URL** larga production manzilni qo'shing:
   `https://templato.cv/api/keystatic/github/oauth/callback`
6. Vercel → Project → **Settings → Environment Variables** ga o'sha to'rtta qiymatni va `NEXT_PUBLIC_KEYSTATIC_STORAGE=github` ni qo'shing. Keyin qayta deploy qiling.
7. **https://templato.cv/keystatic** → "Log in with GitHub".

Boshqa repo bilan ishlatish uchun `NEXT_PUBLIC_KEYSTATIC_REPO=owner/name` qo'ying (standart: `azimovuiux/templato`).

## Dizayn qoidalari (o'zgartirishda saqlang)

- Parallax yo'q: hech narsa scroll yoki kursorga ergashib siljimaydi (tugmalar ham).
- Tugmalar hover'da kattalashmaydi; logo hech qachon qiyshaymaydi yoki aylanmaydi.
- Appear animatsiyalar oddiy va silliq: biroz pastdan ko'tarilib, ohista paydo bo'ladi. Avval rasm, keyin matn.
- Glass effektlarda yaltirash (shine) yo'q.
- Ikonkalar faqat Lucide (`lucide-react`).
- Eyebrow yozuvlar (sarlavha ustidagi kichik label, "01 —" raqamlar), dekorativ status chip'lar va monospace shrift ishlatilmaydi.
- Hero ichida tab yoki filtr pill'lar bo'lmaydi; filtrlar hero'dan keyingi kontent qismida.
- Bitta shrift oilasi: Geist (`geist` paketi orqali saytning o'zidan yuklanadi).
- Light rejim default; dark rejim almashtirgich orqali, tanlov saqlanadi.

## Texnik eslatmalar

- **Smooth scroll:** Lenis (`components/ui/SmoothScroll.tsx`). "Reduce motion" yoqilgan bo'lsa o'chadi.
- **Sahifa o'tishi:** `app/(site)/template.tsx` yangi sahifani darhol yumshoq ko'rsatadi; navigatsiya hech qachon kutilmaydi.
- **Reveal animatsiyalar:** `.rv` (pastdan ko'tarilish) va `.clip` (rasm kartalari) klasslari. Element ko'rinish maydoniga kirganda `in` klassi qo'shiladi.
- **"View"/"Read" kursori:** `data-cur="View"` atributi bor har qanday elementda ishlaydi (`components/ui/CardCursor.tsx`).
- **Rejim:** `<html>` ga `lm` klassi qo'shiladi (light). Barcha light uslublar `globals.css` oxiridagi `.lm ...` qoidalarida.
- **Rasmlar:** oddiy `<img>` ishlatilgan (rasmlar allaqachon WebP va siqilgan). Xohlasangiz keyinroq `next/image` ga o'tkazish mumkin.
