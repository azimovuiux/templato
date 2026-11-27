'use client'
import Link from 'next/link'
import { useState } from 'react'
import { img } from '@/lib/site'
import type { ArticleCard as Data } from '@/lib/articles'
import { ArticleCard } from '../Cards'

/** Category chips, the featured (newest) article and the grid */
export function ArticleList({ articles, categories }: { articles: Data[]; categories: string[] }) {
  const [cat, setCat] = useState('All')
  const [first, ...rest] = articles
  const list = cat === 'All' ? rest : articles.filter((a) => a.category === cat)
  return (
    <>
      <div className="toolbar rv">
        <div className="chips" role="group" aria-label="Filter articles">
          {categories.map((c) => <button key={c} className={`chip ${cat === c ? 'on' : ''}`} aria-pressed={cat === c} onClick={() => setCat(c)}>{c}</button>)}
        </div>
      </div>
      {cat === 'All' && first && (
        <Link className="feat-art rv" data-cur="Read" href={`/articles/${first.slug}`}>
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <div className="im"><img decoding="async" src={img(first.cover)} alt="" /></div>
          <div>
            <div className="meta"><span className="c">{first.category}</span><span>{first.dateText}</span><span>{first.read} min read</span></div>
            <h2>{first.title}</h2>
            <p>{first.excerpt}</p>
          </div>
        </Link>
      )}
      <div className="agrid">{list.map((a) => <ArticleCard key={a.slug} a={a} />)}</div>
    </>
  )
}
