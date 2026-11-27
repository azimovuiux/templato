'use client'
import { useState, type FormEvent } from 'react'
import { ArrowRight, Copy } from 'lucide-react'
import { SITE } from '@/lib/site'
import { Btn } from '../ui/Btn'

const TOPICS = SITE.contactTopics.length ? SITE.contactTopics : ['General question']

/**
 * Sends to /api/contact. When email sending is not configured (no RESEND_API_KEY) or fails,
 * it shows the message ready to send from the visitor's email app or to copy.
 */
export function ContactForm() {
  const [topic, setTopic] = useState(TOPICS[0])
  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [msg, setMsg] = useState('')
  const [bad, setBad] = useState<Record<string, boolean>>({})
  const [state, setState] = useState<'idle' | 'sending' | 'sent' | 'manual'>('idle')
  const [copied, setCopied] = useState('')

  const text = `Hello Templato,\n\nTopic: ${topic}\n\n${msg.trim()}\n\n${name.trim()}\n${email.trim()}`
  const mailto = `mailto:${SITE.email}?subject=${encodeURIComponent('Templato — ' + topic)}&body=${encodeURIComponent(text)}`

  const submit = async (e: FormEvent) => {
    e.preventDefault()
    const errors = { name: name.trim().length < 2, email: !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email.trim()), msg: msg.trim().length < 10 }
    setBad(errors)
    if (Object.values(errors).some(Boolean)) return
    setState('sending')
    try {
      const res = await fetch('/api/contact', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ topic, name, email, message: msg }) })
      setState(res.ok ? 'sent' : 'manual')
    } catch {
      setState('manual')
    }
  }

  const copy = async () => {
    try { await navigator.clipboard.writeText(text); setCopied(`Copied. Paste it into an email to ${SITE.email}.`) }
    catch { setCopied('Select the text above and copy it.') }
  }

  if (state === 'sent') {
    return (
      <div className="form rv"><div className="done" style={{ display: 'flex' }}>
        <h3>Thank you, your message is on its way</h3>
        <p className="done-p">We read every message and reply by email.</p>
        <div className="btns"><Btn variant="line" icon={null} onClick={() => { setState('idle'); setMsg('') }}>Send another</Btn></div>
      </div></div>
    )
  }

  return (
    <form className={`form rv ${state === 'manual' ? 'sent' : ''}`} onSubmit={submit} noValidate>
      <div className="fbody" style={{ display: 'flex', flexDirection: 'column', gap: 20 }}>
        <div className="field">
          <span className="lb">What can we help with?</span>
          <div className="chips">
            {TOPICS.map((t) => <button type="button" key={t} className={`chip ${topic === t ? 'on' : ''}`} aria-pressed={topic === t} onClick={() => setTopic(t)}>{t}</button>)}
          </div>
        </div>
        <div className="frow">
          <div className={`field ${bad.name ? 'bad' : ''}`}><label htmlFor="cname">Name</label><input id="cname" autoComplete="name" value={name} onChange={(e) => setName(e.target.value)} /><span className="err">Please add your name.</span></div>
          <div className={`field ${bad.email ? 'bad' : ''}`}><label htmlFor="cemail">Email</label><input id="cemail" type="email" autoComplete="email" value={email} onChange={(e) => setEmail(e.target.value)} /><span className="err">Please add a valid email.</span></div>
        </div>
        <div className={`field ${bad.msg ? 'bad' : ''}`}><label htmlFor="cmsg">Message</label><textarea id="cmsg" placeholder="Which template, what you need and when you'd like to launch" value={msg} onChange={(e) => setMsg(e.target.value)} /><span className="err">A few words about your project, please.</span></div>
        <Btn type="submit" variant="light" icon={ArrowRight}>{state === 'sending' ? 'Sending…' : 'Send message'}</Btn>
      </div>
      <div className="done">
        <h3>Your message is ready</h3>
        <p className="done-p">Send it from your email app, or copy it and send it to {SITE.email}.</p>
        <pre>{text}</pre>
        <div className="btns">
          <Btn href={mailto} variant="light">Open email app</Btn>
          <Btn variant="line" icon={Copy} onClick={copy}>Copy message</Btn>
          <Btn variant="line" icon={null} onClick={() => setState('idle')}>Edit</Btn>
        </div>
        <span className="copied" aria-live="polite">{copied}</span>
      </div>
    </form>
  )
}
