import { Database, Rocket, Search, Smartphone, Sparkles, Trophy } from 'lucide-react'
import { img } from '@/lib/site'
import { TEMPLATES } from '@/content/templates'
import { Btn } from '../ui/Btn'
import { LogoMark } from '../ui/Logo'

const dl = (s: string) => ({ ['--dl' as string]: s })
const FEATURES = [
  { Icon: Database, title: 'CMS collections', text: 'Projects, products and articles you update in one place.' },
  { Icon: Smartphone, title: 'Responsive layouts', text: 'Pages laid out for desktop, tablet and phone.' },
  { Icon: Search, title: 'SEO settings', text: 'Titles, descriptions and sharing images ready to fill.' },
  { Icon: Sparkles, title: 'Smooth motion', text: 'Calm animations that run on the live site.' },
]

/* eslint-disable @next/next/no-img-element */
export function Bento() {
  return (
    <section className="bento">
      <div className="bt a rv">
        <span className="gl a"><LogoMark /></span>
        <h2>Made for the people who build on Framer</h2>
        <div>
          <p>Duplicate a template, drop in your content and publish. Everything you need is already set up.</p>
          <Btn href="/templates" variant="light">Browse templates</Btn>
        </div>
      </div>
      <div className="bt b rv" style={dl('.08s')}>
        <div className="avs">{['p1', 'p3', 'p5', 'p6', 'p8'].map((p) => <img key={p} decoding="async" src={img(p)} alt="" />)}</div>
        <div className="row"><span className="num">{TEMPLATES.length}</span><small style={{ textAlign: 'right' }}>Templates<br />on Framer</small></div>
      </div>
      <div className="bt c rv" style={dl('.16s')}>
        <span className="trophy"><Trophy strokeWidth={1.75} />Framer trending</span>
        <div><span className="num">#1</span><p style={{ marginTop: 10 }}>Our Louver template reached first place on Framer&apos;s trending list.</p></div>
      </div>
      <div className="bt d rv" style={dl('.12s')}><img decoding="async" src={img('p7')} alt="" /></div>
      <div className="bt e rv" style={dl('.2s')}>
        <span className="trophy"><Rocket strokeWidth={1.75} />Launch service</span>
        <div><span className="num">1 day</span><p style={{ marginTop: 10 }}>Send your content, we set up the template and connect your domain.</p></div>
      </div>
      <div className="bt f rv" style={dl('.1s')}>
        <div className="f-head"><h3>What you get with our templates</h3></div>
        <div className="feats">
          {FEATURES.map(({ Icon, title, text }) => (
            <div className="feat-i" key={title}><Icon strokeWidth={1.75} /><b>{title}</b><span>{text}</span></div>
          ))}
        </div>
      </div>
    </section>
  )
}
