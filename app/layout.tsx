import type { Metadata, Viewport } from 'next'
import { GeistSans } from 'geist/font/sans'
import { SITE } from '@/lib/site'
import { MODE_SCRIPT } from '@/components/ui/ModeToggle'

export const metadata: Metadata = {
  metadataBase: new URL(SITE.url),
  title: { default: 'Templato — Framer Templates', template: '%s — Templato' },
  description: SITE.description,
  openGraph: {
    type: 'website',
    siteName: 'Templato',
    title: 'Templato — Framer Templates',
    description: SITE.description,
    images: [{ url: '/og.png', width: 1200, height: 630, alt: 'Templato — Framer Templates' }],
  },
  twitter: { card: 'summary_large_image', images: ['/og.png'] },
  alternates: { canonical: '/' },
}

export const viewport: Viewport = {
  width: 'device-width',
  initialScale: 1,
  themeColor: [
    { media: '(prefers-color-scheme: light)', color: '#ffffff' },
    { media: '(prefers-color-scheme: dark)', color: '#0b0b0b' },
  ],
}

/** Bare document shared by the site (app/(site)/layout.tsx) and the admin panel (app/keystatic) */
export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en" className={GeistSans.variable} suppressHydrationWarning>
      <head>
        <script dangerouslySetInnerHTML={{ __html: MODE_SCRIPT }} />
      </head>
      <body>{children}</body>
    </html>
  )
}
