import type { Metadata } from 'next'
import { PageHero, BandCta, Faq } from '@/components/Blocks'
import { Title } from '@/components/ui/Title'
import { Btn } from '@/components/ui/Btn'
import { Timeline } from '@/components/launch/Timeline'
import { getLaunch } from '@/lib/content'

export const metadata: Metadata = {
  title: 'Launch in 1 day',
  description: 'Send your content and Templato sets up your Framer template, connects your domain and publishes your site within one day.',
  alternates: { canonical: '/launch' },
}

export default async function LaunchPage() {
  const l = await getLaunch()
  return (
    <div className="wrap">
      <PageHero active="launch">
        <div className="phero-b">
          <Title lines={['Launch', 'in 1 day']} />
          <div>
            <p className="lead fade" style={{ ['--d' as string]: '.3s' }}>{l.lead}</p>
            <Btn href="/contact" className="fade" style={{ ['--d' as string]: '.4s' }}>Start your launch</Btn>
          </div>
        </div>
      </PageHero>
      <Timeline title={l.stepsTitle} text={l.stepsText} steps={l.steps} />
      {l.faq.length > 0 && <Faq title={l.faqTitle} intro={l.faqIntro} items={l.faq.map((f): [string, string] => [f.q, f.a])} />}
      <BandCta title={l.ctaTitle} text={l.ctaText} label="Start your launch" href="/contact" />
    </div>
  )
}
