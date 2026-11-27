import fs from 'node:fs'
import path from 'node:path'
import matter from 'gray-matter'
import { marked } from 'marked'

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

export const ARTICLE_CATEGORIES = ['All', 'Guides', 'Framer', 'SEO', 'Business']

const DIR = path.join(process.cwd(), 'content/articles')

/** All articles from content/articles/*.md, newest first */
export function getArticles(): Article[] {
  return fs
    .readdirSync(DIR)
    .filter((f) => f.endsWith('.md'))
    .map((file) => {
      const { data, content } = matter(fs.readFileSync(path.join(DIR, file), 'utf8'))
      const date = data.date instanceof Date ? data.date.toISOString().slice(0, 10) : String(data.date)
      const words = content.trim().split(/\s+/).length
      return {
        slug: file.replace(/\.md$/, ''),
        title: String(data.title),
        excerpt: String(data.excerpt ?? ''),
        category: String(data.category ?? 'Guides'),
        date,
        dateText: new Date(date + 'T12:00:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }),
        cover: String(data.cover),
        read: Math.max(2, Math.round(words / 200)),
        html: marked.parse(content, { async: false }) as string,
      }
    })
    .sort((a, b) => (a.date < b.date ? 1 : -1))
}

export const getArticle = (slug: string) => getArticles().find((a) => a.slug === slug)

/** Card-sized data without the body, safe to pass to client components */
export type ArticleCard = Omit<Article, 'html'>
export const toCard = ({ html: _html, ...rest }: Article): ArticleCard => rest
