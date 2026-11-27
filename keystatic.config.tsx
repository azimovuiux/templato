import { config, collection, fields, singleton } from '@keystatic/core'
import { T_PATH } from './components/ui/Logo'
import { ARTICLE_CATEGORIES, FEATURE_ICONS, STEP_ICONS, TEMPLATE_GROUPS } from './lib/options'

/**
 * Templato admin panel (Keystatic, open source: https://keystatic.com).
 * Open /keystatic. Everything edited here is saved as files in this repository:
 *   content/templates/*.json, content/articles/*.md, content/settings.json, content/home.json, content/launch.json
 * Images and videos uploaded here go to public/img/... and public/video/...
 *
 * Storage:
 * - Local (default, `npm run dev`): edits are written straight to the files on your computer.
 * - GitHub (production): set NEXT_PUBLIC_KEYSTATIC_STORAGE=github. Editors log in with GitHub,
 *   every save is a commit and Vercel rebuilds the site. README.md explains the setup.
 */

const github = process.env.NEXT_PUBLIC_KEYSTATIC_STORAGE === 'github'
const repo = (process.env.NEXT_PUBLIC_KEYSTATIC_REPO || 'azimovuiux/templato') as `${string}/${string}`

/** Required image field whose files live in public/img/<folder>/... */
const image = (label: string, folder: string, description?: string) =>
  fields.image({
    label,
    description,
    directory: `public/img/${folder}`,
    publicPath: `/img/${folder}/`,
    validation: { isRequired: true },
  })

const text = (label: string, opts: { multiline?: boolean; description?: string; required?: boolean; defaultValue?: string } = {}) =>
  fields.text({
    label,
    description: opts.description,
    multiline: opts.multiline,
    defaultValue: opts.defaultValue,
    validation: opts.required === false ? undefined : { isRequired: true },
  })

const list = (label: string, itemLabel: string, opts: { description?: string } = {}) =>
  fields.array(fields.text({ label: itemLabel, validation: { isRequired: true } }), {
    label,
    description: opts.description,
    itemLabel: (p) => p.value || itemLabel,
  })

export default config({
  storage: github ? { kind: 'github', repo } : { kind: 'local' },
  ui: {
    brand: {
      name: 'Templato',
      mark: ({ colorScheme }) => (
        <svg viewBox="0 0 121 121" width={24} height={24} aria-hidden="true">
          <rect width="121" height="121" rx="29" fill={colorScheme === 'dark' ? '#fff' : '#000'} />
          <path d={T_PATH} fill={colorScheme === 'dark' ? '#000' : '#fff'} />
        </svg>
      ),
    },
    navigation: {
      Content: ['templates', 'articles'],
      Pages: ['home', 'launch'],
      Site: ['settings'],
    },
  },

  collections: {
    templates: collection({
      label: 'Templates',
      path: 'content/templates/*',
      slugField: 'name',
      format: { data: 'json' },
      columns: ['sub', 'order'],
      entryLayout: 'form',
      schema: {
        name: fields.slug({
          name: { label: 'Name', validation: { isRequired: true } },
          slug: { label: 'URL slug', description: 'The page address: /templates/<slug>. Lowercase, use - instead of spaces.' },
        }),
        order: fields.integer({
          label: 'Order',
          description: 'Position in the catalog and the name strip. Smaller numbers come first.',
          defaultValue: 100,
          validation: { isRequired: true },
        }),
        sub: text('Subtitle', { description: 'Short description under the name, e.g. "Interior Design Studio Template".' }),
        group: fields.select({ label: 'Filter category', options: [...TEMPLATE_GROUPS], defaultValue: 'agency' }),
        cat: text('Badge', { description: 'Category badge on the card, e.g. "Architecture".' }),
        agent: fields.checkbox({ label: 'Framer Agent template', defaultValue: false }),
        url: fields.url({ label: 'Framer Marketplace link', validation: { isRequired: true } }),
        live: fields.url({ label: 'Live preview link', description: 'Optional. Shows a "Live preview" button.' }),
        images: fields.array(
          image('Image', 'templates', 'WebP, about 1600 px wide. Gallery shows 16:9, cards 5:4, so keep the subject in the centre.'),
          {
            label: 'Images',
            description: 'The first image is the cover used on cards and at the start of the gallery.',
            itemLabel: (p) => (p.value ? p.value.filename : 'Image'),
            validation: { length: { min: 1 } },
          },
        ),
        best: text('Best for', { multiline: true, description: 'One sentence about who the template is for. Also used as the SEO description.' }),
        description: fields.array(fields.text({ label: 'Paragraph', multiline: true, validation: { isRequired: true } }), {
          label: 'Description',
          description: 'One item per paragraph.',
          itemLabel: (p) => (p.value ? p.value.slice(0, 60) : 'Paragraph'),
        }),
        pages: list('Pages', 'Page name', { description: 'Page names shown as tags, e.g. Home, About, Contact.' }),
        pageCount: fields.integer({
          label: 'Page count',
          description: 'Optional. Use it when you only know how many pages there are (leave Pages empty).',
        }),
        unit: fields.select({
          label: 'Count as',
          options: [
            { label: 'Pages', value: 'pages' },
            { label: 'Sections (one-page templates)', value: 'sections' },
          ],
          defaultValue: 'pages',
        }),
        videos: fields.array(
          fields.object({
            title: text('Caption'),
            src: fields.file({
              label: 'Video file',
              description: 'MP4 (H.264), short and compressed.',
              directory: 'public/video/templates',
              publicPath: '/video/templates/',
              validation: { isRequired: true },
            }),
            poster: image('Poster image', 'templates', 'Shown before the video starts.'),
          }),
          { label: 'Videos', itemLabel: (p) => p.fields.title.value || 'Video' },
        ),
      },
    }),

    articles: collection({
      label: 'Articles',
      path: 'content/articles/*',
      slugField: 'title',
      format: { contentField: 'content' },
      columns: ['category', 'date'],
      entryLayout: 'content',
      schema: {
        title: fields.slug({
          name: { label: 'Title', validation: { isRequired: true } },
          slug: { label: 'URL slug', description: 'The page address: /articles/<slug>.' },
        }),
        excerpt: text('Excerpt', { multiline: true, description: 'One or two sentences for cards and search results.' }),
        category: fields.select({
          label: 'Category',
          options: ARTICLE_CATEGORIES.map((c) => ({ label: c, value: c })),
          defaultValue: 'Guides',
        }),
        date: fields.date({ label: 'Date', defaultValue: { kind: 'today' }, validation: { isRequired: true } }),
        cover: image('Cover image', 'articles', 'A photo that matches the topic. WebP, about 1600 px wide.'),
        content: fields.markdoc({
          label: 'Text',
          extension: 'md',
          options: {
            image: { directory: 'public/img/articles', publicPath: '/img/articles/' },
          },
        }),
      },
    }),
  },

  singletons: {
    settings: singleton({
      label: 'Site settings',
      path: 'content/settings',
      format: { data: 'json' },
      schema: {
        description: text('Site description', { multiline: true, description: 'Default SEO and sharing description.' }),
        email: fields.text({ label: 'Contact email', validation: { isRequired: true, length: { min: 3 } } }),
        framerProfile: fields.url({ label: 'Framer profile link', validation: { isRequired: true } }),
        social: fields.array(
          fields.object({
            label: text('Name'),
            href: fields.url({ label: 'Link', validation: { isRequired: true } }),
          }),
          { label: 'Social links', description: 'Shown in the footer.', itemLabel: (p) => p.fields.label.value || 'Link' },
        ),
        contactLead: text('Contact page intro', { multiline: true }),
        contactTopics: list('Contact form topics', 'Topic'),
        contactSteps: list('Contact page: what happens next', 'Step'),
      },
    }),

    home: singleton({
      label: 'Home page',
      path: 'content/home',
      format: { data: 'json' },
      schema: {
        hero: fields.object(
          {
            line1: text('Title line 1'),
            line2: text('Title line 2'),
            sup: text('Small text after the title', { required: false }),
            lead: text('Intro', { multiline: true }),
            note: text('Side note', { multiline: true, required: false }),
            image: image('Hero image', 'home'),
            featured: fields.relationship({ label: '"Featured template" button', collection: 'templates', validation: { isRequired: true } }),
            justReleased: fields.relationship({ label: '"Just released" card', collection: 'templates', validation: { isRequired: true } }),
            thumbs: fields.array(image('Thumbnail', 'home'), { label: 'Small thumbnails on the stats card', itemLabel: () => 'Thumbnail' }),
            launchImage: image('Launch card image', 'home'),
            launchValue: text('Launch card value'),
            launchLabel: text('Launch card label'),
          },
          { label: 'Hero' },
        ),
        manifesto: fields.object(
          {
            text: text('Statement', { multiline: true, description: 'Words light up one by one while scrolling.' }),
            sub: text('Line under it', { required: false }),
            subMuted: text('Muted ending of that line', { required: false }),
          },
          { label: 'Manifesto' },
        ),
        bento: fields.object(
          {
            title: text('Title'),
            text: text('Text', { multiline: true }),
            avatars: fields.array(image('Image', 'home'), { label: 'Small round images', itemLabel: () => 'Image' }),
            image: image('Large image', 'home'),
            highlightLabel: text('Highlight card label'),
            highlightValue: text('Highlight card value'),
            highlightText: text('Highlight card text', { multiline: true, description: 'Only real facts, please.' }),
            launchValue: text('Launch card value'),
            launchText: text('Launch card text', { multiline: true }),
            featuresTitle: text('Features title'),
            features: fields.array(
              fields.object({
                icon: fields.select({
                  label: 'Icon',
                  options: [...FEATURE_ICONS],
                  defaultValue: 'sparkles',
                }),
                title: text('Title'),
                text: text('Text', { multiline: true }),
              }),
              { label: 'Features', itemLabel: (p) => p.fields.title.value || 'Feature' },
            ),
          },
          { label: 'Bento' },
        ),
        services: fields.object(
          {
            title: text('Title', { multiline: true, description: 'Each line break becomes a new line.' }),
            text: text('Text', { multiline: true }),
            categories: list('Category links', 'Category'),
            items: fields.array(
              fields.object({
                title: text('Title'),
                short: text('Short text'),
                text: text('Full text', { multiline: true }),
                pics: fields.array(image('Image', 'home'), { label: 'Images', itemLabel: () => 'Image' }),
                href: text('Link address', { description: 'e.g. /templates' }),
                link: text('Link text'),
              }),
              { label: 'Services', itemLabel: (p) => p.fields.title.value || 'Service' },
            ),
          },
          { label: 'Services' },
        ),
        featured: fields.array(fields.relationship({ label: 'Template', collection: 'templates', validation: { isRequired: true } }), {
          label: '"Latest templates" grid',
          description: 'Templates shown on the home page, in this order.',
          itemLabel: (p) => p.value || 'Template',
        }),
      },
    }),

    launch: singleton({
      label: 'Launch page',
      path: 'content/launch',
      format: { data: 'json' },
      schema: {
        lead: text('Intro', { multiline: true }),
        stepsTitle: text('Steps title'),
        stepsText: text('Steps intro', { multiline: true }),
        steps: fields.array(
          fields.object({
            icon: fields.select({ label: 'Icon', options: [...STEP_ICONS], defaultValue: 'check' }),
            title: text('Title'),
            text: text('Text', { multiline: true }),
            chips: list('Tags', 'Tag'),
            linkHref: text('Link address', { required: false }),
            linkLabel: text('Link text', { required: false }),
          }),
          { label: 'Steps', itemLabel: (p) => p.fields.title.value || 'Step' },
        ),
        faqTitle: text('FAQ title'),
        faqIntro: text('FAQ intro'),
        faq: fields.array(
          fields.object({ q: text('Question'), a: text('Answer', { multiline: true }) }),
          { label: 'Questions', itemLabel: (p) => p.fields.q.value || 'Question' },
        ),
        ctaTitle: text('Bottom band title'),
        ctaText: text('Bottom band text', { multiline: true }),
      },
    }),
  },
})
