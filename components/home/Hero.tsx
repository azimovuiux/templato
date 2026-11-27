import Link from 'next/link'
import { ArrowUpRight } from 'lucide-react'
import { img } from '@/lib/site'
import { TEMPLATES, getTemplate, HERO_FEATURED } from '@/content/templates'
import { TopBar } from '../ui/TopBar'
import { Btn } from '../ui/Btn'
import { Title } from '../ui/Title'
import { LogoBadge } from '../ui/Logo'

const d = (s: string) => ({ ['--d' as string]: s })

/* eslint-disable @next/next/no-img-element */
export function Hero() {
  const featured = getTemplate(HERO_FEATURED)!
  const latest = getTemplate('maverini')!
  return (
    <div className="wrap">
      <section className="hero" id="top">
        <div className="hero-fig">
          <div className="ph"><img decoding="async" src={img('hero')} alt={`${featured.name} template hero`} fetchPriority="high" /></div>
          <Link className="feat glass-d fade" style={d('1.2s')} href={`/templates/${featured.slug}`}>
            <LogoBadge />
            <span><small>Featured template</small><b>{featured.name}</b></span>
            <i><b><ArrowUpRight strokeWidth={1.75} /></b><b aria-hidden="true"><ArrowUpRight strokeWidth={1.75} /></b></i>
          </Link>
        </div>
        <div className="hero-in">
          <TopBar active="home" />
          <div className="title">
            <Title lines={['Launch', 'Ready']} sup="('26)" />
            <p className="lead fade" style={d('.8s')}>Premium Framer templates that look finished on day one and stay easy to edit, so you launch faster.</p>
            <Btn href="#work" className="fade" style={d('.9s')}>Browse templates</Btn>
          </div>
          <p className="mid-r fade" style={d('1s')}>For designers, studios and founders who ship on Framer</p>
          <div className="stat glass-l fade" style={d('1.05s')}>
            <div className="stat-a">
              <b>{TEMPLATES.length}</b>
              <small>Templates live on the Framer Marketplace</small>
              <div className="thumbs">{['p1', 'p3', 'p5', 'p8'].map((p) => <img key={p} decoding="async" src={img(p)} alt="" />)}</div>
              <Link className="roll-h" href="/templates"><span className="roll"><span>Explore all</span><span aria-hidden="true">Explore all</span></span></Link>
            </div>
            <div className="stat-b"><img decoding="async" src={img('p2')} alt="" /><div><b>1 day</b><small>Launch service</small></div></div>
          </div>
          <Link className="new glass-l fade" style={d('1.15s')} href={`/templates/${latest.slug}`}>
            <div className="new-h"><div><small>Just released</small><b>{latest.name}</b></div>{latest.agent && <span className="tag">Agent template</span>}</div>
            <div className="new-img"><img decoding="async" src={img(latest.images[0])} alt={`${latest.name} template preview`} /><span className="round glass-d"><ArrowUpRight strokeWidth={1.75} /></span></div>
          </Link>
        </div>
      </section>
    </div>
  )
}
