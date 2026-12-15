import { useEffect, useState } from 'react'
import { isAxiosError } from 'axios'
import { GlassButton } from '@glass/glass-button'
import { getSavedProducts, type Product } from './productsApi'
import { MarketHeading, MarketImage, MarketLink, MarketState, Price, sellerTarget, type MarketplaceUi } from './MarketplaceContentUi'

function SavedCard({ product, ui }: { product: Product; ui: MarketplaceUi }) {
  const seller = product.relations?.merchant
  return <article className="rmc-card">
    <MarketLink ui={ui} to={{ name: 'marketplace_show', params: { product_id: product.hash_id } }} className="rmc-card-link">
      <MarketImage src={product.preview_image_url} className="rmc-card-image" />
      <div className="rmc-card-copy">
        <h2>{product.title}</h2>
        <Price product={product} />
      </div>
    </MarketLink>
    {(seller || product.category_name) && <footer className="rmc-card-meta">
      {seller?.username
        ? <MarketLink ui={ui} to={sellerTarget(seller, ui)}>{seller.name}</MarketLink>
        : seller?.name}
      {seller?.name && product.category_name && <span aria-hidden="true"> · </span>}
      {product.category_name}
    </footer>}
  </article>
}

export default function SavedProductsPage(ui: MarketplaceUi) {
  const [items, setItems] = useState<Product[]>([])
  const [status, setStatus] = useState<'loading' | 'error' | 'guest' | 'ready'>('loading')
  const [retry, setRetry] = useState(0)
  const { authenticated, t } = ui

  useEffect(() => {
    if (!authenticated) return
    const controller = new AbortController()
    setStatus('loading')
    void getSavedProducts(controller.signal).then(result => {
      if (controller.signal.aborted) return
      setItems(result ?? [])
      setStatus('ready')
    }).catch(error => {
      if (controller.signal.aborted) return
      setStatus(isAxiosError(error) && error.response?.status === 401 ? 'guest' : 'error')
    })
    return () => controller.abort()
  }, [authenticated, retry])

  return <section className="react-market-content">
    <MarketHeading ui={ui} title={t('market.bookmarks_title')} description={t('labels.bookmarks_privacy_description')} />
    {!authenticated || status === 'guest' ? <MarketState ui={ui} kind="guest" />
      : status === 'ready' ? items.length
        ? <div className="rmc-card-grid">{items.map(product => <SavedCard product={product} ui={ui} key={product.id} />)}</div>
        : <MarketState ui={ui} kind="empty" />
        : <MarketState ui={ui} kind={status} retry={() => setRetry(value => value + 1)} />}
  </section>
}
