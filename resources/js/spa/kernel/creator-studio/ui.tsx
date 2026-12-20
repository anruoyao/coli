import type { MouseEvent, ReactNode } from 'react'
import type { StudioText } from './copy'
import type { Item, PageMeta, Resource } from './model'
import { Icon, type Glyph } from './icons'

export { Icon }
export type { Glyph }
export type Navigate = (href: string) => void

export function spaLink(event: MouseEvent<HTMLAnchorElement>, navigate: Navigate, href: string) {
  if (event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.defaultPrevented) return
  event.preventDefault()
  navigate(href)
}

export function Action({ children, icon, onClick, className = '', disabled = false }: { children: ReactNode; icon?: Glyph; onClick: () => void; className?: string; disabled?: boolean }) {
  return <button type="button" className={`cs-button cs-primary ${className}`} onClick={onClick} disabled={disabled}>{icon && <Icon name={icon} />}{children}</button>
}

export function Link({ href, navigate, children, className = '', icon, current }: { href: string; navigate?: Navigate; children: ReactNode; className?: string; icon?: Glyph; current?: boolean }) {
  return <a href={href} className={className} onClick={navigate ? event => spaLink(event, navigate, href) : undefined} aria-current={current ? 'page' : undefined}>
    {icon && <Icon name={icon} />}{children}
  </a>
}

export function Status({ pending, error, retry, t }: { pending: boolean; error: string; retry: () => void; t: StudioText }) {
  if (error) return <div className="cs-message cs-message--error" role="alert"><Icon name="info" /><p>{error === 'unavailable' ? t('failed') : error}</p><button type="button" className="cs-button cs-button--subtle" onClick={retry}>{t('tryAgain')}</button></div>
  if (pending) return <div className="cs-message" role="status"><span className="cs-spinner" aria-hidden="true" />{t('loading')}</div>
  return null
}

export function State<T>({ resource, retry, t, children }: { resource: Resource<T>; t: StudioText; retry: () => void; children: (result: T) => ReactNode }) {
  return <>
    {resource.result && <div aria-busy={resource.pending || undefined}>{children(resource.result)}</div>}
    <Status pending={resource.pending && !resource.result} error={resource.error} retry={retry} t={t} />
  </>
}

export function Empty({ icon, title, detail, children }: { icon: Glyph; title: string; detail?: string; children?: ReactNode }) {
  return <div className="cs-empty"><span className="cs-empty-icon"><Icon name={icon} size={23} /></span><strong>{title}</strong>{detail && <p>{detail}</p>}{children}</div>
}

export function SectionTitle({ title, detail, children }: { title: string; detail?: string; children?: ReactNode }) {
  return <div className="cs-section-heading"><div><h2>{title}</h2>{detail && <p>{detail}</p>}</div>{children}</div>
}

export function Badge({ item, t }: { item: Item; t: StudioText }) {
  return <span className={`cs-status cs-status--${item.kind}${item.due ? ' is-due' : ''}`}><span aria-hidden="true" />{t(item.kind === 'draft' ? 'draftLabel' : item.kind === 'scheduled' && item.due ? 'due' : item.kind)}</span>
}

export function postIcon(item: Item): Glyph {
  const type = item.type?.toLowerCase()
  if (type === 'image' || type === 'gif' || type === 'photo') return 'image'
  if (type === 'video' || type === 'audio' || type === 'poll') return type
  if (type === 'document' || type === 'file') return 'document'
  return 'text'
}

export function Pager({ meta, page, setPage, t, pending = false }: { meta: PageMeta; page: number; setPage: (page: number) => void; t: StudioText; pending?: boolean }) {
  if (meta.last_page <= 1) return null
  return <div className="cs-pagination">
    <small>{page.toLocaleString()} / {meta.last_page.toLocaleString()}</small>
    <div>
      <button className="cs-button cs-button--icon" type="button" aria-label={t('previousPage')} title={t('previousPage')} disabled={pending || page <= 1} onClick={() => setPage(page - 1)}><Icon name="previous" /></button>
      <button className="cs-button cs-button--icon" type="button" aria-label={t('nextPage')} title={t('nextPage')} disabled={pending || page >= meta.last_page} onClick={() => setPage(page + 1)}><Icon name="chevron" /></button>
    </div>
  </div>
}
