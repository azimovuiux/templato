'use client'
import Link from 'next/link'
import { useEffect, useRef, useState } from 'react'
import { usePathname } from 'next/navigation'
import { ArrowUp } from 'lucide-react'
import { SITE } from '@/lib/site'
import { LogoBadge } from './Logo'

const LINKS = [
  { label: 'Templates', href: '/templates' },
  { label: 'Launch', href: '/launch' },
  { label: 'Articles', href: '/articles' },
  { label: 'Contact', href: '/contact' },
]

/** Compact footer, uncovered like a curtain. Its line draws and links rise once it is really visible. */
export function Footer() {
  const ref = useRef<HTMLElement>(null)
  const [inView, setIn] = useState(false)
  const pathname = usePathname()

  useEffect(() => {
    setIn(false)
    const check = () => {
      const main = document.querySelector('main'), foot = ref.current
      if (!main || !foot) return
      if (main.getBoundingClientRect().bottom < window.innerHeight - foot.offsetHeight * 0.45) setIn(true)
    }
    check()
    window.addEventListener('scroll', check, { passive: true })
    return () => window.removeEventListener('scroll', check)
  }, [pathname])

  return (
    <footer id="foot" ref={ref} className={inView ? 'f-in' : ''}>
      <div className="ft">
        <div className="ft-row">
          <Link className="ft-brand ri" style={{ ['--k' as string]: 0 }} href="/">
            <span style={{ display: 'flex', alignItems: 'center', gap: 10 }}><LogoBadge />Templato</span>
          </Link>
          <nav className="ft-nav" aria-label="Footer">
            {LINKS.map((l, i) => (
              <Link key={l.href} className="ri" style={{ ['--k' as string]: i + 1 }} href={l.href}><span>{l.label}</span></Link>
            ))}
          </nav>
          <a className="up" href="#top" aria-label="Back to top">
            <b><ArrowUp strokeWidth={1.75} /></b>
            <b aria-hidden="true"><ArrowUp strokeWidth={1.75} /></b>
          </a>
        </div>
        <div className="ft-line" />
        <div className="ft-row ft-sub">
          <span>© {new Date().getFullYear()} Templato</span>
          <a href={`mailto:${SITE.email}`}>{SITE.email}</a>
          <span className="ft-soc">
            {SITE.social.map((s) => <a key={s.label} href={s.href}>{s.label}</a>)}
          </span>
        </div>
      </div>
    </footer>
  )
}
