'use client'
import Link from 'next/link'
import { useEffect, useRef } from 'react'
import { ArrowRight, FolderUp, Globe, LayoutTemplate, WandSparkles, type LucideIcon } from 'lucide-react'
import { Btn } from '../ui/Btn'

const STEPS: { Icon: LucideIcon; title: string; text: string; chips?: string[]; link?: [string, string] }[] = [
  { Icon: LayoutTemplate, title: 'Pick a template', text: 'Choose any Templato template. Not sure which one fits? We help you decide.', link: ['/templates', 'Browse templates'] },
  { Icon: FolderUp, title: 'Send your content', text: 'Put everything in one folder and send it over.', chips: ['Logo', 'Text for each page', 'Photos', 'Domain access', 'Contact links'] },
  { Icon: WandSparkles, title: 'We set it up', text: 'We fill every page, match your colours and fonts, and check it on every screen.', chips: ['Phone', 'Tablet', 'Desktop'] },
  { Icon: Globe, title: 'You go live', text: 'We connect your domain and publish. Your site is ready to share.', chips: ['Domain connected', 'Page titles and descriptions', 'Sharing image'] },
]

/** Step-by-step timeline: the line fills and each step lights up as you scroll past it */
export function Timeline() {
  const listRef = useRef<HTMLOListElement>(null)
  const fillRef = useRef<HTMLSpanElement>(null)
  useEffect(() => {
    const tl = listRef.current!, fill = fillRef.current!, steps = [...tl.querySelectorAll<HTMLElement>('.tl-step')]
    let tick = false
    const update = () => {
      tick = false
      const r = tl.getBoundingClientRect(), mid = innerHeight * 0.55
      fill.style.transform = `scaleY(${Math.min(1, Math.max(0, (mid - r.top - 28) / (r.height - 56)))})`
      steps.forEach((s) => { const d = s.querySelector('.tl-dot')!.getBoundingClientRect(); s.classList.toggle('on', d.top + d.height / 2 < mid) })
    }
    const onScroll = () => { if (!tick) { tick = true; requestAnimationFrame(update) } }
    update()
    addEventListener('scroll', onScroll, { passive: true })
    addEventListener('resize', update)
    return () => { removeEventListener('scroll', onScroll); removeEventListener('resize', update) }
  }, [])

  return (
    <section className="sec tl-wrap">
      <div className="tl-side">
        <h2 className="h rv">How it works</h2>
        <p className="sec-p rv" style={{ ['--dl' as string]: '.08s' }}>Four simple steps. You focus on your content, we handle the rest.</p>
        <Btn href="/contact" variant="light" className="rv" style={{ ['--dl' as string]: '.16s' }}>Start your launch</Btn>
      </div>
      <ol className="tl" ref={listRef}>
        <li className="tl-line" aria-hidden="true"><span ref={fillRef} /></li>
        {STEPS.map(({ Icon, title, text, chips, link }) => (
          <li className="tl-step rv" key={title}>
            <span className="tl-dot"><Icon strokeWidth={1.75} /></span>
            <div className="tl-body">
              <h3>{title}</h3>
              <p>{text}</p>
              {chips && <div className="tl-chips">{chips.map((c) => <span key={c}>{c}</span>)}</div>}
              {link && <Link className="tl-link" href={link[0]}>{link[1]}<ArrowRight strokeWidth={1.75} /></Link>}
            </div>
          </li>
        ))}
      </ol>
    </section>
  )
}
