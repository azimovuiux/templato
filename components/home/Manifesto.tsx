'use client'
import { useEffect, useRef } from 'react'


/** Statement whose words light up one by one as you scroll */
export function Manifesto({ text, sub, subMuted }: { text: string; sub: string; subMuted: string }) {
  const ref = useRef<HTMLParagraphElement>(null)
  useEffect(() => {
    const p = ref.current!, words = [...p.children] as HTMLElement[]
    let lit = -1, tick = false
    const update = () => {
      tick = false
      const vh = innerHeight, r = p.getBoundingClientRect()
      if (r.top > vh || r.bottom < 0) return
      const n = Math.round(Math.min(1, Math.max(0, (vh * 0.85 - r.top) / (r.height + vh * 0.3))) * words.length)
      if (n === lit) return
      words.forEach((w, i) => w.classList.toggle('lit', i < n))
      lit = n
    }
    const onScroll = () => { if (!tick) { tick = true; requestAnimationFrame(update) } }
    update()
    addEventListener('scroll', onScroll, { passive: true })
    return () => removeEventListener('scroll', onScroll)
  }, [text])
  return (
    <section className="mani">
      <p className="big" ref={ref}>
        {text.split(/\s+/).map((w, i) => <span key={i}>{w} </span>)}
      </p>
      {(sub || subMuted) && <p className="sub rv">{sub} {subMuted && <em>{subMuted}</em>}</p>}
    </section>
  )
}
