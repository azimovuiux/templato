import Link from 'next/link'
import { ArrowUpRight, type LucideIcon } from 'lucide-react'
import type { CSSProperties, ReactNode } from 'react'

type Props = {
  href?: string
  variant?: 'dark' | 'light' | 'line'
  icon?: LucideIcon | null
  children: ReactNode
  className?: string
  style?: CSSProperties
  type?: 'button' | 'submit'
  onClick?: () => void
  id?: string
}

/** Button with a rolling label and a swapping arrow on hover. Never scales. */
export function Btn({ href, variant = 'dark', icon: Icon = ArrowUpRight, children, className = '', style, type = 'button', onClick, id }: Props) {
  const inner = (
    <>
      <span className="roll">
        <span>{children}</span>
        <span aria-hidden="true">{children}</span>
      </span>
      {Icon && (
        <i>
          <b><Icon strokeWidth={1.75} /></b>
          <b aria-hidden="true"><Icon strokeWidth={1.75} /></b>
        </i>
      )}
    </>
  )
  const cls = `btn ${variant} ${className}`.trim()
  if (!href) return <button type={type} className={cls} style={style} onClick={onClick} id={id}>{inner}</button>
  const external = /^(https?:|mailto:|tel:)/.test(href)
  if (external) return <a className={cls} style={style} href={href} id={id}>{inner}</a>
  return <Link className={cls} style={style} href={href} id={id}>{inner}</Link>
}
