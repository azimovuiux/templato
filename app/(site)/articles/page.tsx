import type { Metadata } from 'next'
import { PageHero } from '@/components/Blocks'
import { Title } from '@/components/ui/Title'
import { ArticleList } from '@/components/articles/ArticleList'
import { getArticles, toCard } from '@/lib/content'
import { ARTICLE_CATEGORIES } from '@/lib/site'

export const metadata: Metadata = {
  title: 'Articles',
  description: 'Guides and notes on choosing, editing and launching Framer templates.',
  alternates: { canonical: '/articles' },
}

export default async function ArticlesPage() {
  const articles = (await getArticles()).map(toCard)
  return (
    <div className="wrap">
      <PageHero active="articles">
        <div className="phero-b">
          <Title lines={['Articles']} sup={`(${articles.length})`} />
          <div><p className="lead fade" style={{ ['--d' as string]: '.3s' }}>Guides and notes on choosing, editing and launching Framer templates.</p></div>
        </div>
      </PageHero>
      <ArticleList articles={articles} categories={ARTICLE_CATEGORIES} />
    </div>
  )
}
