import { Database, Globe, LayoutTemplate, Rocket, Search, Smartphone, Sparkles, Trophy } from 'lucide-react'
import type { HomeContent } from '@/lib/content'
import { Btn } from '../ui/Btn'
import { LogoMark } from '../ui/Logo'

const dl = (s: string) => ({ ['--dl' as string]: s })
const ICONS = { database: Database, phone: Smartphone, search: Search, sparkles: Sparkles, layout: LayoutTemplate, globe: Globe }

/* eslint-disable @next/next/no-img-element */
export function Bento({ bento: b, count }: { bento: HomeContent['bento']; count: number }) {
  return (
    <section className="bento">
      <div className="bt a rv">
        <span className="gl a"><LogoMark /></span>
        <h2>{b.title}</h2>
        <div>
          <p>{b.text}</p>
          <Btn href="/templates" variant="light">Browse templates</Btn>
        </div>
      </div>
      <div className="bt b rv" style={dl('.08s')}>
        <div className="avs">{b.avatars.map((p, i) => <img key={p + i} decoding="async" src={p} alt="" />)}</div>
        <div className="row"><span className="num">{count}</span><small style={{ textAlign: 'right' }}>Templates<br />on Framer</small></div>
      </div>
      <div className="bt c rv" style={dl('.16s')}>
        <span className="trophy"><Trophy strokeWidth={1.75} />{b.highlightLabel}</span>
        <div><span className="num">{b.highlightValue}</span><p style={{ marginTop: 10 }}>{b.highlightText}</p></div>
      </div>
      <div className="bt d rv" style={dl('.12s')}><img decoding="async" src={b.image} alt="" /></div>
      <div className="bt e rv" style={dl('.2s')}>
        <span className="trophy"><Rocket strokeWidth={1.75} />Launch service</span>
        <div><span className="num">{b.launchValue}</span><p style={{ marginTop: 10 }}>{b.launchText}</p></div>
      </div>
      <div className="bt f rv" style={dl('.1s')}>
        <div className="f-head"><h3>{b.featuresTitle}</h3></div>
        <div className="feats">
          {b.features.map(({ icon, title, text }) => {
            const Icon = ICONS[icon as keyof typeof ICONS] ?? Sparkles
            return <div className="feat-i" key={title}><Icon strokeWidth={1.75} /><b>{title}</b><span>{text}</span></div>
          })}
        </div>
      </div>
    </section>
  )
}
