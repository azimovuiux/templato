import type { Metadata } from 'next'
import { PageHero, BandCta } from '@/components/Blocks'
import { Title } from '@/components/ui/Title'
import { Btn } from '@/components/ui/Btn'
import { Catalog } from '@/components/templates/Catalog'
import { TEMPLATES } from '@/content/templates'

export const metadata: Metadata = {
  title: 'Templates',
  description: 'Browse every Templato Framer template: agency, AI and SaaS, e-commerce, architecture, real estate and portfolio.',
  alternates: { canonical: '/templates' },
}

export default function TemplatesPage() {
  return (
    <div className="wrap">
      <PageHero active="templates">
        <div className="phero-b">
          <Title lines={['All', 'Templates']} sup={`(${TEMPLATES.length})`} />
          <div>
            <p className="lead fade" style={{ ['--d' as string]: '.3s' }}>Every Templato template is free on the Framer Marketplace. Pick one, duplicate it and make it yours.</p>
            <Btn href="/launch" className="fade" style={{ ['--d' as string]: '.4s' }}>Launch it in 1 day</Btn>
          </div>
        </div>
      </PageHero>
      <Catalog />
      <BandCta title="Found the one? We can launch it tomorrow." text="Send your content and we set up the template, connect your domain and publish within one day." label="See the launch service" href="/launch" />
    </div>
  )
}
