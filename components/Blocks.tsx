import type { ReactNode } from 'react'
import { Plus } from 'lucide-react'
import type { NavKey } from '@/lib/site'
import { TopBar } from './ui/TopBar'
import { Btn } from './ui/Btn'

/** Grey hero panel used by inner pages */
export function PageHero({ active, children, className = '' }: { active?: NavKey; children?: ReactNode; className?: string }) {
  return (
    <section className={`phero ${className}`.trim()} id="top">
      <div className="phero-top"><TopBar active={active} /></div>
      {children}
    </section>
  )
}

/** Grey call-to-action band */
export function BandCta({ title, text, label, href }: { title: string; text: string; label: string; href: string }) {
  return (
    <section className="band-cta rv">
      <div><h2>{title}</h2><p>{text}</p></div>
      <Btn href={href} variant="dark">{label}</Btn>
    </section>
  )
}

export function Faq({ title, intro, items }: { title: string; intro: string; items: [string, string][] }) {
  return (
    <section className="sec faq-wrap">
      <div className="rv"><h2 className="h">{title}</h2><p className="sec-p">{intro}</p></div>
      <div className="faq rv" style={{ ['--dl' as string]: '.1s' }}>
        {items.map(([q, a]) => (
          <details key={q}><summary>{q}<Plus strokeWidth={1.75} /></summary><p>{a}</p></details>
        ))}
      </div>
    </section>
  )
}
