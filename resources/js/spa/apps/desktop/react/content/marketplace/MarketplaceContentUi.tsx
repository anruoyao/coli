import type { AnchorHTMLAttributes, MouseEvent, ReactNode } from 'react'
import { GlassButton } from '@glass/glass-button'
import type { Product, Seller } from './productsApi'

export type MarketplaceTarget =
  | { name: 'marketplace_index' | 'saved_products' }
  | { name: 'marketplace_show'; params: { product_id: string } }
  | { name: 'profile_index' | 'market_store_page'; params: { id: string } }

export type MarketplaceUi = {
  t: (key: string, params?: Record<string, string | number>) => string
  back: () => void
  href: (target: MarketplaceTarget) => string
  navigate: (target: MarketplaceTarget) => void
  authenticated: boolean
  requestAuth: () => void
  hasStoreRoute: boolean
  labels: { save: string; unsave: string; views: string; openPhotos: string; photo: (number: number) => string; verified: string }
}

type Icon = 'back' | 'bookmark' | 'photo' | 'expand' | 'views' | 'box'

const paths: Record<Icon, string> = {
  back: 'M19 12H5m7 7-7-7 7-7',
  bookmark: 'M6 4h12v16l-6-4-6 4z',
  photo: 'M4 5h16v14H4zM4 16l5-5 4 4 2-2 5 5M15 9h.01',
  expand: 'M8 4H4v4m12-4h4v4M4 16v4h4m12-4v4h-4',
  views: 'M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
  box: 'M4 7.5 12 4l8 3.5v9L12 20l-8-3.5zM4 7.5l8 3.5 8-3.5M12 11v9',
}

export function MarketIcon({ name, filled = false }: { name: Icon; filled?: boolean }) {
  return <svg viewBox="0 0 24 24" fill={filled ? 'currentColor' : 'none'} stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d={paths[name]} /></svg>
}

export function MarketLink({ ui, to, ...props }: AnchorHTMLAttributes<HTMLAnchorElement> & { ui: MarketplaceUi; to: MarketplaceTarget }) {
  function open(event: MouseEvent<HTMLAnchorElement>) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return
    event.preventDefault()
    ui.navigate(to)
  }
  return <a {...props} href={ui.href(to)} onClick={open} />
}

export function sellerTarget(seller: Seller, ui: MarketplaceUi): MarketplaceTarget {
  return { name: seller.is_store && ui.hasStoreRoute ? 'market_store_page' : 'profile_index', params: { id: seller.username } }
}

export function MarketHeading({ ui, title, description, detail = false, action }: {
  ui: MarketplaceUi; title: string; description?: string; detail?: boolean; action?: ReactNode
}) {
  return <header className="rmc-heading">
    <GlassButton asChild size="lg" material="tinted" className="rmc-icon" aria-label={ui.t('pages.back')} onClick={ui.back}>
      <button type="button"><MarketIcon name="back" /></button>
    </GlassButton>
    <div>
      {detail ? <p className="rmc-eyebrow">{title}</p> : <h1>{title}</h1>}
      {description && <p className="rmc-subtitle">{description}</p>}
    </div>
    {action}
  </header>
}

export function MarketState({ ui, kind, retry }: { ui: MarketplaceUi; kind: 'loading' | 'error' | 'empty' | 'guest'; retry?: () => void }) {
  const { t } = ui
  if (kind === 'loading') return <div className="rmc-skeleton" role="status"><span className="rmc-sr">{t('labels.loading')}</span></div>
  return <section className="rmc-state" role={kind === 'error' ? 'alert' : undefined}>
    <span className="rmc-state-icon"><MarketIcon name={kind === 'empty' || kind === 'guest' ? 'bookmark' : 'box'} /></span>
    <h2>{t(kind === 'empty' ? 'empty_state.market.bookmarks' : kind === 'guest' ? 'buttons.login' : 'pages.error')}</h2>
    {kind === 'guest' && <GlassButton size="lg" material="tinted" className="rmc-button rmc-button--primary" onClick={ui.requestAuth}>{t('buttons.login')}</GlassButton>}
    {kind === 'error' && retry && <GlassButton size="lg" material="tinted" className="rmc-button" onClick={retry}>{t('pages.retry')}</GlassButton>}
  </section>
}

export function MarketImage({ src, className, eager = false }: { src?: string | null; className: string; eager?: boolean }) {
  return <span className={className} aria-hidden="true">
    <span className="rmc-image-fallback"><MarketIcon name="photo" /></span>
    {src && <img key={src} src={src} alt="" decoding="async" loading={eager ? 'eager' : 'lazy'} onError={event => { event.currentTarget.hidden = true }} />}
  </span>
}

export function Price({ product }: { product: Product }) {
  return <div className="rmc-price">
    <strong>{product.sale_price?.formatted || product.price?.formatted || ''}</strong>
    {product.sale_price?.formatted && product.price?.formatted && <del>{product.price.formatted}</del>}
  </div>
}
