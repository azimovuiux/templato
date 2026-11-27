import Link from 'next/link'
import type { Template } from '@/lib/content'
import { LogoMark } from '../ui/Logo'

/** Slow, endless row of template names. Pauses on hover. */
export function Marquee({ templates }: { templates: Pick<Template, 'slug' | 'name'>[] }) {
  const row = (hidden?: boolean) => (
    <div className="strip-t" aria-hidden={hidden || undefined}>
      {templates.map((t) => (
        <span key={t.slug} style={{ display: 'contents' }}>
          <Link href={`/templates/${t.slug}`} tabIndex={hidden ? -1 : undefined}>{t.name}</Link>
          <LogoMark />
        </span>
      ))}
    </div>
  )
  return <div className="strip" aria-label="Our templates">{row()}{row(true)}</div>
}
