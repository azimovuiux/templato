'use client'
import Link from 'next/link'
import { useEffect, useState } from 'react'
import { usePathname } from 'next/navigation'
import { NAV } from '@/lib/site'
import { LogoBadge } from './Logo'
import { Btn } from './Btn'
import { ModeToggle } from './ModeToggle'
import { Burger } from './MenuContext'

/** Glass bar that slides in once the hero has scrolled away */
export function FloatingNav() {
  const [show, setShow] = useState(false)
  const pathname = usePathname()

  useEffect(() => {
    let tick = false
    const check = () => {
      tick = false
      const hero = document.querySelector<HTMLElement>('.hero,.phero')
      setShow(window.scrollY > (hero ? hero.offsetHeight * 0.75 : 200))
    }
    const onScroll = () => { if (!tick) { tick = true; requestAnimationFrame(check) } }
    check()
    window.addEventListener('scroll', onScroll, { passive: true })
    return () => window.removeEventListener('scroll', onScroll)
  }, [pathname])

  return (
    <nav className={`fnav glass-d ${show ? 'show' : ''}`} aria-label="Sticky">
      <Link className="logo" href="/"><LogoBadge />Templato</Link>
      <div className="links">
        {NAV.slice(1).map((n) => <Link key={n.key} href={n.href}>{n.label}</Link>)}
      </div>
      <ModeToggle />
      <Btn href="/templates" variant="light">Browse</Btn>
      <Burger />
    </nav>
  )
}
