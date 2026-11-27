export const SITE = {
  name: 'Templato',
  url: process.env.NEXT_PUBLIC_SITE_URL || 'https://templato.cv',
  description:
    'Premium Framer templates that look finished on day one and stay easy to edit. Templates and a one-day launch service.',
  email: 'maxmudazimov001@gmail.com',
  framerProfile: 'https://www.framer.com/@mirjalol-tilavoff/',
  social: [
    { label: 'Framer', href: 'https://www.framer.com/@mirjalol-tilavoff/' },
    { label: 'Instagram', href: '#' },
    { label: 'Telegram', href: '#' },
  ],
}

export type NavKey = 'home' | 'templates' | 'launch' | 'articles' | 'contact'

/** Main navigation, used by the hero menu, the floating bar, the mobile menu and the footer */
export const NAV: { key: NavKey; label: string; href: string }[] = [
  { key: 'home', label: 'Home', href: '/' },
  { key: 'templates', label: 'Templates', href: '/templates' },
  { key: 'launch', label: 'Launch', href: '/launch' },
  { key: 'articles', label: 'Articles', href: '/articles' },
]

export const img = (name: string) => `/img/${name}.webp`
