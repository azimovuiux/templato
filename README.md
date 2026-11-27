# Templato — templato.cv

Templato agentligining Framer template'larini sotish uchun sayt. Next.js 16 + React 19 + TypeScript'da yozilgan, barcha sahifalar oldindan statik generatsiya qilinadi (tez yuklanadi, SEO uchun yaxshi).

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

## Papkalar tuzilishi

```
app/                    Sahifalar (Next.js App Router)
  layout.tsx            Umumiy qism: shrift, metadata, navbar, footer, mobil menyu, kursor
  template.tsx          Har bir sahifani o'raydi: kirish animatsiyasi va scroll reveal'lar
  globals.css           Barcha dizayn (light va dark rejim shu yerda)
  page.tsx              Home
  templates/            Katalog va template sahifasi
  launch/  articles/  contact/
  api/contact/route.ts  Kontakt formasi uchun server endpoint
  sitemap.ts robots.ts icon.svg not-found.tsx
components/
  ui/                   Logo, tugma, menyular, footer, rejim almashtirgich, smooth scroll, kursor
  home/                 Home bo'limlari
  templates/            Katalog, galereya, videolar
  launch/ articles/ contact/
  Cards.tsx Blocks.tsx  Template va maqola kartalari, hero paneli, CTA, FAQ
content/
  templates.ts          BARCHA template'lar shu yerda
  articles/*.md         Har bir maqola alohida Markdown fayl
lib/
  site.ts               Sayt sozlamalari: domen, email, menyu, ijtimoiy tarmoqlar
  articles.ts           Maqolalarni o'qish
public/
  img/                  Rasmlar (.webp)
  video/                Videolar (.mp4)
  og.png                Ijtimoiy tarmoqlarda ulashilganda chiqadigan rasm
```

Kontentni (template, rasm, video, maqola) qanday qo'shish va o'zgartirish **CONTENT.md** faylida batafsil yozilgan.

## Sozlamalar (.env)

`.env.example` faylidan nusxa olib `.env.local` yarating:

| O'zgaruvchi | Nima uchun |
|---|---|
| `NEXT_PUBLIC_SITE_URL` | Sayt manzili (`https://templato.cv`). Sitemap, canonical va OG havolalar uchun |
| `RESEND_API_KEY` | Ixtiyoriy. Kontakt formasi xatlarni [Resend](https://resend.com) orqali emailga yuborishi uchun |
| `CONTACT_TO_EMAIL` | Xatlar keladigan email |
| `CONTACT_FROM_EMAIL` | Jo'natuvchi nomi va manzili (Resend'da tasdiqlangan domen bo'lishi kerak) |

`RESEND_API_KEY` bo'lmasa ham forma ishlaydi: foydalanuvchiga tayyor xatni ko'rsatadi, uni email ilovasida ochish yoki nusxalash mumkin.

## Vercel'ga joylash va templato.cv domeni

1. Loyihani GitHub'ga yuklang (yangi repo).
2. [vercel.com](https://vercel.com) → **Add New → Project** → repo'ni tanlang. Framework avtomatik **Next.js** deb aniqlanadi, hech narsa o'zgartirmang.
3. **Environment Variables** bo'limiga `.env` dagi qiymatlarni kiriting (kamida `NEXT_PUBLIC_SITE_URL`).
4. **Deploy**. Bir-ikki daqiqada preview manzil beriladi.
5. **Settings → Domains** → `templato.cv` qo'shing. Vercel ko'rsatgan DNS yozuvlarini (A yoki CNAME) domen sotib olingan joydagi DNS sozlamalariga kiriting. `www.templato.cv` ni ham qo'shib, asosiy domenga yo'naltirib qo'yish tavsiya qilinadi.

Har safar GitHub'ga yangi o'zgarish yuklanganda Vercel saytni o'zi qayta build qiladi.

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
- **Sahifa o'tishi:** `app/template.tsx` yangi sahifani darhol yumshoq ko'rsatadi; navigatsiya hech qachon kutilmaydi.
- **Reveal animatsiyalar:** `.rv` (pastdan ko'tarilish) va `.clip` (rasm kartalari) klasslari. Element ko'rinish maydoniga kirganda `in` klassi qo'shiladi.
- **"View"/"Read" kursori:** `data-cur="View"` atributi bor har qanday elementda ishlaydi (`components/ui/CardCursor.tsx`).
- **Rejim:** `<html>` ga `lm` klassi qo'shiladi (light). Barcha light uslublar `globals.css` oxiridagi `.lm ...` qoidalarida.
- **Rasmlar:** oddiy `<img>` ishlatilgan (rasmlar allaqachon WebP va siqilgan). Xohlasangiz keyinroq `next/image` ga o'tkazish mumkin.
