import { Hero } from '@/components/home/Hero'
import { Marquee } from '@/components/home/Marquee'
import { Manifesto } from '@/components/home/Manifesto'
import { Bento } from '@/components/home/Bento'
import { Services } from '@/components/home/Services'
import { TemplateCard, ArticleCard } from '@/components/Cards'
import { Btn } from '@/components/ui/Btn'
import { FEATURED, getTemplate } from '@/content/templates'
import { getArticles, toCard } from '@/lib/articles'

export default function HomePage() {
  const featured = FEATURED.map((s) => getTemplate(s)!).filter(Boolean)
  const articles = getArticles().slice(0, 3).map(toCard)
  return (
    <>
      <Hero />
      <Marquee />
      <div className="wrap">
        <Manifesto />
        <Bento />
        <Services />
        <section className="work" id="work">
          <div className="work-h">
            <h2 className="h rv">Latest templates</h2>
            <Btn href="/templates" variant="line" className="rv" style={{ ['--dl' as string]: '.1s' }}>View all templates</Btn>
          </div>
          <div className="grid">
            {featured.map((t, i) => <TemplateCard key={t.slug} t={t} reveal="clip" style={{ ['--dl' as string]: `${(i % 2) * 0.14}s` }} />)}
          </div>
        </section>
        <section className="sec" id="articles">
          <div className="sec-h">
            <h2 className="h rv">Latest articles</h2>
            <Btn href="/articles" variant="line" className="rv" style={{ ['--dl' as string]: '.1s' }}>All articles</Btn>
          </div>
          <div className="agrid">{articles.map((a) => <ArticleCard key={a.slug} a={a} />)}</div>
        </section>
      </div>
    </>
  )
}
