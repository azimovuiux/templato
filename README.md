# Templato — templato.cv

Templato agentligining Framer template'larini sotish uchun sayt. **PHP 8.1+ va MySQL** da yozilgan, oddiy hostingda (Plesk, cPanel) ishlaydi. Node.js, Composer yoki build qilish kerak emas.

- **Sayt:** template'lar katalogi, template sahifalari, 1 kunda launch xizmati, maqolalar, kontakt formasi.
- **Admin panel:** `templato.cv/admin` (o'zbek tilida). Qanday ishlatish **CONTENT.md** da.
  - Kontent: template'lar (sudrab tartiblash, ommaviy amallar, nusxa olish, tez yaratish, video muqova), maqolalar, bosh sahifa (hero videosi bilan), Launch sahifasi.
  - Import: CSV, Excel (.xlsx) yoki ZIP (jadval + rasmlar yoki faqat papkalar) orqali ko'p template'ni birdaniga qo'shish.
  - Lead'lar (CRM): holatlar, kanban doska (sudrab), mas'ul, summa, izohlar tarixi, manba (sahifa, referrer, UTM), CSV eksport.
  - Statistika: saytning o'z statistikasi (cookie'siz), GA4 va Search Console hisobotlari admin ichida.
  - Foydalanuvchilar: rollar (Admin, Muharrir, Menejer), faollashtirish, faoliyat jurnali.
  - SEO: har bir sahifa, template va maqola uchun SEO sarlavha/tavsif/rasm, JSON-LD, sitemap (rasmlar bilan), RSS.

## Sahifalar

| Manzil | Nima bor |
|---|---|
| `/` | Home: hero, template nomlari lentasi, manifest, bento, xizmatlar, so'nggi template'lar va maqolalar |
| `/templates` | Barcha template'lar: toifa bo'yicha filtr va qidiruv |
| `/templates/<slug>` | Bitta template: galereya, tavsif, sahifalar, videolar, o'xshash template'lar |
| `/launch` | 1 kunda launch xizmati: qadamlar, savol-javob |
| `/articles`, `/articles/<slug>` | Maqolalar ro'yxati va maqola |
| `/contact` | Kontakt formasi: xabar bazaga saqlanadi (admin'da ko'rinadi) va emailga yuboriladi |
| `/sitemap.xml`, `/robots.txt`, `/feed.xml` | Avtomatik yaratiladi (sitemap rasmlar bilan, RSS maqolalar uchun) |
| `/admin` | Admin panel (login bilan) |

## Plesk'ga o'rnatish (bir marta)

1. **Ma'lumotlar bazasi.** Plesk → *Базы данных* → *Добавить базу данных*: baza nomi (masalan `templato`), foydalanuvchi va parol yarating. Jadvallar avtomatik yaratiladi, hech narsa import qilish shart emas.
2. **Git.** Plesk → *Git*: repo `httpdocs` ga deploy qilinadi (bu allaqachon ulangan).
3. **Document root.** Plesk → *Хостинг и DNS* → *Настройки хостинга* → **Корневой каталог документов** (Document root) ni `httpdocs/public` qilib qo'ying va saqlang.
   Agar buni o'zgartirib bo'lmasa, repo ildizidagi `.htaccess` so'rovlarni o'zi `public/` ga yo'naltiradi va kod hamda sozlamalarni yopib turadi. Shunda ham ishlaydi, lekin `public` qilib qo'yish xavfsizroq.
4. **PHP versiyasi.** *PHP* bo'limida 8.1 yoki undan yangi (hozir 8.2 turibdi, bu yaxshi). Video yuklash uchun **PHP Settings** da `upload_max_filesize` va `post_max_size` ni kamida `64M` qiling.
5. **config.php.** Plesk → *Файлы* → `httpdocs` papkasida `config.example.php` dan nusxa olib, nomini `config.php` qiling va ochib to'ldiring:
   - `db` — 1-qadamdagi baza nomi, foydalanuvchi va parol (`host` odatda `localhost`);
   - `setup_key` — o'zingiz o'ylab topgan uzun maxfiy ibora (birinchi admin hisobini yaratish uchun);
   - `mail_to` — kontakt formasi xatlari keladigan email; `mail_from` — o'z domeningizdagi manzil (`hello@templato.cv`).
   `config.php` git'ga tushmaydi, shuning uchun `git pull` uni hech qachon o'chirmaydi.
6. **Uploads papkasi.** `httpdocs/public/uploads` papkasiga yozish ruxsati bo'lsin (Plesk'da odatda bor). Admin yuklagan rasm va videolar shu yerga tushadi. Import vaqtinchalik fayllarni repo ichidagi `storage/` papkasiga yozadi (o'zi yaratiladi, git'da emas, brauzerdan yopiq). Import fayli brauzerdan 1 MB'lik bo'laklarda yuboriladi, shuning uchun PHP'ning yuklash chegarasi unga ta'sir qilmaydi.
7. **Birinchi admin.** `https://templato.cv/admin` ni oching. Setup sahifasi chiqadi: `setup_key`, login va parol (kamida 10 belgi) kiriting. Shundan keyin setup sahifasi o'z-o'zidan yopiladi.
8. **SSL.** Plesk → *SSL/TLS-сертификаты* → Let's Encrypt: `templato.cv` va `www.templato.cv` ni belgilang. `www` manzil avtomatik `templato.cv` ga yo'naltiriladi.
9. **HTTP → HTTPS (SEO uchun muhim).** Plesk → *Хостинг и DNS* → *Настройки хостинга* → **"Постоянное SEO-безопасное перенаправление 301 с HTTP на HTTPS"** ni yoqing.
10. **PHP kengaytmalari.** Odatda Plesk'da yoqilgan bo'ladi: `pdo_mysql`, `mbstring`, `fileinfo`, `zip` (Excel va ZIP import uchun), `simplexml`, `curl` va `openssl` (Google hisobotlari uchun). Biror kengaytma yo'q bo'lsa, admin tegishli joyda aniq xabar chiqaradi.
11. **Google.** Admin → *Integratsiyalar* sahifasida qadamma-qadam yo'riqnoma bor: GA4, Search Console, Bing, Yandex.

## Yangilash

Kod GitHub'ga push qilingach: Plesk → *Git* → **Pull updates** (yoki avtomatik deploy yoqilgan bo'lsa, o'zi tortadi). Build kerak emas, darhol ishlaydi.

Admin'da kiritilgan kontent bazada, yuklangan fayllar esa `public/uploads` da turadi. Ikkalasi ham git'da emas, shuning uchun yangilanishlar ularga tegmaydi.

Baza tuzilishi o'zgargan yangilanishlarda jadvallar birinchi so'rovda avtomatik yangilanadi (migratsiya, `src/db.php`). Mavjud ma'lumotlar saqlanib qoladi.

**Zaxira nusxa:** Plesk'ning *Резервное копирование* bo'limi bazani ham, fayllarni ham saqlaydi. Uni muntazam (masalan, haftada bir) qilib qo'ying.

## Papkalar tuzilishi

```
public/                 Document root (internetga ochiq qism)
  index.php             Barcha so'rovlar shu yerga keladi (router)
  .htaccess             Chiroyli manzillar, www -> domen, kesh
  assets/               site.css, site.js, admin.css, admin.js, shrift, Lenis
  img/ video/           Saytning boshlang'ich rasm va videolari
  uploads/              Admin orqali yuklangan fayllar (git'da emas)
  og.png icon.svg
src/                    PHP kodi (internetdan yopiq)
  bootstrap.php         Sozlamalar, xatolar, sessiya, vaqt zonasi
  db.php                MySQL ulanishi, jadvallar, migratsiyalar, boshlang'ich kontent, kesh
  stats.php             Cookie'siz statistika yig'ish va hisobotlar
  google.php            Google API (GA4, Search Console) service account orqali
  content.php           Kontentni bazadan o'qish
  site.php parts.php    Sayt sahifalari va bloklari
  view.php markdown.php HTML yordamchilari, maqola matni uchun Markdown
  admin.php             Admin: rollar, ruxsatlar, CSRF, router
  admin/                Admin bo'limlari: ui, auth (login, bosh panel), content, import, leads, stats, users, media
  admin_schema.php      Admin'dagi maydonlar ro'yxati (yangi maydon shu yerga qo'shiladi)
  admin_forms.php       Formalarni chizish va tekshirish
  icons.php             Lucide ikonkalari
  views/site/layout.php Saytning umumiy HTML qolipi
database/
  schema.sql            Jadvallar
  seed.json             Birinchi ishga tushishdagi kontent
config.example.php      Sozlamalar namunasi (config.php ga nusxalanadi)
.htaccess               Document root repo ildizi bo'lsa ishlatiladi
```

## Kompyuterda ishga tushirish

PHP 8.1+ va MySQL/MariaDB kerak. `config.php` yarating (bazani ko'rsating), keyin:

```bash
php -S localhost:8000 -t public public/index.php
```

va http://localhost:8000 ni oching.

## Xavfsizlik

- Parollar `password_hash` bilan saqlanadi; 15 daqiqada 8 ta noto'g'ri urinishdan keyin login vaqtincha bloklanadi.
- Login va birinchi sozlash sahifasida rasmli captcha (serverning o'zida GD bilan chiziladi, tashqi xizmat yo'q).
- Ikki bosqichli tekshiruv (2FA): har bir foydalanuvchi Profil'da authenticator ilovasini ulaydi (Google Authenticator, Microsoft Authenticator, 2FAS); 8 ta bir martalik zaxira kod beriladi. Telefon yo'qolsa, admin foydalanuvchining 2FA sini o'chira oladi.
- Sessiya 2 soat harakatsizlikdan keyin va kirgandan 12 soat o'tib avtomatik tugaydi.
- Har bir admin formasi CSRF token bilan himoyalangan; admin sessiya cookie'si faqat `/admin` uchun, `HttpOnly`.
- Yuklanadigan fayllar turi tekshiriladi (WebP, JPG, PNG, GIF, AVIF, MP4, WebM). `uploads` papkasida skript ishga tushmaydi.
- Kontakt formasi bitta IP'dan 10 daqiqada 5 tadan ortiq xabar qabul qilmaydi.
- Rollar: har bir bo'lim va API ruxsat bilan himoyalangan; oxirgi faol admin'ni o'chirib yoki pasaytirib bo'lmaydi.
- Import: ZIP ichidagi xavfli yo'llar (`../`) va ruxsat etilmagan fayllar e'tiborsiz qoldiriladi; havoladan rasm olishda faqat ommaviy https manzillarga ruxsat.
- Statistika IP'ni saqlamaydi: har kuni yangilanadigan tuz bilan hisoblangan xesh ishlatiladi.

## Dizayn qoidalari (o'zgartirishda saqlang)

- Parallax yo'q: hech narsa scroll yoki kursorga ergashib siljimaydi (tugmalar ham).
- Tugmalar hover'da kattalashmaydi; logo hech qachon qiyshaymaydi yoki aylanmaydi.
- Appear animatsiyalar oddiy va silliq: biroz pastdan ko'tarilib, ohista paydo bo'ladi. Avval rasm, keyin matn.
- Glass effektlarda yaltirash (shine) yo'q.
- Ikonkalar faqat Lucide.
- Eyebrow yozuvlar, dekorativ status chip'lar va monospace shrift ishlatilmaydi.
- Hero ichida tab yoki filtr pill'lar bo'lmaydi.
- Bitta shrift oilasi: Geist (`public/assets/fonts`).
- Light rejim default; dark rejim almashtirgich orqali, tanlov saqlanadi.
