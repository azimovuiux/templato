'use client'
import Link from 'next/link'
import { useEffect, useRef } from 'react'
import { ArrowUpRight } from 'lucide-react'
import { NAV, SITE } from '@/lib/site'
import { LogoBadge } from './Logo'
import { Btn } from './Btn'
import { ModeToggle } from './ModeToggle'
import { useMenu } from './MenuContext'

/** Full-screen menu for phones and tablets */
export function MobileMenu() {
  const { open, setOpen } = useMenu()
  const closeRef = useRef<HTMLButtonElement>(null)
  useEffect(() => {
    if (open) { const t = setTimeout(() => closeRef.current?.focus(), 300); return () => clearTimeout(t) }
  }, [open])

  const items = [...NAV, { key: 'contact', label: 'Contact', href: '/contact' }]
  return (
    <div className={`mm ${open ? 'open' : ''}`} id="mm" role="dialog" aria-modal="true" aria-label="Menu" aria-hidden={!open}>
      <div className="mm-top">
        <Link className="logo" href="/" onClick={() => setOpen(false)}><LogoBadge />Templato</Link>
        <span className="mbar-r">
          <ModeToggle />
          <button className="burger x" ref={closeRef} aria-label="Close menu" onClick={() => setOpen(false)}><i /><i /></button>
        </span>
      </div>
      <nav className="mm-links">
        {items.map((n) => (
          <Link key={n.key} href={n.href} onClick={() => setOpen(false)}>
            <span className="t"><span>{n.label}</span></span>
            <ArrowUpRight strokeWidth={1.75} />
          </Link>
        ))}
      </nav>
      <div className="mm-bot">
        <Btn href="/templates" variant="light">Browse templates</Btn>
        <small>{SITE.email}</small>
      </div>
    </div>
  )
}
