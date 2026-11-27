import type { ReactNode } from 'react'
import { MenuProvider } from './MenuContext'
import { SmoothScroll } from './SmoothScroll'
import { FloatingNav } from './FloatingNav'
import { MobileMenu } from './MobileMenu'
import { Footer } from './Footer'
import { CardCursor } from './CardCursor'

/** Persistent site chrome: navigation, footer, mobile menu, cursor and smooth scroll */
export function SiteChrome({ children }: { children: ReactNode }) {
  return (
    <MenuProvider>
      <SmoothScroll />
      <FloatingNav />
      <main>{children}</main>
      <Footer />
      <MobileMenu />
      <CardCursor />
    </MenuProvider>
  )
}
