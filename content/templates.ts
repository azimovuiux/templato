/**
 * Templato templates.
 *
 * How to edit a template (CONTENT.md has the full guide):
 * - images:      file names in /public/img without .webp. The first one is the cover. Add as many as you like.
 * - description: one string per paragraph.
 * - videos:      { src: '/video/name.mp4', poster: 'image-name', title: 'Short caption' }. Leave [] for none.
 * - pages:       page names shown as tags. Use pageCount when you only know the number.
 * - url:         the Framer Marketplace listing. live: an optional live preview.
 */
export type TemplateGroup = 'agency' | 'ai' | 'shop' | 'space' | 'portfolio' | 'launch'

export type TemplateVideo = { src: string; poster: string; title: string }

export type Template = {
  slug: string
  name: string
  sub: string
  group: TemplateGroup
  cat: string
  agent?: boolean
  url: string
  live?: string
  images: string[]
  best: string
  description: string[]
  videos: TemplateVideo[]
  pages: string[]
  pageCount?: number
  unit?: 'pages' | 'sections'
}

export const TEMPLATE_GROUPS: [TemplateGroup | 'all', string][] = [["all","All"],["agency","Agency & Services"],["ai","AI & SaaS"],["shop","E‑commerce"],["space","Architecture & Real estate"],["portfolio","Portfolio"],["launch","Coming soon"]]

export const TEMPLATES: Template[] = [
  {
    slug: "alyssa",
    name: "Alyssa",
    sub: "Calm, minimal business template",
    group: "agency",
    cat: "Business",
    agent: true,
    url: "https://www.framer.com/@mirjalol-tilavoff/",
    live: "https://alyssapro.framer.website/",
    images: [
      "hero",
      "g-port1",
      "g-desk",
      "g-system"
    ],
    best: "Teams that want a calm, centred site with plenty of space, where the message reads clearly and nothing competes for attention.",
    description: [
      "Alyssa is our calm, minimal business template. Generous spacing, a centred layout and quiet motion keep the focus on what you say.",
      "It is available as a Framer Agent template, so you can set it up and change it by talking to the Framer agent."
    ],
    videos: [],
    pages: []
  },
  {
    slug: "maverini",
    name: "Maverini",
    sub: "Interior Design Studio Template",
    group: "space",
    cat: "Architecture",
    agent: true,
    url: "https://www.framer.com/marketplace/templates/maverini/",
    images: [
      "maverini",
      "columns",
      "g-arch",
      "stairs"
    ],
    best: "Interior architects and design studios that want a calm, animated website to show their projects.",
    description: [
      "Maverini is a ten-page template for interior architects and design studios. Calm layouts and slow, smooth animation let the project photography lead.",
      "Projects, the gallery and the journal each have their own pages, so the site can grow with the studio. It is also ready as a Framer Agent template."
    ],
    videos: [
      {
        src: "/video/maverini-tour.mp4",
        poster: "maverini",
        title: "Home page"
      },
      {
        src: "/video/maverini-details.mp4",
        poster: "columns",
        title: "Project details"
      }
    ],
    pages: [
      "Home",
      "About",
      "Services",
      "Work",
      "Project",
      "Gallery",
      "Journal",
      "Article",
      "Contact",
      "404"
    ]
  },
  {
    slug: "sundra",
    name: "Sundra",
    sub: "Elegant Fashion Ecommerce Template",
    group: "shop",
    cat: "Fashion",
    url: "https://www.framer.com/marketplace/templates/sundra/",
    images: [
      "sundra",
      "g-port2",
      "g-port4",
      "g-port6"
    ],
    best: "Fashion and jewellery brands that want a polished store with a premium look, running on the Framer CMS or connected to Shopify.",
    description: [
      "Sundra is an elegant store template for fashion and jewellery brands. New arrivals, collections and lookbooks each have a page of their own.",
      "Run the catalogue on the Framer CMS, or connect it to Shopify when you are ready to sell at scale."
    ],
    videos: [
      {
        src: "/video/sundra-tour.mp4",
        poster: "sundra",
        title: "Home page"
      }
    ],
    pages: [
      "Home",
      "New Arrivals",
      "Products",
      "Collections",
      "Lookbooks",
      "Journal",
      "Contact",
      "Branches"
    ]
  },
  {
    slug: "ondine",
    name: "Ondine",
    sub: "A quiet world of modern cosmetics",
    group: "shop",
    cat: "Beauty",
    url: "https://www.framer.com/marketplace/templates/ondine/",
    images: [
      "ondine",
      "g-port3",
      "g-port7",
      "beads"
    ],
    best: "Modern skincare and beauty brands that want a calm, editorial online store.",
    description: [
      "Ondine is an editorial store template for modern skincare and beauty brands. It reads like a quiet magazine and sells like a shop.",
      "Ingredients, the founder story, reviews and boutiques all have dedicated pages, alongside the collection and product pages."
    ],
    videos: [],
    pages: [
      "Home",
      "Collection",
      "Product Detail",
      "Ingredients",
      "Founder",
      "Journal",
      "Article",
      "Reviews",
      "Boutiques",
      "Contact",
      "Privacy",
      "Terms",
      "404"
    ]
  },
  {
    slug: "operand",
    name: "Operand",
    sub: "AI Automation Agency Template",
    group: "ai",
    cat: "AI",
    url: "https://www.framer.com/marketplace/templates/operand/",
    images: [
      "operand",
      "g-shapes",
      "g-system",
      "g-top"
    ],
    best: "AI automation agencies that sell measurable outcomes and want a blueprint-style site with case studies, pricing and an ROI calculator.",
    description: [
      "Operand is a blueprint-style template for AI automation agencies that sell measurable results.",
      "Case studies and the journal run on the CMS, and the site includes pricing and an ROI calculator to help visitors see the value quickly."
    ],
    videos: [],
    pages: [
      "Home",
      "Services",
      "Work",
      "Case study",
      "Pricing",
      "About",
      "Contact",
      "Journal",
      "Journal post",
      "404"
    ]
  },
  {
    slug: "vigilai",
    name: "VigilAI",
    sub: "AI Automation Agency",
    group: "ai",
    cat: "AI",
    url: "https://www.framer.com/marketplace/templates/vigilai/",
    images: [
      "vigil",
      "g-night",
      "g-system",
      "curve"
    ],
    best: "AI automation agencies and ops studios that want a distinctive site instead of a generic SaaS look.",
    description: [
      "VigilAI is a twelve-page template for AI automation agencies and ops studios that want to stand apart from the usual SaaS look.",
      "It includes a mission-control style dashboard, a deployment timeline, a before and after comparison, case studies, an ROI calculator, pricing and an audit booking form."
    ],
    videos: [],
    pages: [],
    pageCount: 12
  },
  {
    slug: "caldren",
    name: "Caldren",
    sub: "Luxury Real Estate Company",
    group: "space",
    cat: "Real Estate",
    url: "https://www.framer.com/marketplace/templates/caldren/",
    images: [
      "caldren",
      "g-arch",
      "columns",
      "g-curve2"
    ],
    best: "Real estate agencies, developers and independent brokers who want a luxury property site with listings, filters and lead capture.",
    description: [
      "Caldren is a luxury real estate template for agencies, developers and independent brokers.",
      "Properties, developments and locations each have list and detail pages, with filters for listings and forms that capture leads."
    ],
    videos: [],
    pages: [
      "Home",
      "Properties",
      "Property Detail",
      "Developments",
      "Development Detail",
      "Locations",
      "Journal",
      "Journal Article",
      "About",
      "Contact",
      "404"
    ]
  },
  {
    slug: "tillmorn",
    name: "Tillmorn",
    sub: "AI SDR & Sales Agent Template",
    group: "ai",
    cat: "SaaS",
    url: "https://www.framer.com/marketplace/templates/tillmorn/",
    images: [
      "curve",
      "g-desk",
      "g-night",
      "g-top"
    ],
    best: "AI sales agent makers, AI SDR builders and B2B SaaS startups that want an animated, motion-rich marketing site.",
    description: [
      "Tillmorn is a bright, motion-rich template for AI sales agents and B2B SaaS startups.",
      "Its fourteen sections cover the full story, from how it works and integrations to an ROI view, pricing, FAQ and a waitlist for launch day."
    ],
    videos: [],
    pages: [
      "Hero",
      "How it works",
      "Overnight",
      "Features",
      "Compare",
      "Integrations",
      "ROI",
      "Proof",
      "Stories",
      "Pricing",
      "FAQ",
      "Waitlist",
      "CTA",
      "Footer"
    ],
    unit: "sections"
  },
  {
    slug: "ombrine",
    name: "Ombrine",
    sub: "Luxury fashion store",
    group: "shop",
    cat: "Fashion",
    agent: true,
    url: "https://www.framer.com/marketplace/templates/ombrine/",
    images: [
      "ombrine",
      "g-port2",
      "g-port5",
      "g-port4"
    ],
    best: "Luxury fashion labels that sell looks and single pieces through a Shopify store, with checkout handled by Shopify.",
    description: [
      "Ombrine is a luxury fashion store template. Shoppers browse complete looks or single pieces, and checkout is handled by Shopify.",
      "Twelve pages include the atelier story, store locations, a journal and a template guide. It is also ready as a Framer Agent template."
    ],
    videos: [],
    pages: [
      "Home",
      "Collection",
      "Product",
      "Looks",
      "Look Detail",
      "Atelier",
      "Journal",
      "Article",
      "Stores",
      "Legal",
      "404",
      "Template Guide"
    ]
  },
  {
    slug: "plumo-cosmetics",
    name: "Plumo Cosmetics",
    sub: "Skincare & Makeup Store Template",
    group: "shop",
    cat: "Beauty",
    url: "https://www.framer.com/marketplace/templates/plumo-cosmetics/",
    images: [
      "plumo",
      "g-port6",
      "g-port3",
      "beads"
    ],
    best: "Skincare, makeup, lip and cheek, body care and indie beauty brands that sell online.",
    description: [
      "Plumo Cosmetics is a store template for skincare, makeup and indie beauty brands.",
      "It has thirteen pages plus a bag drawer, a shade picker and a mobile menu, so shoppers can find the right product quickly."
    ],
    videos: [],
    pages: [],
    pageCount: 13
  },
  {
    slug: "lacquer",
    name: "Lacquer",
    sub: "Premium template for design teams",
    group: "agency",
    cat: "Agency",
    url: "https://www.framer.com/marketplace/templates/lacquer/",
    images: [
      "lacquer",
      "g-studio",
      "g-sketch",
      "g-system"
    ],
    best: "Design studios, branding and web agencies, freelancers and creative teams that want their best work up front.",
    description: [
      "Lacquer is a premium portfolio template for design studios, agencies and freelancers.",
      "Work, services and the studio each have their own pages, and there is even a page for selling your own templates or products."
    ],
    videos: [],
    pages: [
      "Home",
      "Work",
      "Work detail",
      "Templates",
      "Services",
      "Service detail",
      "Studio",
      "Contact",
      "404",
      "Loader"
    ]
  },
  {
    slug: "nootsius",
    name: "Nootsius",
    sub: "Studio Portfolio Template",
    group: "agency",
    cat: "Agency",
    url: "https://www.framer.com/marketplace/templates/nootsius/",
    images: [
      "stairs",
      "g-studio",
      "g-arch",
      "g-sketch"
    ],
    best: "Design studios, agencies and creative teams that want to show their work.",
    description: [
      "Nootsius is a twelve-page portfolio template for design studios, agencies and creative teams.",
      "It is built to put your projects first, with room to tell the story behind each one."
    ],
    videos: [],
    pages: [],
    pageCount: 12
  },
  {
    slug: "aleia",
    name: "Aleia",
    sub: "AI consulting & strategy template",
    group: "agency",
    cat: "Services",
    url: "https://www.framer.com/marketplace/templates/aleia/",
    images: [
      "aleia",
      "g-desk",
      "g-top",
      "g-system"
    ],
    best: "Consultancies and agencies offering AI, strategy, data, automation or B2B tech services.",
    description: [
      "Aleia is a template for consultancies that offer AI, strategy, data or automation services.",
      "Seven focused pages cover the essentials, including an insights section with article pages for sharing your thinking."
    ],
    videos: [],
    pages: [
      "Home",
      "About",
      "Services",
      "Insights",
      "Article",
      "Contact",
      "404"
    ]
  },
  {
    slug: "nexroom-3d",
    name: "Nexroom 3D",
    sub: "3D Room Portfolio Template",
    group: "portfolio",
    cat: "Portfolio",
    agent: true,
    url: "https://www.framer.com/marketplace/templates/nexroom-3d/",
    images: [
      "nexroom",
      "g-curve2",
      "g-arch",
      "g-shapes"
    ],
    best: "Designers, photographers and studios who want their portfolio to be remembered.",
    description: [
      "Nexroom 3D is a portfolio template built around a 3D room, for designers, photographers and studios.",
      "Nine pages include work, project, gallery and blog pages. It is also ready as a Framer Agent template."
    ],
    videos: [],
    pages: [
      "Home",
      "Work",
      "Project",
      "About",
      "Gallery",
      "Blog",
      "Post",
      "Contact",
      "404"
    ]
  },
  {
    slug: "glassypage",
    name: "GlassyPage",
    sub: "Liquid glass cursor coming soon",
    group: "launch",
    cat: "Coming soon",
    url: "https://www.framer.com/marketplace/templates/glassypage/",
    images: [
      "stone",
      "g-curve2",
      "g-shapes"
    ],
    best: "Teams announcing an upcoming launch or event who need one striking page before the full site.",
    description: [
      "GlassyPage is a one-page coming soon template with a liquid glass cursor effect.",
      "Use it to announce a launch or an event while the full site is still being built."
    ],
    videos: [],
    pages: [
      "Coming soon"
    ],
    pageCount: 1
  }
]

/** Home page "Latest templates" grid, in this order */
export const FEATURED = ['maverini', 'sundra', 'operand', 'caldren', 'ondine', 'vigilai']

/** The template linked from the home hero */
export const HERO_FEATURED = 'alyssa'

export const pageCount = (t: Template) => t.pageCount ?? t.pages.length
export const pagesLabel = (t: Template) => {
  const n = pageCount(t)
  if (!n) return ''
  return `${n} ${t.unit ?? (n === 1 ? 'page' : 'pages')}`
}
export const getTemplate = (slug: string) => TEMPLATES.find((t) => t.slug === slug)
