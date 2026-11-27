import { NextResponse } from 'next/server'

/**
 * Contact form endpoint.
 * Sends the message through Resend when RESEND_API_KEY is set (see .env.example).
 * Without it, it answers 501 and the form shows the message ready to send by email.
 */
export async function POST(req: Request) {
  const body = await req.json().catch(() => null)
  const topic = String(body?.topic ?? '').slice(0, 80)
  const name = String(body?.name ?? '').trim().slice(0, 120)
  const email = String(body?.email ?? '').trim().slice(0, 200)
  const message = String(body?.message ?? '').trim().slice(0, 5000)

  if (name.length < 2 || !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email) || message.length < 10) {
    return NextResponse.json({ error: 'Invalid form' }, { status: 400 })
  }

  const key = process.env.RESEND_API_KEY
  if (!key) return NextResponse.json({ error: 'Email sending is not configured' }, { status: 501 })

  const res = await fetch('https://api.resend.com/emails', {
    method: 'POST',
    headers: { Authorization: `Bearer ${key}`, 'Content-Type': 'application/json' },
    body: JSON.stringify({
      from: process.env.CONTACT_FROM_EMAIL || 'Templato <onboarding@resend.dev>',
      to: [process.env.CONTACT_TO_EMAIL || 'maxmudazimov001@gmail.com'],
      reply_to: email,
      subject: `Templato — ${topic || 'New message'}`,
      text: `Topic: ${topic}\nName: ${name}\nEmail: ${email}\n\n${message}`,
    }),
  })
  if (!res.ok) return NextResponse.json({ error: 'Could not send' }, { status: 502 })
  return NextResponse.json({ ok: true })
}
