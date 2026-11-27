'use client'
import { useRef, useState } from 'react'
import { ArrowLeft, ArrowRight } from 'lucide-react'
import { img } from '@/lib/site'

/** Main image with crossfade, arrows, thumbnails, keyboard arrows and swipe */
export function Gallery({ images, name }: { images: string[]; name: string }) {
  const [i, setI] = useState(0)
  const [prev, setPrev] = useState<number | null>(null)
  const sx = useRef<number | null>(null)
  const n = images.length
  const show = (k: number) => {
    const next = (k + n) % n
    if (next === i) return
    setPrev(i)
    setI(next)
    setTimeout(() => setPrev(null), 700)
  }

  /* eslint-disable @next/next/no-img-element */
  return (
    <section className="gal clip" aria-label={`${name} gallery`}>
      <div
        className="gal-main"
        tabIndex={0}
        aria-roledescription="carousel"
        onKeyDown={(e) => { if (e.key === 'ArrowRight') show(i + 1); if (e.key === 'ArrowLeft') show(i - 1) }}
        onPointerDown={(e) => { sx.current = e.clientX }}
        onPointerUp={(e) => { if (sx.current !== null && Math.abs(e.clientX - sx.current) > 40) show(i + (e.clientX < sx.current ? 1 : -1)); sx.current = null }}
      >
        {prev !== null && <img key={`p${prev}`} decoding="async" src={img(images[prev])} alt="" />}
        <img key={`c${i}`} className="gal-cur" decoding="async" src={img(images[i])} alt={`${name} preview ${i + 1} of ${n}`} />
        {n > 1 && (
          <div className="gal-ui">
            <span className="gal-count" aria-live="polite">{i + 1} / {n}</span>
            <span className="gal-nav">
              <button className="gal-btn" aria-label="Previous image" onClick={() => show(i - 1)}><ArrowLeft strokeWidth={1.75} /></button>
              <button className="gal-btn" aria-label="Next image" onClick={() => show(i + 1)}><ArrowRight strokeWidth={1.75} /></button>
            </span>
          </div>
        )}
      </div>
      {n > 1 && (
        <div className="gal-thumbs">
          {images.map((m, k) => (
            <button key={m + k} className={k === i ? 'on' : ''} aria-label={`Show image ${k + 1}`} aria-current={k === i} onClick={() => show(k)}>
              <img decoding="async" loading="lazy" src={img(m)} alt="" />
            </button>
          ))}
        </div>
      )}
    </section>
  )
}
