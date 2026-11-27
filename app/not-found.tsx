import './globals.css'
import { PageHero } from '@/components/Blocks'
import { Title } from '@/components/ui/Title'
import { Btn } from '@/components/ui/Btn'
import { SiteChrome } from '@/components/ui/SiteChrome'
import PageShell from './(site)/template'

export const metadata = { title: 'Page not found', robots: { index: false } }

export default function NotFound() {
  return (
    <SiteChrome>
      <PageShell>
        <div className="wrap">
          <PageHero>
            <div className="phero-b">
              <Title lines={['Page', 'not found']} sup="(404)" />
              <div>
                <p className="lead fade" style={{ ['--d' as string]: '.3s' }}>This page does not exist or has moved. The templates are still where you left them.</p>
                <Btn href="/templates" className="fade" style={{ ['--d' as string]: '.4s' }}>Browse templates</Btn>
              </div>
            </div>
          </PageHero>
        </div>
      </PageShell>
    </SiteChrome>
  )
}
