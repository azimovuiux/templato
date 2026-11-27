'use client'
import Link from 'next/link'
import { useState } from 'react'
import { ArrowRight, Plus } from 'lucide-react'
import { img } from '@/lib/site'
import { Btn } from '../ui/Btn'

const ITEMS = [
  { title: 'Framer Templates', short: 'Polished templates for portfolios, agencies, stores and AI products.', text: 'Duplicate it, drop in your content and publish. Every template comes with its pages designed for phone and tablet.', pics: ['maverini', 'sundra', 'operand'], href: '/templates', link: 'See all templates' },
  { title: 'Launch in 1 Day', short: 'Send your content, we set up the template and connect your domain.', text: 'Texts, photos and logo are all we need. We fill the template, check every breakpoint and put your site live within one day.', pics: ['stairs', 'columns', 'stone'], href: '/launch', link: 'How it works' },
  { title: 'Custom Framer Sites', short: 'A website designed and built by our studio in Framer.', text: 'When a template is not enough, our team designs and develops a site around your brand, ready for your team to edit.', pics: ['caldren', 'ondine', 'curve'], href: '/contact', link: 'Talk to us' },
]
const CATS = ['Portfolio', 'Agency', 'E‑commerce', 'AI & SaaS']

/* eslint-disable @next/next/no-img-element */
export function Services() {
  const [open, setOpen] = useState(0)
  return (
    <section className="svc" id="services">
      <div className="svc-top">
        <div className="rv">
          <h2 className="h">Pick a template.<br />Launch this week.</h2>
          <Btn href="/templates" variant="line" icon={ArrowRight}>Find your template</Btn>
        </div>
        <div className="svc-r rv" style={{ ['--dl' as string]: '.15s' }}>
          <p>More than a template shop. We design, build and launch Framer websites, and we keep every template simple enough to make your own in an afternoon.</p>
          <div className="cats">{CATS.map((c) => <Link key={c} href="/templates">{c}</Link>)}</div>
        </div>
      </div>
      <div className="acc rv">
        {ITEMS.map((s, i) => (
          <div className={`it ${open === i ? 'open' : ''}`} key={s.title}>
            <button className="it-h" aria-expanded={open === i} onClick={() => setOpen(open === i ? -1 : i)}>
              <b>{s.title}</b><span>{s.short}</span><i><Plus strokeWidth={1.75} /></i>
            </button>
            <div className="it-b"><div><div className="it-c">
              <p>{s.text}<br /><Link href={s.href}>{s.link}</Link></p>
              <div className="pics">{s.pics.map((p) => <div key={p}><img decoding="async" loading="lazy" src={img(p)} alt="" /></div>)}</div>
            </div></div></div>
          </div>
        ))}
      </div>
    </section>
  )
}
