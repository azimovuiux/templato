import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { ArrowLeft } from 'lucide-react'
import { PageHero, BandCta } from '@/components/Blocks'
import { Title } from '@/components/ui/Title'
import { Btn } from '@/components/ui/Btn'
import { TemplateCard } from '@/components/Cards'
import { Gallery } from '@/components/templates/Gallery'
import { Videos } from '@/components/templates/Videos'
import { getTemplate, getTemplates } from '@/lib/content'
import { pageCount } from '@/lib/site'

type Props = { params: Promise<{ slug: string }> }

export async function generateStaticParams() {
  return (await getTemplates()).map((t) => ({ slug: t.slug }))
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const t = await getTemplate((await params).slug)
  if (!t) return {}
  return {
    title: `${t.name} — ${t.sub}`,
    description: t.best,
    alternates: { canonical: `/templates/${t.slug}` },
    openGraph: { title: `${t.name} — ${t.sub}`, description: t.best, images: [{ url: t.images[0] }] },
  }
}

export default async function TemplatePage({ params }: Props) {
  const t = await getTemplate((await params).slug)
  if (!t) notFound()
  const TEMPLATES = await getTemplates()
  const count = pageCount(t)
  const facts: [string, string | number][] = [
    ['Category', t.cat],
    [t.unit === 'sections' ? 'Sections' : 'Pages', count || 'See listing'],
    ['Images', t.images.length],
    ['Videos', t.videos.length || 'None yet'],
    ['Price', 'Free'],
    ['Agent template', t.agent ? 'Yes' : 'No'],
  ]
  const related = [...TEMPLATES.filter((x) => x.slug !== t.slug && x.group === t.group), ...TEMPLATES.filter((x) => x.slug !== t.slug && x.group !== t.group)].slice(0, 2)

  return (
    <div className="wrap">
      <PageHero active="templates">
        <div className="phero-b" id="dHead">
          <div>
            <Link className="back" href="/templates"><ArrowLeft strokeWidth={1.75} />All templates</Link>
            <Title lines={t.name.toUpperCase().split(' ')} />
          </div>
          <div>
            <p className="lead fade" style={{ ['--d' as string]: '.3s' }}>{t.sub}{t.agent ? '. Ready as a Framer Agent template.' : ''}</p>
            <div className="btns fade" style={{ ['--d' as string]: '.4s' }}>
              <Btn href={t.url}>Get it free on Framer</Btn>
              {t.live && <Btn href={t.live} variant="light">Live preview</Btn>}
            </div>
          </div>
        </div>
      </PageHero>

      <Gallery images={t.images} name={t.name} />

      <section className="sec">
        <div className="dgrid">
          <div className="rv">
            <h2 className="h">About this template</h2>
            <p className="lead-d">{t.best}</p>
            <div className="desc">{t.description.map((p) => <p key={p}>{p}</p>)}</div>
            {t.pages.length > 0 && (
              <>
                <h3 className="sub-h">{t.unit === 'sections' ? 'Sections' : 'Pages'}</h3>
                <div className="pagelist">{t.pages.map((p) => <span key={p}>{p}</span>)}</div>
              </>
            )}
          </div>
          <div className="rv" style={{ ['--dl' as string]: '.1s' }}>
            <dl className="facts">{facts.map(([k, v]) => <div key={k}><dt>{k}</dt><dd>{v}</dd></div>)}</dl>
            <Btn href={t.url} className="facts-btn">Get it free on Framer</Btn>
          </div>
        </div>
      </section>

      {t.videos.length > 0 && (
        <section className="sec">
          <div className="sec-h"><h2 className="h rv">Videos</h2><p className="sec-p rv" style={{ ['--dl' as string]: '.08s' }}>See the motion and the pages in action.</p></div>
          <Videos videos={t.videos} />
        </section>
      )}

      <BandCta title="Want it live tomorrow?" text="Send us your content and we set this template up for you, connect your domain and publish within one day." label="Start a 1-day launch" href="/launch" />

      <section className="sec">
        <div className="sec-h"><h2 className="h rv">More templates</h2><Btn href="/templates" variant="line" className="rv">All templates</Btn></div>
        <div className="tgrid">{related.map((x) => <TemplateCard key={x.slug} t={x} />)}</div>
      </section>
    </div>
  )
}
