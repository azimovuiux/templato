import 'server-only'
import { cache } from 'react'
import { createReader } from '@keystatic/core/reader'
import Markdoc from '@markdoc/markdoc'
import keystaticConfig from '../keystatic.config'

/**
 * Server-side access to everything edited in the admin panel (/keystatic).
 * Data comes from the files in content/; see keystatic.config.ts for the fields.
 */
const reader = createReader(process.cwd(), keystaticConfig)

export type TemplateGroup = 'agency' | 'ai' | 'shop' | 'space' | 'portfolio' | 'launch'
export type TemplateVideo = { src: string; poster: string; title: string }
export type Template = {
  slug: string
  name: string
  order: number
  sub: string
  group: TemplateGroup
  cat: string
  agent: boolean
  url: string
  live: string | null
  images: string[]
  best: string
  description: string[]
  videos: TemplateVideo[]
  pages: string[]
  pageCount: number | null
  unit: 'pages' | 'sections'
}

export const getTemplates = cache(async (): Promise<Template[]> => {
  const all = await reader.collections.templates.all()
  return all
    .map(({ slug, entry }) => ({
      ...entry,
      slug,
      group: entry.group as TemplateGroup,
      unit: entry.unit as Template['unit'],
      images: [...entry.images],
      description: [...entry.description],
      pages: [...entry.pages],
      videos: entry.videos.map((v) => ({ ...v })),
    }))
    .sort((a, b) => a.order - b.order || a.name.localeCompare(b.name))
})

export const getTemplate = async (slug: string) => (await getTemplates()).find((t) => t.slug === slug)

export type Article = {
  slug: string
  title: string
  excerpt: string
  category: string
  date: string
  dateText: string
  cover: string
  read: number
  html: string
}
/** Card-sized data without the body, safe to pass to client components */
export type ArticleCard = Omit<Article, 'html'>

/** All articles, newest first */
export const getArticles = cache(async (): Promise<Article[]> => {
  const all = await reader.collections.articles.all({ resolveLinkedFiles: true })
  return all
    .map(({ slug, entry }) => {
      const tree = Markdoc.transform(entry.content.node)
      const html = Markdoc.renderers.html(tree instanceof Markdoc.Tag ? tree.children : tree)
      const words = html.replace(/<[^>]+>/g, ' ').trim().split(/\s+/).length
      return {
        slug,
        title: entry.title,
        excerpt: entry.excerpt,
        category: entry.category,
        date: entry.date,
        dateText: new Date(entry.date + 'T12:00:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }),
        cover: entry.cover,
        read: Math.max(2, Math.round(words / 200)),
        html,
      }
    })
    .sort((a, b) => (a.date < b.date ? 1 : -1))
})

export const getArticle = async (slug: string) => (await getArticles()).find((a) => a.slug === slug)
export const toCard = ({ html: _html, ...rest }: Article): ArticleCard => rest

export const getHome = cache(async () => reader.singletons.home.readOrThrow())
export const getLaunch = cache(async () => reader.singletons.launch.readOrThrow())
export type HomeContent = Awaited<ReturnType<typeof getHome>>
export type LaunchContent = Awaited<ReturnType<typeof getLaunch>>
