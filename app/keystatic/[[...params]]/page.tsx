import { notFound } from 'next/navigation'
import { adminEnabled } from '@/lib/admin'
import KeystaticApp from '../keystatic'

export default function Page() {
  if (!adminEnabled) notFound()
  return <KeystaticApp />
}
