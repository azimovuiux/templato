'use client'
import Link from 'next/link'
import { useState } from 'react'
import { ArrowRight, Plus } from 'lucide-react'
import { Btn } from '../ui/Btn'

type Item = { title: string; short: string; text: string; pics: readonly string[]; href: string; link: string }

/* eslint-disable @next/next/no-img-element */
export function Services({ title, text, categories, items }: { title: string; text: string; categories: readonly string[]; items: readonly Item[] }) {
  const [open, setOpen] = useState(0)
  return (
    <section className="svc" id="services">
      <div className="svc-top">
        <div className="rv">
          <h2 className="h">{title.split('\n').map((l, i) => <span key={i}>{i > 0 && <br />}{l}</span>)}</h2>
          <Btn href="/templates" variant="line" icon={ArrowRight}>Find your template</Btn>
        </div>
        <div className="svc-r rv" style={{ ['--dl' as string]: '.15s' }}>
          <p>{text}</p>
          <div className="cats">{categories.map((c) => <Link key={c} href="/templates">{c}</Link>)}</div>
        </div>
      </div>
      <div className="acc rv">
        {items.map((s, i) => (
          <div className={`it ${open === i ? 'open' : ''}`} key={s.title}>
            <button className="it-h" aria-expanded={open === i} onClick={() => setOpen(open === i ? -1 : i)}>
              <b>{s.title}</b><span>{s.short}</span><i><Plus strokeWidth={1.75} /></i>
            </button>
            <div className="it-b"><div><div className="it-c">
              <p>{s.text}<br /><Link href={s.href}>{s.link}</Link></p>
              <div className="pics">{s.pics.map((p, k) => <div key={p + k}><img decoding="async" loading="lazy" src={p} alt="" /></div>)}</div>
            </div></div></div>
          </div>
        ))}
      </div>
    </section>
  )
}
