import { makeRouteHandler } from '@keystatic/next/route-handler'
import config from '../../../../keystatic.config'
import { adminEnabled } from '@/lib/admin'

const off = () => new Response('Not found', { status: 404 })
const handler = adminEnabled ? makeRouteHandler({ config }) : { GET: off, POST: off }

export const GET = handler.GET
export const POST = handler.POST
