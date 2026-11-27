# CLAUDE.md — Templato (templato.cv)

Website that sells the Templato agency's Framer templates. Next.js 16 (App Router) + React 19 + TypeScript. No UI framework: all styling lives in `app/globals.css`. Read README.md (setup, structure, deploy) and CONTENT.md (how content is added) before larger changes. The owner writes in Uzbek; reply to him in Uzbek.

## Commands

- `npm run dev` — local dev server on :3000
- `npm run build` — production build; run it after every change and fix all errors before calling a task done
- `npm run start` — serve the build

## Architecture

- **Admin panel: Keystatic** (open source, `/keystatic`). Schema in `keystatic.config.tsx`. All content is files in `content/`, read on the server by `lib/content.ts` (Keystatic reader). Pages are static; edits in production commit to GitHub and Vercel rebuilds.
  - `content/templates/<slug>.json` — one file per template, sorted by the `order` field. Single source for catalog, detail pages, home grid, marquee and sitemap.
  - `content/articles/<slug>.md` — frontmatter (title, excerpt, category, date, cover) + Markdoc body, rendered to HTML with `@markdoc/markdoc`.
  - `content/home.json`, `content/launch.json` — page copy and images (singletons).
  - `content/settings.json` — email, socials, contact copy. Imported statically by `lib/site.ts` (`SITE`) so client components can use it.
  - Uploaded media lives in `public/img/<collection>/<slug>/...` and `public/video/...`, named by Keystatic. Data stores full public paths (`/img/...`), so use them as `src` directly.
  - Option lists shared by admin and site (template groups, article categories, icon names) are in `lib/options.ts`. Do not import `keystatic.config.tsx` from client code.
  - Admin is on in dev; in production only with `NEXT_PUBLIC_KEYSTATIC_STORAGE=github` (`lib/admin.ts`), otherwise its routes return 404.
- `app/layout.tsx` — bare document: Geist font (self-hosted via `geist`), metadata, the mode script that runs before paint. Shared by site and admin.
- `app/(site)/layout.tsx` — site CSS and the persistent chrome (`components/ui/SiteChrome.tsx`: FloatingNav, Footer, MobileMenu, CardCursor, SmoothScroll inside MenuProvider). `app/not-found.tsx` renders the chrome itself.
- `app/(site)/template.tsx` — PageShell: re-mounts per route; adds `ready` (starts hero intro) then `settled`; reveals `.rv` / `.clip` with IntersectionObserver plus a MutationObserver for elements added later.
- Every inner page starts with `<PageHero active="...">` (grey panel with TopBar) from `components/Blocks.tsx`. Big titles use `<Title lines=[...] sup="..."/>`, which splits letters so they rise in.
- Buttons: always `<Btn>` from `components/ui/Btn.tsx` (rolling label + swapping Lucide arrow).
- Light mode is the default and is a class on `<html>`: `lm`. Dark styles are the base rules; light overrides are the `.lm ...` block at the end of `globals.css`. Any new colour must be checked in both modes.
- Contact form posts to `app/api/contact/route.ts` (Resend if `RESEND_API_KEY` is set, else 501 and the form shows the message ready to send by email).
- When adding editable content: add the field in `keystatic.config.tsx`, fill the existing JSON/MD files, read it via `lib/content.ts` and pass it down as props (client components cannot read files).

## Design rules set by the owner (do not break)

1. No parallax anywhere. Nothing moves with scroll or follows the cursor, buttons included (no magnetic buttons, no tilt).
2. Buttons never scale on hover or press. The logo never tilts, rotates or scales.
3. Appear animations are simple and smooth: opacity + a short rise. Images appear before text. Keep motion calm, never fast; never artificially delay navigation.
4. Glass is allowed (blur + tint + hairline) but no shine, sheen, light sweeps or glowing highlights.
5. Icons: Lucide only (`lucide-react`, `strokeWidth={1.75}`). No emoji icons.
6. No eyebrow labels (small captions or "01 —" numbers above headings), no decorative status chips, no all-caps letter-spaced meta rows, no monospace text anywhere.
7. No tabs or filter pills inside a hero; filters go in the content section below it.
8. One font family (Geist). No serif display fonts.
9. Images must match the topic (articles get topic photos, not random portraits).
10. The card "View"/"Read" cursor must appear exactly at the pointer and grow in place. It is positioned with the CSS `translate` property (not `transform`) so the scale never offsets it. Keep it that way.
11. Never invent facts (also when filling admin content): template data comes from the real Framer listings (framer.com/@mirjalol-tilavoff). No fake stats, testimonials or claims.

## Workflow expectations

- Check changes visually at 1440 px and 390 px, in light and dark mode, before reporting them done. For hover and animation changes, check the motion frame by frame, not only the end state.
- Keep components small and server-rendered by default; add `'use client'` only where state, effects or event handlers are needed.
- Respect `prefers-reduced-motion` for any new animation.
