import { PageHero } from '@/components/Blocks'
import { Title } from '@/components/ui/Title'
import { Btn } from '@/components/ui/Btn'

export default function NotFound() {
  return (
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
  )
}
