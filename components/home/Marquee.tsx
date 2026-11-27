import Link from 'next/link'
import { TEMPLATES } from '@/content/templates'
import { LogoMark } from '../ui/Logo'

/** Slow, endless row of template names. Pauses on hover. */
export function Marquee() {
  const row = (hidden?: boolean) => (
    <div className="strip-t" aria-hidden={hidden || undefined}>
      {TEMPLATES.map((t) => (
        <span key={t.slug} style={{ display: 'contents' }}>
          <Link href={`/templates/${t.slug}`} tabIndex={hidden ? -1 : undefined}>{t.name}</Link>
          <LogoMark />
        </span>
      ))}
    </div>
  )
  return <div className="strip" aria-label="Our templates">{row()}{row(true)}</div>
}
