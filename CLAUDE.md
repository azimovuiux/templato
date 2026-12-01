# CLAUDE.md — Templato (templato.cv)

Website that sells the Templato agency's Framer templates, with its own admin panel. **Plain PHP 8.1+ and MySQL**, no framework, no Composer, no build step; hosted on Plesk (PHP-only shared hosting, deployed with Plesk Git). Read README.md (setup, structure, deploy) and CONTENT.md (admin usage) before larger changes. The owner writes in Uzbek; reply in Uzbek. Ask before doing work he did not ask for.

## Running locally

- Needs PHP 8.1+ with pdo_mysql, mbstring, fileinfo, and MySQL/MariaDB.
- `config.php` (copy of `config.example.php`, git-ignored) holds DB credentials, `setup_key`, mail addresses.
- `php -S localhost:8000 -t public public/index.php`. Tables are created and seeded from `database/seed.json` on the first request.
- Lint every changed file with `php -l`; check JS with `node --check` if available.

## Architecture

- `public/index.php` — front controller and router. `public/.htaccess` sends non-files to it. Root `.htaccess` covers hosts whose document root is the repo folder (rewrites into `public/`, denies `src/`, `database/`, `config.php`).
- `src/bootstrap.php` (config, errors, sessions, helpers) → `db.php` (PDO, auto-install, seed) → `content.php` (reads templates, articles, pages) → `markdown.php` (safe Markdown for article bodies) → `view.php` (`e()`, `icon()`, `btn()`, `title_html()`, logo).
- Site: `src/site.php` (one function per page returning `[html, meta]`), `src/parts.php` (top bar, page hero, cards, CTA, FAQ), `src/views/site/layout.php` (head, chrome, scripts). Markup is a one-to-one port of the earlier React components, so `public/assets/site.css` (original globals.css) styles it unchanged. Keep class names and structure.
- Behaviour: `public/assets/site.js` (vanilla JS: page intro/reveals, Lenis smooth scroll, menus, mode switch, cursor, manifesto, accordion, timeline, catalog filter, gallery, videos, contact form).
- Data: tables `templates` and `articles` (core columns + JSON `data`), `pages` (JSON documents: `home`, `launch`, `settings`, `integrations`), `messages` (leads), `lead_events`, `users` (role, active), `page_views`, `cache`, `activity`, `login_attempts`, `meta`. Media paths are stored as full public paths (`/img/...`, `/video/...`, `/uploads/...`).
- Admin (`/admin`, Uzbek UI): `src/admin.php` (roles `ROLES`/`PERMS`, session user, CSRF, flash, activity log, route table) and sections in `src/admin/`: `ui.php` (layout, nav, helpers), `auth.php` (login, setup, dashboard), `content.php` (templates incl. drag order, bulk, quick create, duplicate; articles; page editors), `import.php` (CSV/XLSX/ZIP import with preview), `leads.php` (CRM: list, kanban, detail, export), `stats.php` (built-in stats, Google reports, integrations, SVG charts), `users.php` (users, account, activity), `media.php` (uploads), `pages.php` (page editors split into sections: overview in site order, one section per screen with a scaled site preview; section map in `page_defs()`). Field schemas: `src/admin_schema.php`; schema-driven forms: `src/admin_forms.php`. Front end: `public/assets/admin.{css,js}` (sortable with FLIP, dropzones with progress, toasts, Ctrl+S, chart hover).
- Every route checks a permission (`require_perm`); every POST is CSRF-checked in `admin_dispatch`. JSON endpoints use the `X-CSRF` header.
- Login security lives in `src/admin/security.php`: GD image captcha (`/admin/captcha`, font `src/fonts/captcha.ttf`, OFL), TOTP 2FA with recovery codes (`/admin/2fa`, `/admin/account/2fa`, QR via vendored `public/assets/qrcode.js`, MIT), session idle/max limits.
- Schema changes go in `migrations()` in `src/db.php` (idempotent, bump `SCHEMA_VERSION`); they run automatically on the next request.
- Statistics: `track_view()` in `src/stats.php`, called from `public/index.php` for 200 HTML pages; skips bots, prefetch and staff (cookie `tpl_staff`). Stores browser/OS, country (`src/geoip.php`: small MMDB reader over the DB-IP Country Lite file in `storage/geo/`, auto-downloaded monthly; names in `src/countries.php`), visit id `sid` (30-min gap) and `is_return` (long-term hashed key `vkey`). IPs are never stored. Admin: filters via query string (`stats_where()`), visit log at `/admin/stats/visits`. Google: `src/google.php` (service account JWT, GA4 Data API, Search Console, cached in `cache`).
- SEO: `src/views/site/layout.php` builds meta, Open Graph, verification tags, GA4 tag and a JSON-LD `@graph` (Organization, WebSite + per-page nodes from `$meta['jsonld']`). Page functions in `site.php` pass title/description/canonical/image/noindex/preload/jsonld.
- To add editable content: add the field to the schema in `admin_schema.php`, give it a value in `database/seed.json` (and existing databases get the default until saved), read it in `site.php`. Escape all output with `e()`.
- Contact form: `POST /api/contact` stores the message in `messages` and sends it with `mail()`.

## Security rules

- Every admin POST checks the CSRF token; every query uses prepared statements (table names only from fixed strings).
- Never output user data without `e()`; Markdown goes through `markdown()`, which escapes raw HTML.
- Uploads: whitelist by real MIME type (finfo), random file names, stored in `public/uploads` where scripts are blocked. Never allow SVG or HTML uploads.

## Design rules set by the owner (do not break)

1. No parallax anywhere. Nothing moves with scroll or follows the cursor, buttons included (no magnetic buttons, no tilt).
2. Buttons never scale on hover or press. The logo never tilts, rotates or scales.
3. Appear animations are simple and smooth: opacity + a short rise. Images appear before text. Keep motion calm, never fast; never artificially delay navigation.
4. Glass is allowed (blur + tint + hairline) but no shine, sheen, light sweeps or glowing highlights.
5. Icons: Lucide only (pre-rendered in `src/icons.php`, stroke width 1.75). No emoji icons.
6. No eyebrow labels (small captions or "01 —" numbers above headings), no decorative status chips, no all-caps letter-spaced meta rows, no monospace text anywhere.
7. No tabs or filter pills inside a hero; filters go in the content section below it.
8. One font family (Geist). No serif display fonts.
9. Images must match the topic (articles get topic photos, not random portraits).
10. The card "View"/"Read" cursor must appear exactly at the pointer and grow in place. It is positioned with the CSS `translate` property (not `transform`) so the scale never offsets it. Keep it that way.
11. Never invent facts (also in seed or admin content): template data comes from the real Framer listings (framer.com/@mirjalol-tilavoff). No fake stats, testimonials or claims.

## Workflow expectations

- Check changes visually at 1440 px and 390 px, in light and dark mode, before reporting them done.
- Respect `prefers-reduced-motion` for any new animation.
