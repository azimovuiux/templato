'use client'
import { Moon, Sun } from 'lucide-react'

/** Light / dark switch. Light is the default; the choice is remembered in localStorage. */
export function ModeToggle() {
  const flip = () => {
    const root = document.documentElement
    const apply = () => {
      root.classList.toggle('lm')
      try {
        localStorage.setItem('templato-mode', root.classList.contains('lm') ? 'light' : 'dark')
      } catch {}
    }
    const doc = document as Document & { startViewTransition?: (cb: () => void) => void }
    if (doc.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) doc.startViewTransition(apply)
    else apply()
  }
  return (
    <button className="mode" onClick={flip} aria-label="Switch colour mode">
      <Moon strokeWidth={1.75} />
      <Sun strokeWidth={1.75} />
    </button>
  )
}

/** Runs before the first paint so the page never flashes the wrong mode */
export const MODE_SCRIPT =
  "try{if(localStorage.getItem('templato-mode')!=='dark')document.documentElement.classList.add('lm')}catch(e){document.documentElement.classList.add('lm')}"
