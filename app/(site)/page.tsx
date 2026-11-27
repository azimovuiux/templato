import { Hero } from '@/components/home/Hero'
import { Marquee } from '@/components/home/Marquee'
import { Manifesto } from '@/components/home/Manifesto'
import { Bento } from '@/components/home/Bento'
import { Services } from '@/components/home/Services'
import { TemplateCard, ArticleCard } from '@/components/Cards'
import { Btn } from '@/components/ui/Btn'
import { getArticles, getHome, getTemplates, toCard } from '@/lib/content'

export default async function HomePage() {
  const [home, templates, all] = await Promise.all([getHome(), getTemplates(), getArticles()])
  const bySlug = (s: string | null) => templates.find((t) => t.slug === s)
  const featured = home.featured.map(bySlug).filter((t) => t !== undefined)
  const articles = all.slice(0, 3).map(toCard)
  return (
    <>
      <Hero hero={home.hero} count={templates.length} featured={bySlug(home.hero.featured) ?? templates[0]} latest={bySlug(home.hero.justReleased) ?? templates[0]} />
      <Marquee templates={templates} />
      <div className="wrap">
        <Manifesto {...home.manifesto} />
        <Bento bento={home.bento} count={templates.length} />
        <Services {...home.services} />
        <section className="work" id="work">
          <div className="work-h">
            <h2 className="h rv">Latest templates</h2>
            <Btn href="/templates" variant="line" className="rv" style={{ ['--dl' as string]: '.1s' }}>View all templates</Btn>
          </div>
          <div className="grid">
            {featured.map((t, i) => <TemplateCard key={t.slug} t={t} reveal="clip" style={{ ['--dl' as string]: `${(i % 2) * 0.14}s` }} />)}
          </div>
        </section>
        {articles.length > 0 && (
          <section className="sec" id="articles">
            <div className="sec-h">
              <h2 className="h rv">Latest articles</h2>
              <Btn href="/articles" variant="line" className="rv" style={{ ['--dl' as string]: '.1s' }}>All articles</Btn>
            </div>
            <div className="agrid">{articles.map((a) => <ArticleCard key={a.slug} a={a} />)}</div>
          </section>
        )}
      </div>
    </>
  )
}
