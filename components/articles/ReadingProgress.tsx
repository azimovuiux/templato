'use client'
import { useEffect, useRef } from 'react'

/** Thin bar at the top of the window that fills as you read the article body */
export function ReadingProgress({ target }: { target: string }) {
  const ref = useRef<HTMLDivElement>(null)
  useEffect(() => {
    const body = document.querySelector<HTMLElement>(target)
    if (!body) return
    const update = () => {
      const b = body.getBoundingClientRect()
      ref.current!.style.transform = `scaleX(${Math.min(1, Math.max(0, (innerHeight * 0.5 - b.top) / b.height))})`
    }
    update()
    addEventListener('scroll', update, { passive: true })
    return () => removeEventListener('scroll', update)
  }, [target])
  return <div className="pbar" ref={ref} />
}
