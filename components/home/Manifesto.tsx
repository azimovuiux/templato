'use client'
import { useEffect, useRef } from 'react'

const TEXT =
  'We believe a website should feel finished the day you launch it. Every Templato template is designed to look premium, stay easy to edit, and turn first visits into real clients.'

/** Statement whose words light up one by one as you scroll */
export function Manifesto() {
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
  }, [])
  return (
    <section className="mani">
      <p className="big" ref={ref}>
        {TEXT.split(' ').map((w, i) => <span key={i}>{w} </span>)}
      </p>
      <p className="sub rv">Framer templates, from first click to live domain. <em>Made for people who ship.</em></p>
    </section>
  )
}
