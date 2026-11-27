/** Fixed option lists shared by the admin (keystatic.config.ts) and the site. Plain data, safe for client code. */
export const TEMPLATE_GROUPS = [
  { label: 'Agency & Services', value: 'agency' },
  { label: 'AI & SaaS', value: 'ai' },
  { label: 'E‑commerce', value: 'shop' },
  { label: 'Architecture & Real estate', value: 'space' },
  { label: 'Portfolio', value: 'portfolio' },
  { label: 'Coming soon', value: 'launch' },
] as const

export const ARTICLE_CATEGORIES = ['Guides', 'Framer', 'SEO', 'Business'] as const

export const STEP_ICONS = [
  { label: 'Template', value: 'template' },
  { label: 'Folder upload', value: 'upload' },
  { label: 'Magic wand', value: 'wand' },
  { label: 'Globe', value: 'globe' },
  { label: 'Rocket', value: 'rocket' },
  { label: 'Check', value: 'check' },
  { label: 'Message', value: 'message' },
  { label: 'Palette', value: 'palette' },
] as const

export const FEATURE_ICONS = [
  { label: 'Database', value: 'database' },
  { label: 'Phone', value: 'phone' },
  { label: 'Search', value: 'search' },
  { label: 'Sparkles', value: 'sparkles' },
  { label: 'Layout', value: 'layout' },
  { label: 'Globe', value: 'globe' },
] as const
