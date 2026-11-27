'use client'
import Link from 'next/link'
import { useEffect, useRef, useState } from 'react'
import { NAV, type NavKey } from '@/lib/site'
import { LogoBadge } from './Logo'
import { Btn } from './Btn'
import { ModeToggle } from './ModeToggle'
import { Burger } from './MenuContext'

/** Menu inside the grey hero panel: logo + pill menu with a sliding indicator, date, mode switch, contact. */
export function TopBar({ active }: { active?: NavKey }) {
  const navRef = useRef<HTMLElement>(null)
  const indRef = useRef<HTMLSpanElement>(null)
  const [hot, setHot] = useState<NavKey | undefined>(active)
  const [date, setDate] = useState<[string, string]>(['', ''])

  useEffect(() => {
    const d = new Date()
    setDate([
      d.toLocaleDateString('en-GB', { weekday: 'long' }),
      d.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' }),
    ])
  }, [])

  useEffect(() => {
    const nav = navRef.current, ind = indRef.current
    if (!nav || !ind) return
    const a = hot ? nav.querySelector<HTMLAnchorElement>(`a[data-k="${hot}"]`) : null
    if (!a) { ind.style.width = '0px'; return }
    ind.style.left = a.offsetLeft + 'px'
    ind.style.width = a.offsetWidth + 'px'
  }, [hot])

  useEffect(() => {
    document.fonts?.ready.then(() => setHot((h) => h))
  }, [])

  return (
    <>
      <div className="mbar fade" style={{ ['--d' as string]: '.05s' }}>
        <Link className="logo" href="/"><LogoBadge />Templato</Link>
        <span className="mbar-r"><ModeToggle /><Burger /></span>
      </div>
      <nav className="nav fade" style={{ ['--d' as string]: '.05s' }} aria-label="Main" ref={navRef} onMouseLeave={() => setHot(active)}>
        <span className="ind" ref={indRef} />
        <Link className="nl" href="/" aria-label="Templato home"><LogoBadge /></Link>
        {NAV.map((n) => (
          <Link key={n.key} href={n.href} data-k={n.key} className={hot === n.key ? 'hot' : ''} onMouseEnter={() => setHot(n.key)} aria-current={active === n.key ? 'page' : undefined}>
            {n.label}
          </Link>
        ))}
      </nav>
      <div className="top-r fade" style={{ ['--d' as string]: '.1s' }}>
        <div className="date">{date[0]}<br />{date[1]}</div>
        <ModeToggle />
        <Btn href="/contact" variant="dark">Contact us</Btn>
      </div>
    </>
  )
}
