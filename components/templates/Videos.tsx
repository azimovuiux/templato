'use client'
import { useRef, useState } from 'react'
import { Play } from 'lucide-react'
import { img } from '@/lib/site'
import type { TemplateVideo } from '@/content/templates'

function VideoCard({ v, onPlay }: { v: TemplateVideo; onPlay: (el: HTMLVideoElement) => void }) {
  const ref = useRef<HTMLVideoElement>(null)
  const [playing, setPlaying] = useState(false)
  return (
    <figure className={`vcard rv ${playing ? 'playing' : ''}`}>
      <video ref={ref} preload="none" playsInline controls={playing} poster={img(v.poster)} src={v.src} onEnded={() => setPlaying(false)} />
      <button className="vplay" aria-label={`Play ${v.title}`} onClick={() => { const el = ref.current!; onPlay(el); setPlaying(true); el.play().catch(() => {}) }}>
        <span><Play strokeWidth={1.75} /></span>
      </button>
      <figcaption>{v.title}</figcaption>
    </figure>
  )
}

/** Video grid. Only one video plays at a time. */
export function Videos({ videos }: { videos: TemplateVideo[] }) {
  const current = useRef<HTMLVideoElement | null>(null)
  const onPlay = (el: HTMLVideoElement) => { if (current.current && current.current !== el) current.current.pause(); current.current = el }
  return <div className="vgrid">{videos.map((v) => <VideoCard key={v.src} v={v} onPlay={onPlay} />)}</div>
}
