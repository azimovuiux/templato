'use client'
import { useEffect, useRef, useState, type ReactNode } from 'react'

/**
 * Wraps every page. Re-mounts on each navigation, so it:
 * - fades the new page in (no delay before navigating),
 * - adds `ready` to start the hero intro, then `settled` once it is done,
 * - reveals `.rv` and `.clip` elements as they scroll into view (including ones added later).
 */
export default function PageShell({ children }: { children: ReactNode }) {
  const ref = useRef<HTMLDivElement>(null)
  const [state, setState] = useState('')

  useEffect(() => {
    const root = ref.current!
    const heroImg = root.querySelector<HTMLImageElement>('.hero-fig img')
    let raf = 0
    const go = () => { raf = requestAnimationFrame(() => setState('ready')) }
    if (heroImg && !heroImg.complete) {
      heroImg.addEventListener('load', go, { once: true })
      setTimeout(go, 1500)
    } else go()
    const settle = setTimeout(() => setState('ready settled'), 2600)

    const io = new IntersectionObserver(
      (es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target) } }),
      { threshold: 0.12, rootMargin: '0px 0px -6% 0px' },
    )
    const observe = () => root.querySelectorAll('.rv:not(.in),.clip:not(.in)').forEach((el) => io.observe(el))
    observe()
    const mo = new MutationObserver(observe)
    mo.observe(root, { childList: true, subtree: true })
    return () => { cancelAnimationFrame(raf); clearTimeout(settle); io.disconnect(); mo.disconnect() }
  }, [])

  return <div ref={ref} className={`route ${state}`}>{children}</div>
}
