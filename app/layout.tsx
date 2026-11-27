import type { Metadata, Viewport } from 'next'
import { GeistSans } from 'geist/font/sans'
import './globals.css'
import { SITE } from '@/lib/site'
import { MODE_SCRIPT } from '@/components/ui/ModeToggle'
import { MenuProvider } from '@/components/ui/MenuContext'
import { SmoothScroll } from '@/components/ui/SmoothScroll'
import { FloatingNav } from '@/components/ui/FloatingNav'
import { MobileMenu } from '@/components/ui/MobileMenu'
import { Footer } from '@/components/ui/Footer'
import { CardCursor } from '@/components/ui/CardCursor'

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

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en" className={GeistSans.variable} suppressHydrationWarning>
      <head>
        <script dangerouslySetInnerHTML={{ __html: MODE_SCRIPT }} />
      </head>
      <body>
        <MenuProvider>
          <SmoothScroll />
          <FloatingNav />
          <main>{children}</main>
          <Footer />
          <MobileMenu />
          <CardCursor />
        </MenuProvider>
      </body>
    </html>
  )
}
