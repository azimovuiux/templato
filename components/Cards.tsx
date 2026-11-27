import Link from 'next/link'
import type { CSSProperties } from 'react'
import { img } from '@/lib/site'
import { pagesLabel, type Template } from '@/content/templates'
import type { ArticleCard as ArticleCardData } from '@/lib/articles'

/** Template card: image with name, subtitle and badges. The pointer turns into "View" over it. */
export function TemplateCard({ t, reveal = 'rv', style }: { t: Template; reveal?: 'rv' | 'clip'; style?: CSSProperties }) {
  const pages = pagesLabel(t)
  return (
    <Link className={`tpl ${reveal}`} data-cur="View" href={`/templates/${t.slug}`} style={style}>
      {/* eslint-disable-next-line @next/next/no-img-element */}
      <img decoding="async" loading="lazy" src={img(t.images[0])} alt={`${t.name} template preview`} />
      <div className="tpl-i">
        <h3>{t.name}</h3>
        <p className="tsub">{t.sub}</p>
        <div className="badges">
          <span>{t.cat}</span>
          {pages && <span>{pages}</span>}
          {t.agent && <span>Agent template</span>}
        </div>
      </div>
    </Link>
  )
}

export function ArticleCard({ a }: { a: ArticleCardData }) {
  return (
    <Link className="acard rv" data-cur="Read" href={`/articles/${a.slug}`}>
      <div className="im">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img decoding="async" loading="lazy" src={img(a.cover)} alt="" />
      </div>
      <div className="meta"><span className="c">{a.category}</span><span>{a.dateText}</span><span>{a.read} min read</span></div>
      <h3>{a.title}</h3>
      <p>{a.excerpt}</p>
    </Link>
  )
}
