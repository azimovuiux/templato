import type { MetadataRoute } from 'next'
import { SITE } from '@/lib/site'
import { getArticles, getTemplates } from '@/lib/content'

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const now = new Date()
  const pages = ['', '/templates', '/launch', '/articles', '/contact'].map((p) => ({ url: SITE.url + p, lastModified: now }))
  const templates = (await getTemplates()).map((t) => ({ url: `${SITE.url}/templates/${t.slug}`, lastModified: now }))
  const articles = (await getArticles()).map((a) => ({ url: `${SITE.url}/articles/${a.slug}`, lastModified: new Date(a.date) }))
  return [...pages, ...templates, ...articles]
}
