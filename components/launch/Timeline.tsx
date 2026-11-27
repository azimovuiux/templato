'use client'
import Link from 'next/link'
import { useEffect, useRef } from 'react'
import { ArrowRight, Check, FolderUp, Globe, LayoutTemplate, MessageCircle, Palette, Rocket, WandSparkles } from 'lucide-react'
import { Btn } from '../ui/Btn'

const ICONS = { template: LayoutTemplate, upload: FolderUp, wand: WandSparkles, globe: Globe, rocket: Rocket, check: Check, message: MessageCircle, palette: Palette }

type Step = { icon: string; title: string; text: string; chips: readonly string[]; linkHref: string; linkLabel: string }

/** Step-by-step timeline: the line fills and each step lights up as you scroll past it */
export function Timeline({ title, text, steps }: { title: string; text: string; steps: readonly Step[] }) {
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
  }, [steps.length])

  return (
    <section className="sec tl-wrap">
      <div className="tl-side">
        <h2 className="h rv">{title}</h2>
        <p className="sec-p rv" style={{ ['--dl' as string]: '.08s' }}>{text}</p>
        <Btn href="/contact" variant="light" className="rv" style={{ ['--dl' as string]: '.16s' }}>Start your launch</Btn>
      </div>
      <ol className="tl" ref={listRef}>
        <li className="tl-line" aria-hidden="true"><span ref={fillRef} /></li>
        {steps.map(({ icon, title, text, chips, linkHref, linkLabel }, i) => {
          const Icon = ICONS[icon as keyof typeof ICONS] ?? Check
          return (
          <li className="tl-step rv" key={title + i}>
            <span className="tl-dot"><Icon strokeWidth={1.75} /></span>
            <div className="tl-body">
              <h3>{title}</h3>
              <p>{text}</p>
              {chips.length > 0 && <div className="tl-chips">{chips.map((c) => <span key={c}>{c}</span>)}</div>}
              {linkHref && linkLabel && <Link className="tl-link" href={linkHref}>{linkLabel}<ArrowRight strokeWidth={1.75} /></Link>}
            </div>
          </li>
          )
        })}
      </ol>
    </section>
  )
}
