import type { MetadataRoute } from 'next'
import { SITE } from '@/lib/site'
import { TEMPLATES } from '@/content/templates'
import { getArticles } from '@/lib/articles'

export default function sitemap(): MetadataRoute.Sitemap {
  const now = new Date()
  const pages = ['', '/templates', '/launch', '/articles', '/contact'].map((p) => ({ url: SITE.url + p, lastModified: now }))
  const templates = TEMPLATES.map((t) => ({ url: `${SITE.url}/templates/${t.slug}`, lastModified: now }))
  const articles = getArticles().map((a) => ({ url: `${SITE.url}/articles/${a.slug}`, lastModified: new Date(a.date) }))
  return [...pages, ...templates, ...articles]
}
