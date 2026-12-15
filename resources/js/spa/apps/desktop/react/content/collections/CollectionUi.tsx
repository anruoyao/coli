import type { AnchorHTMLAttributes, MouseEvent, ReactNode } from 'react'
import { GlassButton } from '@glass/glass-button'
import type { Collection, CollectionMedia } from './collectionsApi'

type RouteTarget =
  | { name: 'collection_show'; params: { slug: string } }
  | { name: 'publication_index'; params: { hash_id: string } }
  | { name: 'profile_index'; params: { id: string } }

export type CollectionUiProps = {
  t: (key: string, params?: Record<string, string | number>) => string
  locale: string
  back: () => void
  href: (target: RouteTarget) => string
  navigate: (target: RouteTarget) => void
  requestAuth: () => void
}

type IconName = 'back' | 'collection' | 'lock' | 'post' | 'share' | 'close'

const paths: Record<IconName, string> = {
  back: 'M19 12H5m7 7-7-7 7-7',
  collection: 'M3 7.5a2 2 0 0 1 2-2h4.4l2 2H19a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM8 12h8m-8 4h5',
  lock: 'M8 10V7a4 4 0 0 1 8 0v3m-9 0h10a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-6a2 2 0 0 1 2-2Zm5 4v2',
  post: 'M6 3h8l4 4v14H6zM14 3v5h4M9 12h6m-6 4h6',
  share: 'M12 15V3m-4 4 4-4 4 4M6 11H4v9h16v-9h-2',
  close: 'm6 6 12 12M18 6 6 18',
}

export function CollectionIcon({ name }: { name: IconName }) {
  return <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d={paths[name]} /></svg>
}

export function CollectionLink({ ui, to, ...props }: AnchorHTMLAttributes<HTMLAnchorElement> & {
  ui: CollectionUiProps; to: RouteTarget
}) {
  function open(event: MouseEvent<HTMLAnchorElement>) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return
    event.preventDefault()
    ui.navigate(to)
  }
  return <a {...props} href={ui.href(to)} onClick={open} />
}

export function CollectionHeading({ ui, title, description, detail = false }: {
  ui: CollectionUiProps; title: string; description?: string; detail?: boolean
}) {
  return <header className="rc-heading">
    <button type="button" className="rc-icon-button" onClick={ui.back} aria-label={ui.t('pages.back')}>
      <CollectionIcon name="back" />
    </button>
    <div>
      {detail ? <p className="rc-section-label">{title}</p> : <h1>{title}</h1>}
      {description && <p>{description}</p>}
    </div>
  </header>
}

export function CollectionState({ ui, message, detail, action, actionLabel, icon }: {
  ui: CollectionUiProps; message: string; detail?: string; action?: () => void; actionLabel?: string; icon?: IconName
}) {
  return <section className="rc-state">
    {icon && <span className="rc-state-icon"><CollectionIcon name={icon} /></span>}
    <h2>{message}</h2>
    {detail && <p>{detail}</p>}
    {action && <GlassButton material="tinted" size="lg" className="rc-button" onClick={action}>{actionLabel || ui.t('collection.retry')}</GlassButton>}
  </section>
}

export function CollectionSkeleton({ label, detail = false }: { label: string; detail?: boolean }) {
  return <div className={detail ? 'rc-skeleton rc-skeleton--detail' : 'rc-cards rc-skeleton'} role="status">
    <span className="rc-sr">{label}</span>
    {Array.from({ length: detail ? 1 : 4 }, (_, index) => <span key={index} className="rc-skeleton-card" aria-hidden="true" />)}
  </div>
}

export function CollectionImage({ media, className, fallback, eager = false }: {
  media?: CollectionMedia | null; className: string; fallback?: ReactNode; eager?: boolean
}) {
  const src = eager ? media?.source_url || media?.thumbnail_url : media?.thumbnail_url || media?.source_url
  return <div className={className}>
    <div className="rc-image-fallback">{fallback || <CollectionIcon name="collection" />}</div>
    {src && <img key={src} alt="" src={src} loading={eager ? 'eager' : 'lazy'} decoding="async" onError={event => { event.currentTarget.hidden = true }} />}
  </div>
}

export function CollectionOwner({ owner, ui, full = false }: { owner: Collection['owner']; ui: CollectionUiProps; full?: boolean }) {
  if (!owner?.username) return null
  return <CollectionLink ui={ui} to={{ name: 'profile_index', params: { id: owner.username } }} className="rc-owner">
    {owner.avatar_url && <img src={owner.avatar_url} alt="" loading="lazy" />}
    <span>{owner.name}{full && ` · @${owner.username}`}</span>
  </CollectionLink>
}
