# CLAUDE.md — Templato (templato.cv)

Website that sells the Templato agency's Framer templates. Next.js 16 (App Router) + React 19 + TypeScript. No UI framework: all styling lives in `app/globals.css`. Read README.md (setup, structure, deploy) and CONTENT.md (how content is added) before larger changes. The owner writes in Uzbek; reply to him in Uzbek.

## Commands

- `npm run dev` — local dev server on :3000
- `npm run build` — production build; run it after every change and fix all errors before calling a task done
- `npm run start` — serve the build

## Architecture

- `content/templates.ts` — typed list of every template (images, description, videos, pages). Single source of truth for the catalog, detail pages, home grid, marquee and sitemap.
- `content/articles/*.md` — one Markdown file per article, frontmatter: title, excerpt, category, date, cover. Read by `lib/articles.ts` (gray-matter + marked).
- `lib/site.ts` — site URL, email, nav items, social links, `img()` helper (`/img/<name>.webp`).
- `app/layout.tsx` — Geist font (self-hosted via the `geist` package), metadata, the mode script that runs before paint, and the persistent chrome: FloatingNav, Footer, MobileMenu, CardCursor, SmoothScroll inside MenuProvider.
- `app/template.tsx` — PageShell: re-mounts per route; adds `ready` (starts hero intro) then `settled`; reveals `.rv` / `.clip` with IntersectionObserver plus a MutationObserver for elements added later.
- Every inner page starts with `<PageHero active="...">` (grey panel with TopBar) from `components/Blocks.tsx`. Big titles use `<Title lines=[...] sup="..."/>`, which splits letters so they rise in.
- Buttons: always `<Btn>` from `components/ui/Btn.tsx` (rolling label + swapping Lucide arrow).
- Light mode is the default and is a class on `<html>`: `lm`. Dark styles are the base rules; light overrides are the `.lm ...` block at the end of `globals.css`. Any new colour must be checked in both modes.
- Contact form posts to `app/api/contact/route.ts` (Resend if `RESEND_API_KEY` is set, else 501 and the form shows the message ready to send by email).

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
11. Never invent facts: template data comes from the real Framer listings (framer.com/@mirjalol-tilavoff). No fake stats, testimonials or claims.

## Workflow expectations

- Check changes visually at 1440 px and 390 px, in light and dark mode, before reporting them done. For hover and animation changes, check the motion frame by frame, not only the end state.
- Keep components small and server-rendered by default; add `'use client'` only where state, effects or event handlers are needed.
- Respect `prefers-reduced-motion` for any new animation.
