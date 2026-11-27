'use client'
import { useEffect, useRef } from 'react'

/**
 * Over any element with data-cur="View" (or "Read"), the pointer itself grows into a glass
 * circle with that label, exactly where it is. Positioned with the `translate` property so
 * the scale animation never pulls it from a corner. Off on touch devices.
 */
export function CardCursor() {
  const ref = useRef<HTMLDivElement>(null)
  useEffect(() => {
    if (!matchMedia('(hover:hover)').matches) return
    const cv = ref.current!, lab = cv.firstElementChild as HTMLElement
    let mx = -1, my = -1
    const place = () => {
      cv.style.translate = `${mx}px ${my}px`
      const el = mx < 0 ? null : document.elementFromPoint(mx, my)
      const t = el?.closest<HTMLElement>('[data-cur]')
      if (t && lab.textContent !== t.dataset.cur) lab.textContent = t.dataset.cur ?? ''
      cv.classList.toggle('on', !!t)
    }
    const move = (e: PointerEvent) => { mx = e.clientX; my = e.clientY; place() }
    const scroll = () => { if (mx >= 0) place() }
    const leave = () => { mx = -1; cv.classList.remove('on') }
    document.addEventListener('pointermove', move, { passive: true })
    window.addEventListener('scroll', scroll, { passive: true })
    document.documentElement.addEventListener('pointerleave', leave)
    return () => {
      document.removeEventListener('pointermove', move)
      window.removeEventListener('scroll', scroll)
      document.documentElement.removeEventListener('pointerleave', leave)
    }
  }, [])
  return <div className="cur-view" ref={ref} aria-hidden="true"><span>View</span></div>
}
