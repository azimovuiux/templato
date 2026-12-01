# Admin panel bo'yicha qo'llanma

Admin panel: **https://templato.cv/admin**. O'zgarishlar saqlangan zahoti saytda ko'rinadi, build yoki deploy kutish shart emas. Birinchi kirish (admin hisobini yaratish) README.md dagi "Plesk'ga o'rnatish" bo'limida.

## Rollar

| Rol | Nima qila oladi |
|---|---|
| **Admin** | Hamma narsa: kontent, lead'lar, statistika, sozlamalar, integratsiyalar, foydalanuvchilar |
| **Muharrir** | Template, maqola, bosh sahifa, Launch sahifasi va lead'lar |
| **Menejer** | Lead'lar va statistika (kontentni o'zgartira olmaydi) |

**Xavfsizlik (har bir foydalanuvchi uchun tavsiya qilinadi):** **Profil → Ikki bosqichli tekshiruv (2FA)**. Telefonga Google Authenticator yoki shunga o'xshash ilovani o'rnating, QR kodni skanerlang va 6 xonali kodni kiriting. Shundan keyin har kirishda parol va ilova kodi so'raladi. Berilgan 8 ta zaxira kodni xavfsiz joyga yozib qo'ying: telefon yo'qolsa, ular bilan kirasiz. Agar zaxira kodlar ham yo'qolsa, admin **Foydalanuvchilar → (foydalanuvchi) → 2FA ni o'chirish** ni bosadi.

Login sahifasida rasmli captcha bor: rasmdagi 5 ta belgini kiriting (o'qib bo'lmasa, ↻ tugmasi yangi rasm beradi). 2 soat harakatsiz qolsangiz, admin avtomatik chiqaradi.

Foydalanuvchi qo'shish: **Foydalanuvchilar → Yangi foydalanuvchi**. Vaqtincha to'xtatish uchun "Faol" belgisini oling. Kim nimani o'zgartirgani **Foydalanuvchilar → Faoliyat jurnali** da.

## Template'lar

**Ro'yxat:**
- Qatorni chapdagi ⠿ belgidan ushlab sudrang. Tartib darhol saqlanadi va saytdagi katalog shu tartibda chiqadi.
- Katakchalarni belgilab, bir nechtasini birdaniga **saytda ko'rsatish**, **yashirish** yoki **o'chirish** mumkin.
- 👁 saytda ko'rish, ⧉ nusxa olish, ✎ tahrirlash.

**Tez yaratish:** ro'yxat tepasidagi maydonga bir nechta muqova rasmini tashlang. Har biridan qoralama template yaratiladi (nomi fayl nomidan olinadi). Keyin har birini ochib to'ldirasiz va "Saytda ko'rsatilsin" ni belgilaysiz.

**Tahrirlash:**
- **Rasmlar.** Bir nechtasini birdaniga sudrab tashlang yoki tanlang. Tartibni rasmlarni sudrab o'zgartirasiz; birinchisi muqova.
- **Video muqova.** Ixtiyoriy. Kartaga sichqoncha kelganda o'ynaydi, template sahifasida esa birinchi rasm ustida aylanadi. Qisqa (5–15 s), ovozsiz MP4, 2–6 MB.
- **SEO bo'limi** (pastda, yig'ilgan holda): Google'dagi sarlavha va tavsif, ulashish rasmi. Bo'sh qolsa avtomatik to'ldiriladi.
- **Ctrl + S** bilan saqlash mumkin. Saqlanmagan o'zgarish bilan sahifadan chiqsangiz, ogohlantiradi.

## Import (ko'p template'ni birdaniga)

**Template'lar → Import (CSV, Excel, ZIP).** Avval ko'rib chiqish chiqadi, hech narsa saqlanmaydi; "Import qilish" bosilgandagina saqlanadi.

1. **CSV yoki Excel:** har qator bitta template. "Namuna CSV" ni yuklab oling, Excel'da to'ldiring, saqlang.
2. **ZIP: jadval + rasmlar:** ZIP ichiga CSV/XLSX va rasmlarni soling. `images` ustuniga fayl nomlarini yozing (masalan `pistacho/1.webp, pistacho/2.webp`), `coverVideo` ga video faylni.
3. **ZIP: faqat papkalar:** har bir papka bitta template bo'ladi (papka nomi → template nomi, ichidagi rasmlar → galereya, `.mp4` → video muqova). Hammasi qoralama sifatida qo'shiladi.

Katta ZIP ham bemalol yuklanadi: fayl bo'laklab yuboriladi va jarayon chizig'i ko'rinadi.

Manzili (slug) mavjud template bilan mos kelgan qator **yangilanadi**: bo'sh katakchalar eski qiymatni o'zgartirmaydi.

Jadvaldagi ustunlar: `name, slug, sub, group, cat, agent, url, live, best, description, pages, pageCount, unit, images, coverVideo, price, author, order, published`. To'liq ro'yxat va namuna Import sahifasida. `price` — narx (USD, 0 = bepul), `author` — Framer'dagi muallif; ikkalasi template sahifasida ko'rinadi.

## Maqolalar

**Maqolalar → Yangi maqola.** Matnda: `## Sarlavha`, `**qalin**`, `*kursiv*`, `[havola](https://...)`, `- ro'yxat`, `1. ro'yxat`, `> iqtibos`. "Ko'rib chiqish" natijani ko'rsatadi. Matn ichiga rasm uchun "Rasm yuklab, matnga qo'shish" tugmasi bor. Har bir maqolada SEO bo'limi ham bor.

## Bosh sahifa, Launch sahifasi va Sozlamalar

Menyudan ochganda avval **bo'limlar ro'yxati** chiqadi, saytdagi tartibda: har bir bo'limning kichik rasmi, saytdagi joyi va hozir nima turgani. Bo'limni bossangiz, **faqat o'sha qism** tahrir uchun ochiladi. O'ng tomonda saytning aynan shu joyi ko'rinib turadi. Tepadagi qatordan boshqa bo'limga o'tish mumkin. Saqlagandan keyin ro'yxatga qaytasiz va saqlangan bo'lim yashil bilan belgilanadi. Avtomatik bo'limlar (template nomlari lentasi, oxirgi maqolalar) ham ro'yxatda turadi, ular qayerdan boshqarilishini ko'rsatadi.


- **Bosh sahifa → Hero:** avval **Hero template'i** ni tanlang (bosing, qidiring, rasmni bosing). Hero'da butun ekran bo'ylab rasm chiqadi, ustida yengil qoraytirish bor. Nima chiqishi: video yuklasangiz video, rasm yuklasangiz rasm, hech narsa yuklamasangiz tanlangan template'ning birinchi rasmi. Pastdagi "Saytda hozir shunday ko'rinadi" oynasi buni darhol ko'rsatadi.
- **Bosh sahifa (boshqa bo'limlar):** "New templates" kartasi (tanlangan 3–4 ta template navbat bilan almashib turadi; bo'sh qolsa oxirgi qo'shilgan 4 tasi chiqadi), manifest, bento, xizmatlar, "Latest templates" ro'yxati (sudrab tartiblanadi).
- **Launch sahifasi:** qadamlar, savol-javoblar (Google'da FAQ sifatida ham chiqishi mumkin), pastki banner, SEO.

## Lead'lar (CRM)

Kontakt formasidan kelgan har bir xabar lead bo'ladi va emailga ham yuboriladi. Email yetib bormasa ham lead admin'da saqlanadi.

- **Holatlar:** Yangi → Bog'lanildi → Taklif yuborildi → Kelishildi / Rad etildi (va Spam).
- **Doska:** kartani boshqa ustunga sudrab holatini o'zgartirasiz.
- **Ro'yxat:** qidiruv, holat, mas'ul va sana bo'yicha filtr; ommaviy amallar; **CSV eksport** (Excel'da ochiladi).
- **Lead sahifasi:** holat, mas'ul, summa ($), telefon, izohlar va to'liq tarix. Lead qayerdan kelgani ham ko'rinadi: birinchi ochilgan sahifa, qaysi saytdan kelgan, UTM teglari.

Reklama havolalariga UTM qo'shsangiz (masalan `https://templato.cv/?utm_source=instagram&utm_campaign=noyabr`), lead va statistikada manba alohida ko'rinadi.

## Statistika

- **Statistika:** saytning o'z statistikasi.
  - **Tepada:** hozir saytda nechta kishi borligi; tanlangan davr (Bugun, 7, 30, 90 kun) bo'yicha kishilar, tashriflar (necha marta kirilgan va qanchasi qaytib kelganlar), sahifa ko'rishlar, o'rtacha tashrif vaqti, lead'lar va konversiya.
  - **Grafiklar:** kunlik grafik va kun soatlari bo'yicha grafik.
  - **Ro'yxatlar:** davlatlar, qayerdan kelishgani (Google, Instagram, Telegram, Framer, to'g'ridan-to'g'ri…), sahifalar, kirish sahifalari, UTM kampaniyalar, qurilmalar, brauzerlar, operatsion tizimlar. Har birida kishi, tashrif va ko'rish soni bor.
  - **Filtr:** istalgan qatorni bossangiz (masalan "O'zbekiston"), butun sahifa faqat shu bo'yicha qayta hisoblanadi. Filtrlarni bir-biriga qo'shish mumkin; tepadagi belgini bosib olib tashlaysiz.
  - **Tashriflar jurnali:** har bir tashrif alohida qator: qachon, qaysi davlatdan, qaysi qurilma va brauzerdan, qayerdan kelgani, nechta sahifa ochgani, qancha vaqt turgani, yangi yoki qaytib kelganligi. Bossangiz, ochilgan sahifalar vaqti bilan, tartib bo'yicha chiqadi.
  - **Maxfiylik:** cookie ishlatilmaydi, IP manzil saqlanmaydi, botlar va admin'lar hisobga olinmaydi. Davlat IP'dan server ichida aniqlanadi (bepul DB-IP bazasi). Baza `storage/geo` ga avtomatik yuklanadi va oyda bir yangilanadi. Bu yangilanishdan oldingi tashriflarda davlat, brauzer va tizim bo'lmaydi.
- **Google:** Search Console (bosishlar, ko'rinishlar, CTR, o'rin, qidiruv so'rovlari) va GA4 hisobotlari. Ulash yo'riqnomasi **Integratsiyalar** sahifasida. "Sitemap'ni yuborish" tugmasi sitemap'ni Google'ga yuboradi.

## Sozlamalar va SEO

- **Sozlamalar va SEO:** sayt tavsifi, email, Framer profili, ijtimoiy tarmoqlar, kontakt sahifasi matnlari, sahifalarning Google'dagi sarlavha va tavsiflari, standart ulashish rasmi.
- **Integratsiyalar** (faqat admin): GA4 Measurement ID, Search Console, Bing va Yandex tasdiqlash kodlari, hisobotlar uchun Google service account kaliti. "Saqlash va tekshirish" har bir qadamni tekshirib, nima yetishmasligini aytadi.

Sayt avtomatik ravishda quyidagilarni beradi: har bir sahifa uchun to'g'ri sarlavha, tavsif va canonical havola, ijtimoiy tarmoqlar uchun Open Graph, Google uchun tuzilgan ma'lumotlar (Organization, Product, BlogPosting, FAQ, Breadcrumb), rasmli sitemap va RSS.

## Muhim

- Faqat haqiqiy faktlarni yozing: soxta statistika, sharhlar yoki da'volar qo'shmang.
- Bento'dagi **"#1" plitkasi** "Louver" template'i haqida yozilgan, lekin bunday template katalogda yo'q. **Bosh sahifa → Bento** da haqiqiy faktga almashtiring.
- Template rasmlari hozircha Unsplash'dan olingan namunalar. Haqiqiy screenshot'lar bilan almashtiring.
- O'chirilgan rasm fayllari serverda qoladi (`public/uploads`), ular hech narsaga xalaqit bermaydi.

## Admin'da yo'q, kodda o'zgaradigan narsalar

| Nima | Qayerda |
|---|---|
| Admin maydonlari (yangi maydon qo'shish) | `src/admin_schema.php` |
| Rollar va ruxsatlar | `src/admin.php` (`ROLES`, `PERMS`) |
| Lead holatlari | `src/admin/leads.php` (`LEAD_STATUSES`) |
| Filtr toifalari, maqola toifalari, menyu | `src/content.php` |
| Ichki sahifalarning katta sarlavhalari | `src/site.php` |
| Dizayn | `public/assets/site.css`, `public/assets/site.js`, admin uchun `admin.css`, `admin.js` |
