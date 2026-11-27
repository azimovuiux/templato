import settings from '@/content/settings.json'
import { TEMPLATE_GROUPS as GROUPS, ARTICLE_CATEGORIES as CATS } from './options'

/** Site settings. Edited in the admin panel: Site settings (content/settings.json). */
export const SITE = {
  name: 'Templato',
  url: process.env.NEXT_PUBLIC_SITE_URL || 'https://templato.cv',
  ...settings,
}

export type NavKey = 'home' | 'templates' | 'launch' | 'articles' | 'contact'

/** Main navigation, used by the hero menu, the floating bar, the mobile menu and the footer */
export const NAV: { key: NavKey; label: string; href: string }[] = [
  { key: 'home', label: 'Home', href: '/' },
  { key: 'templates', label: 'Templates', href: '/templates' },
  { key: 'launch', label: 'Launch', href: '/launch' },
  { key: 'articles', label: 'Articles', href: '/articles' },
]

/** Catalog filters: [value, label], "all" first */
export const TEMPLATE_GROUPS: [string, string][] = [['all', 'All'], ...GROUPS.map((g): [string, string] => [g.value, g.label])]
export const ARTICLE_CATEGORIES = ['All', ...CATS]

export const pageCount = (t: { pageCount: number | null; pages: string[] }) => t.pageCount ?? t.pages.length
export const pagesLabel = (t: { pageCount: number | null; pages: string[]; unit: string }) => {
  const n = pageCount(t)
  if (!n) return ''
  return `${n} ${t.unit === 'sections' ? 'sections' : n === 1 ? 'page' : 'pages'}`
}
