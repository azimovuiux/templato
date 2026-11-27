'use client'
import { useMemo, useState } from 'react'
import { Search } from 'lucide-react'
import { TEMPLATE_GROUPS } from '@/lib/site'
import type { Template } from '@/lib/content'
import { TemplateCard } from '../Cards'

/** Filter chips, search and the two-column template grid */
export function Catalog({ templates: TEMPLATES }: { templates: Template[] }) {
  const [group, setGroup] = useState<string>('all')
  const [q, setQ] = useState('')
  const list = useMemo(() => {
    const s = q.trim().toLowerCase()
    return TEMPLATES.filter((t) => (group === 'all' || t.group === group) && (!s || `${t.name} ${t.sub} ${t.cat}`.toLowerCase().includes(s)))
  }, [TEMPLATES, group, q])
  const reset = () => { setGroup('all'); setQ('') }

  return (
    <>
      <div className="toolbar rv">
        <div className="chips" role="group" aria-label="Filter by category">
          {TEMPLATE_GROUPS.map(([k, label]) => {
            const count = k === 'all' ? TEMPLATES.length : TEMPLATES.filter((t) => t.group === k).length
            return (
              <button key={k} className={`chip ${group === k ? 'on' : ''}`} aria-pressed={group === k} onClick={() => setGroup(k)}>
                {label}<b>{count}</b>
              </button>
            )
          })}
        </div>
        <div className="tools-r">
          <label className="search">
            <Search strokeWidth={1.75} />
            <input type="search" placeholder="Search templates" aria-label="Search templates" value={q} onChange={(e) => setQ(e.target.value)} />
          </label>
          <span className="count" aria-live="polite">{list.length} template{list.length === 1 ? '' : 's'}</span>
        </div>
      </div>
      <div className="tgrid">{list.map((t) => <TemplateCard key={t.slug} t={t} />)}</div>
      {!list.length && (
        <div className="empty">No template matches that search. <button className="chip" style={{ marginLeft: 8 }} onClick={reset}>Show all</button></div>
      )}
    </>
  )
}
