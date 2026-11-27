import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { ArrowLeft } from 'lucide-react'
import { PageHero } from '@/components/Blocks'
import { Btn } from '@/components/ui/Btn'
import { ArticleCard } from '@/components/Cards'
import { ReadingProgress } from '@/components/articles/ReadingProgress'
import { getArticle, getArticles, toCard } from '@/lib/articles'
import { img } from '@/lib/site'

type Props = { params: Promise<{ slug: string }> }

export function generateStaticParams() {
  return getArticles().map((a) => ({ slug: a.slug }))
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const a = getArticle((await params).slug)
  if (!a) return {}
  return {
    title: a.title,
    description: a.excerpt,
    alternates: { canonical: `/articles/${a.slug}` },
    openGraph: { type: 'article', title: a.title, description: a.excerpt, publishedTime: a.date, images: [{ url: img(a.cover) }] },
  }
}

export default async function ArticlePage({ params }: Props) {
  const a = getArticle((await params).slug)
  if (!a) notFound()
  const related = getArticles().filter((x) => x.slug !== a.slug).slice(0, 3).map(toCard)
  return (
    <>
      <ReadingProgress target="#article-body" />
      <div className="wrap">
        <PageHero active="articles" className="art">
          <header className="ahead">
            <Link className="back" href="/articles"><ArrowLeft strokeWidth={1.75} />All articles</Link>
            <div className="meta"><span className="c">{a.category}</span><span>{a.dateText}</span><span>{a.read} min read</span></div>
            <h1 className="at">{a.title}</h1>
            <p>{a.excerpt}</p>
          </header>
        </PageHero>
        <article>
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <div className="acover clip"><img decoding="async" src={img(a.cover)} alt="" /></div>
          <div className="prose" id="article-body" dangerouslySetInnerHTML={{ __html: a.html }} />
        </article>
        <section className="sec">
          <div className="sec-h"><h2 className="h rv">Keep reading</h2><Btn href="/articles" variant="line" className="rv">All articles</Btn></div>
          <div className="agrid">{related.map((r) => <ArticleCard key={r.slug} a={r} />)}</div>
        </section>
      </div>
    </>
  )
}
