import type { Metadata } from 'next'
import { PageHero, BandCta, Faq } from '@/components/Blocks'
import { Title } from '@/components/ui/Title'
import { Btn } from '@/components/ui/Btn'
import { Timeline } from '@/components/launch/Timeline'

export const metadata: Metadata = {
  title: 'Launch in 1 day',
  description: 'Send your content and Templato sets up your Framer template, connects your domain and publishes your site within one day.',
  alternates: { canonical: '/launch' },
}

export default function LaunchPage() {
  return (
    <div className="wrap">
      <PageHero active="launch">
        <div className="phero-b">
          <Title lines={['Launch', 'in 1 day']} />
          <div>
            <p className="lead fade" style={{ ['--d' as string]: '.3s' }}>Send us your content. We set up your template, connect your domain and put your site live within one day.</p>
            <Btn href="/contact" className="fade" style={{ ['--d' as string]: '.4s' }}>Start your launch</Btn>
          </div>
        </div>
      </PageHero>
      <Timeline />
      <Faq
        title="Questions"
        intro="What to expect from the one-day launch."
        items={[
          ['How fast is one day?', 'Your site goes live within one day once we have all your content and access to your domain.'],
          ['What does it cost?', 'It depends on the template and how much content you have. Send us a message and we reply with a clear quote.'],
          ['Can I edit the site afterwards?', 'Yes. It is your Framer project, so you can change text, images and pages whenever you like.'],
          ['Do I need a Framer plan?', 'Publishing on your own domain needs a paid Framer site plan. We tell you which plan fits your site.'],
        ]}
      />
      <BandCta title="Ready when your content is." text="Tell us which template you picked and what you need. We take it from there." label="Start your launch" href="/contact" />
    </div>
  )
}
