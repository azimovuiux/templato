'use client'
import { createContext, useCallback, useContext, useEffect, useState, type ReactNode } from 'react'
import { usePathname } from 'next/navigation'
import { getLenis } from './SmoothScroll'

type Ctx = { open: boolean; setOpen: (o: boolean) => void }
const MenuCtx = createContext<Ctx>({ open: false, setOpen: () => {} })

export function MenuProvider({ children }: { children: ReactNode }) {
  const [open, setOpenState] = useState(false)
  const pathname = usePathname()

  const setOpen = useCallback((o: boolean) => {
    setOpenState(o)
    document.documentElement.classList.toggle('lock', o)
    const lenis = getLenis()
    if (lenis) (o ? lenis.stop() : lenis.start())
  }, [])

  useEffect(() => setOpen(false), [pathname, setOpen])
  useEffect(() => {
    const onKey = (e: KeyboardEvent) => e.key === 'Escape' && setOpen(false)
    const onResize = () => window.innerWidth > 980 && setOpen(false)
    window.addEventListener('keydown', onKey)
    window.addEventListener('resize', onResize)
    return () => {
      window.removeEventListener('keydown', onKey)
      window.removeEventListener('resize', onResize)
    }
  }, [setOpen])

  return <MenuCtx.Provider value={{ open, setOpen }}>{children}</MenuCtx.Provider>
}

export const useMenu = () => useContext(MenuCtx)

export function Burger({ className = '' }: { className?: string }) {
  const { open, setOpen } = useMenu()
  return (
    <button
      className={`burger ${open ? 'x' : ''} ${className}`.trim()}
      aria-label={open ? 'Close menu' : 'Open menu'}
      aria-controls="mm"
      aria-expanded={open}
      onClick={() => setOpen(!open)}
    >
      <i /><i />
    </button>
  )
}
