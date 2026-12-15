import { useEffect, useMemo, useRef, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { isAxiosError } from 'axios'
import { mdInlineRenderer } from '@/kernel/helpers/md/index.js'
import { getProduct, toggleProductBookmark, type Product } from './productsApi'
import { MarketHeading, MarketIcon, MarketImage, MarketLink, MarketState, Price, sellerTarget, type MarketplaceUi } from './MarketplaceContentUi'

export type LightboxAlbum = { albumName: string; images: string[]; date?: string }
export type ProductDetailPageProps = MarketplaceUi & {
  productId: string
  askSeller: (userId: number | string, productId: number | string) => void
  openLightbox: (album: LightboxAlbum) => void
  notFound: (productId: string) => void
  notify: (kind: 'error' | 'success', message: string) => void
}

function ProductGallery({ product, ui, open }: { product: Product; ui: MarketplaceUi; open: ProductDetailPageProps['openLightbox'] }) {
  const [selected, setSelected] = useState(0)
  const images = (product.relations?.media || []).flatMap(media => {
    const source = media.source_url || media.thumbnail_url
    return source ? [{ id: media.id, source, preview: media.thumbnail_url || source }] : []
  })
  if (!images.length && product.preview_image_url) images.push({ id: 0, source: product.preview_image_url, preview: product.preview_image_url })
  const current = images[selected]

  function view() {
    const seller = product.relations?.merchant
    open({
      albumName: [seller?.name, seller?.caption].filter(Boolean).join(' ') || product.title,
      date: product.date?.iso,
      images: [...images.slice(selected), ...images.slice(0, selected)].map(image => image.source),
    })
  }

  return <div className="rmc-gallery">
    <div className="rmc-gallery-main">
      <MarketImage src={current?.source} className="rmc-main-image" eager />
      {current && <GlassButton size="lg" material="tinted" className="rmc-gallery-open" aria-label={ui.labels.openPhotos}
        icon={<MarketIcon name="expand" />} onClick={view} />}
    </div>
    {images.length > 1 && <div className="rmc-thumbnails">
      {images.map((image, index) => <GlassButton key={image.id} size="md" material="tinted" className="rmc-thumbnail"
        aria-pressed={index === selected} aria-label={ui.labels.photo(index + 1)} onClick={() => setSelected(index)}>
        <MarketImage src={image.preview} className="rmc-thumb-image" />
      </GlassButton>)}
    </div>}
  </div>
}

function ProductDescription({ product, ui }: { product: Product; ui: MarketplaceUi }) {
  const [expanded, setExpanded] = useState(false)
  const [overflowing, setOverflowing] = useState(false)
  const body = useRef<HTMLDivElement>(null)
  const { t } = ui
  const html = useMemo(() => mdInlineRenderer(product.description || ''), [product.description])
  const facts = [
    { label: t('labels.condition'), value: product.condition },
    { label: t('labels.published_at'), value: product.date?.iso },
    { label: t('labels.address'), value: product.address },
  ].filter(fact => Boolean(fact.value))

  useEffect(() => {
    if (!body.current || expanded) return
    const node = body.current
    const measure = () => setOverflowing(node.scrollHeight > node.clientHeight + 1)
    measure()
    const observer = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(measure) : null
    observer?.observe(node)
    return () => observer?.disconnect()
  }, [html, expanded])

  return <section className="rmc-description" aria-labelledby="rmc-description-title">
    <h2 id="rmc-description-title">{t('labels.description')}</h2>
    {facts.length > 0 && <dl>{facts.map(({ label, value }) => <div key={label}><dt>{label}</dt><dd>{value}</dd></div>)}</dl>}
    {html && <div id="rmc-description-body" ref={body} className={`rmc-description-body${expanded ? '' : ' is-collapsed'}`}
      dangerouslySetInnerHTML={{ __html: html }} />}
    {(overflowing || expanded) && <GlassButton size="md" material="tinted" className="rmc-description-toggle"
      aria-expanded={expanded} aria-controls="rmc-description-body" onClick={() => setExpanded(value => !value)}>
      {t(expanded ? 'labels.see_less_description' : 'labels.see_full_description')}
    </GlassButton>}
  </section>
}

export default function ProductDetailPage({ productId, askSeller, openLightbox, notFound, notify, ...ui }: ProductDetailPageProps) {
  const [product, setProduct] = useState<Product | null>(null)
  const [status, setStatus] = useState<'loading' | 'error' | 'guest' | 'ready'>('loading')
  const [retry, setRetry] = useState(0)
  const [bookmarked, setBookmarked] = useState(false)
  const [updating, setUpdating] = useState(false)
  const request = useRef<AbortController | null>(null)
  const notFoundHandler = useRef(notFound)
  const { authenticated, t } = ui

  useEffect(() => {
    notFoundHandler.current = notFound
  }, [notFound])

  useEffect(() => {
    if (!authenticated) return
    const controller = new AbortController()
    request.current = controller
    setStatus('loading')
    void getProduct(productId, controller.signal).then(result => {
      if (controller.signal.aborted) return
      if (!result) {
        notFoundHandler.current(productId)
        return
      }
      setProduct(result)
      setBookmarked(Boolean(result.meta?.activity?.bookmarked))
      setStatus('ready')
    }).catch(error => {
      if (controller.signal.aborted) return
      const code = isAxiosError(error) ? error.response?.status : undefined
      if (code === 404) notFoundHandler.current(productId)
      else setStatus(code === 401 ? 'guest' : 'error')
    })
    return () => controller.abort()
  }, [productId, authenticated, retry])

  async function bookmark() {
    const signal = request.current?.signal
    if (!product || !signal || signal.aborted || updating) return
    setUpdating(true)
    try {
      const value = await toggleProductBookmark(product.id, signal)
      if (signal.aborted) return
      setBookmarked(value)
      notify('success', t(value ? 'toast.product.product_bookmarked' : 'toast.product.product_unbookmarked'))
    } catch (error) {
      if (signal.aborted) return
      if (isAxiosError(error) && error.response?.status === 401) ui.requestAuth()
      else notify('error', (isAxiosError<{ message?: string }>(error) && error.response?.data?.message) || t('pages.error'))
    } finally {
      if (!signal.aborted) setUpdating(false)
    }
  }

  const seller = product?.relations?.merchant
  const stock = Number(product?.stock_quantity ?? 1)
  const canAsk = seller?.id != null && !product?.meta?.is_owner
  const sellerLink = seller?.username ? sellerTarget(seller, ui) : undefined
  const ready = authenticated && status === 'ready' && product
  const bookmarkLabel = bookmarked ? ui.labels.unsave : ui.labels.save

  return <section className="react-market-content">
    <MarketHeading ui={ui} title={t('market.product_title')} detail={Boolean(ready)}
      action={<GlassButton asChild size="lg" material="tinted" className="rmc-icon" aria-label={t('market.bookmarks_title')}>
        <MarketLink ui={ui} to={{ name: 'saved_products' }}><MarketIcon name="bookmark" /></MarketLink>
      </GlassButton>} />
    {!authenticated || status === 'guest' ? <MarketState ui={ui} kind="guest" />
      : status === 'error' ? <MarketState ui={ui} kind="error" retry={() => setRetry(value => value + 1)} />
        : !ready ? <MarketState ui={ui} kind="loading" /> : <>
          <article className="rmc-product">
            <ProductGallery product={product} ui={ui} open={openLightbox} />
            <div className="rmc-product-copy">
              <p className="rmc-eyebrow">{[product.category_name, product.date?.time_ago].filter(Boolean).join(' · ')}</p>
              <h1>{product.title}</h1>
              <div className="rmc-summary">
                <Price product={product} />
                <span className="rmc-stock" data-unavailable={stock <= 0 || undefined}>{t(stock <= 0 ? 'market.out_of_stock' : 'market.in_stock')}</span>
              </div>
              {seller && <div className="rmc-seller">
                {seller.avatar_url && <img src={seller.avatar_url} alt="" loading="lazy" />}
                <div>
                  {sellerLink ? <MarketLink ui={ui} to={sellerLink} className="rmc-seller-name">{seller.name}</MarketLink> : <strong>{seller.name}</strong>}
                  {seller.verified && <span className="rmc-verified" role="img" aria-label={ui.labels.verified} title={ui.labels.verified}>✓</span>}
                  {seller.caption && <small>{seller.caption}</small>}
                </div>
              </div>}
              <div className="rmc-actions">
                {canAsk && seller && <GlassButton size="lg" material="tinted" className="rmc-button rmc-button--primary"
                  onClick={() => askSeller(seller.id, product.id)}>{t('market.ask_seller')}</GlassButton>}
                {sellerLink && <GlassButton asChild size="lg" material="tinted" className="rmc-profile">
                  <MarketLink ui={ui} to={sellerLink}>{t(seller?.is_store && ui.hasStoreRoute ? 'market.view_store' : 'labels.view_profile')}</MarketLink>
                </GlassButton>}
                <GlassButton size="lg" material="tinted" className={`rmc-icon rmc-favorite${bookmarked ? ' is-active' : ''}`}
                  aria-label={bookmarkLabel} title={bookmarkLabel} aria-pressed={bookmarked} disabled={updating}
                  icon={<MarketIcon name="bookmark" filled={bookmarked} />} onClick={bookmark} />
              </div>
              {product.views_count?.formatted != null && <span className="rmc-views"><MarketIcon name="views" /> {product.views_count.formatted} {ui.labels.views}</span>}
            </div>
          </article>
          <ProductDescription product={product} ui={ui} />
        </>}
  </section>
}
