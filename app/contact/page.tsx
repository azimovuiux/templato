import type { Metadata } from 'next'
import { ArrowUpRight, Check, Mail } from 'lucide-react'
import { PageHero } from '@/components/Blocks'
import { Title } from '@/components/ui/Title'
import { ContactForm } from '@/components/contact/ContactForm'
import { SITE } from '@/lib/site'

export const metadata: Metadata = {
  title: 'Contact',
  description: 'Contact Templato about a template setup, a one-day launch or a custom Framer site.',
  alternates: { canonical: '/contact' },
}

const dl = (s: string) => ({ ['--dl' as string]: s })

export default function ContactPage() {
  return (
    <div className="wrap">
      <PageHero active="contact">
        <div className="phero-b">
          <Title lines={["Let's", 'talk']} />
          <div><p className="lead fade" style={{ ['--d' as string]: '.3s' }}>Tell us about your project, a template setup or a one-day launch.</p></div>
        </div>
      </PageHero>
      <section className="sec">
        <div className="cgrid">
          <ContactForm />
          <div className="side">
            <div className="icard light rv" style={dl('.08s')}><span className="ic"><Mail strokeWidth={1.75} /></span><div><h3>Email</h3><p className="mailbig">{SITE.email}</p></div></div>
            <div className="icard rv" style={dl('.16s')}>
              <div>
                <h3 style={{ marginBottom: 22 }}>What happens next</h3>
                <ul className="ticks">
                  {['We read your message and the template you picked', 'We reply with questions or a clear quote', 'We agree on the plan and start'].map((t) => <li key={t}><Check strokeWidth={1.75} />{t}</li>)}
                </ul>
              </div>
            </div>
            <a className="icard rv" style={{ ...dl('.24s'), minHeight: 0 }} href={SITE.framerProfile}>
              <div className="row" style={{ alignItems: 'center' }}>
                <div><h3>Our Framer profile</h3><p>All templates on the Framer Marketplace</p></div>
                <span className="ic"><ArrowUpRight strokeWidth={1.75} /></span>
              </div>
            </a>
          </div>
        </div>
      </section>
    </div>
  )
}
