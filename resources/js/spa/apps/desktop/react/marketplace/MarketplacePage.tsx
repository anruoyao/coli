import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import type { ReactNode } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassInput } from '@glass/glass-input'
import { GlassPopover, GlassPopoverClose, GlassPopoverContent, GlassPopoverDescription, GlassPopoverTitle, GlassPopoverTrigger } from '@glass/glass-popover'
import { GlassTabs } from '@glass/glass-tabs'
import { Checkbox } from '@glass/controls/Checkbox'
import { Switch } from '@glass/controls/Switch'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'

type FilterOption = {
  key: string
  value: string
}

type MarketplaceMetadata = {
  filter?: {
    currencies?: FilterOption[]
    conditions?: FilterOption[]
    types?: FilterOption[]
  }
}

type MarketplaceCategory = {
  id: number | string
  name: string
}

type Price = {
  raw?: number | string
  formatted?: string
}

type MarketplaceProduct = {
  id: number | string
  hash_id?: string
  title?: string
  description?: string
  preview_image_url?: string
  sale_price?: Price | null
  price?: Price | null
  category_name?: string
  condition?: string
  currency?: { symbol?: string }
  stock_quantity?: number | string
  discount?: number | string
  views_count?: number | string
  contacts_count?: number | string
  reviews_count?: number | string
  bookmarks_count?: number | string
  relations?: {
    merchant?: {
      id?: number | string
      name?: string
      username?: string
      avatar_url?: string
      verified?: boolean
      is_store?: boolean
    }
  }
  meta?: {
    activity?: {
      bookmarked?: boolean
    }
    is_owner?: boolean
  }
  date?: {
    time_ago?: string
  }
}

type MarketplaceFilter = {
  query: string
  category_id: number | string | null
  price: {
    from: string
    to: string
  }
  is_store: boolean
  with_discount: boolean
  high_rating: boolean
  conditions: Record<string, boolean>
  currencies: Record<string, boolean>
  types: Record<string, boolean>
  cursor: number | string | null
}

type Props = {
  navigate: (location: string | { name: string; params?: Record<string, string> }) => void
  labels: Record<string, string>
}

const PAGE_SIZE = 12

function createFilter(): MarketplaceFilter {
  return {
    query: '',
    category_id: null,
    price: {
      from: '',
      to: '',
    },
    is_store: false,
    with_discount: false,
    high_rating: false,
    conditions: {},
    currencies: {},
    types: {},
    cursor: null,
  }
}

function cloneFilter(filter: MarketplaceFilter): MarketplaceFilter {
  return {
    ...filter,
    price: { ...filter.price },
    conditions: { ...filter.conditions },
    currencies: { ...filter.currencies },
    types: { ...filter.types },
  }
}

function selectedCount(values: Record<string, boolean>) {
  return Object.values(values).filter(Boolean).length
}

function countActiveFilters(filter: MarketplaceFilter) {
  return [
    Boolean(filter.query.trim()),
    Boolean(filter.category_id),
    Boolean(filter.price.from || filter.price.to),
    filter.is_store,
    filter.with_discount,
    filter.high_rating,
    selectedCount(filter.currencies) > 0,
    selectedCount(filter.conditions) > 0,
    selectedCount(filter.types) > 0,
  ].filter(Boolean).length
}

function productPrice(product: MarketplaceProduct) {
  return product.sale_price?.formatted || product.price?.formatted || ''
}

function productOriginalPrice(product: MarketplaceProduct) {
  if (!product.sale_price?.formatted) return ''
  return product.price?.formatted || ''
}

function productHref(product: MarketplaceProduct) {
  return `/marketplace/product/${encodeURIComponent(String(product.hash_id || product.id))}`
}

function isModifiedClick(event: React.MouseEvent<HTMLAnchorElement>) {
  return event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey
}

function Icon({ name, className = '' }: { name: 'search' | 'filter' | 'plus' | 'bookmark' | 'arrow' | 'refresh' | 'box' | 'chevron'; className?: string }) {
  const paths = {
    search: (
      <>
        <circle cx="10.8" cy="10.8" r="6.8" />
        <path d="m16 16 5 5" />
      </>
    ),
    filter: (
      <>
        <path d="M4 6h16M7 12h10M10 18h4" />
        <circle cx="8" cy="6" r="1.5" />
        <circle cx="15" cy="12" r="1.5" />
        <circle cx="12" cy="18" r="1.5" />
      </>
    ),
    plus: (
      <>
        <path d="M12 5v14M5 12h14" />
      </>
    ),
    bookmark: (
      <>
        <path d="M6 4h12v17l-6-4-6 4V4Z" />
      </>
    ),
    refresh: (
      <>
        <path d="M20 11a8 8 0 0 0-14.6-4.5L4 8" />
        <path d="M4 4v4h4" />
        <path d="M4 13a8 8 0 0 0 14.6 4.5L20 16" />
        <path d="M20 20v-4h-4" />
      </>
    ),
    box: (
      <>
        <path d="m4 7 8-4 8 4v10l-8 4-8-4V7Z" />
        <path d="m4 7 8 4 8-4M12 11v10" />
      </>
    ),
    chevron: <path d="m9 6 6 6-6 6" />,
  }

  return (
    <svg className={`react-marketplace-icon ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      {paths[name]}
    </svg>
  )
}

function ProductCard({
  product,
  labels,
  navigate,
}: {
  product: MarketplaceProduct
  labels: Record<string, string>
  navigate: Props['navigate']
}) {
  const merchant = product.relations?.merchant
  const href = productHref(product)
  const originalPrice = productOriginalPrice(product)
  const stock = Number(product.stock_quantity)
  const hasStock = !Number.isFinite(stock) || stock > 0

  const followProduct = (event: React.MouseEvent<HTMLAnchorElement>) => {
    if (isModifiedClick(event)) return
    event.preventDefault()
    navigate({
      name: 'marketplace_show',
      params: { product_id: String(product.hash_id || product.id) },
    })
  }

  return (
    <article className="react-marketplace-product">
      <a className="react-marketplace-product__link" href={href} onClick={followProduct}>
        <div className="react-marketplace-product__media">
          {product.preview_image_url ? (
            <img src={product.preview_image_url} alt="" loading="lazy" decoding="async" />
          ) : (
            <span aria-hidden="true"><Icon name="box" /></span>
          )}
          <div className="react-marketplace-product__badges">
            {product.discount !== undefined && product.discount !== null && Number(product.discount) > 0 && (
              <span className="react-marketplace-badge">-{product.discount}%</span>
            )}
            {!hasStock && <span className="react-marketplace-badge is-muted">{labels.outOfStock}</span>}
          </div>
        </div>
        <div className="react-marketplace-product__body">
          <div className="react-marketplace-product__eyebrow">
            <span>{product.category_name || labels.marketplace}</span>
            {product.condition && <span>{product.condition}</span>}
          </div>
          <h2>{product.title || labels.untitledProduct}</h2>
          <div className="react-marketplace-product__pricing">
            <strong>{productPrice(product)}</strong>
            {originalPrice && <del>{originalPrice}</del>}
          </div>
          <div className="react-marketplace-product__merchant">
            {merchant?.avatar_url ? (
              <img src={merchant.avatar_url} alt="" width="24" height="24" loading="lazy" />
            ) : (
              <span className="react-marketplace-product__avatar" aria-hidden="true">
                {(merchant?.name || merchant?.username || '?').slice(0, 1).toUpperCase()}
              </span>
            )}
            <span className="react-marketplace-product__merchant-copy">
              <span>{merchant?.name || merchant?.username || labels.unknownSeller}</span>
              {merchant?.verified && <span className="react-marketplace-verified" role="img" aria-label={labels.verified}>✓</span>}
            </span>
            <Icon name="chevron" className="react-marketplace-product__chevron" />
          </div>
        </div>
      </a>
    </article>
  )
}

function ProductSkeleton() {
  return (
    <div className="react-marketplace-skeleton" aria-hidden="true">
      <span className="react-marketplace-skeleton__image" />
      <span className="react-marketplace-skeleton__line is-long" />
      <span className="react-marketplace-skeleton__line is-short" />
      <span className="react-marketplace-skeleton__line is-medium" />
    </div>
  )
}

function FilterSection({ title, caption, children }: { title: string; caption?: string; children: ReactNode }) {
  return (
    <section className="react-marketplace-filter-section">
      <div>
        <h3>{title}</h3>
        {caption && <p>{caption}</p>}
      </div>
      {children}
    </section>
  )
}

function MetadataChecks({
  items,
  values,
  onChange,
}: {
  items: FilterOption[]
  values: Record<string, boolean>
  onChange: (key: string, checked: boolean) => void
}) {
  if (!items.length) return <p className="react-marketplace-filter-empty">—</p>

  return (
    <div className="react-marketplace-filter-options">
      {items.map(item => (
        <Checkbox
          key={item.key}
          checked={Boolean(values[item.key])}
          onChange={checked => onChange(item.key, checked)}
          label={item.value}
          color="#5c5d63"
          size="sm"
        />
      ))}
    </div>
  )
}

export default function MarketplacePage({ navigate, labels }: Props) {
  const initialFilter = useMemo(createFilter, [])
  const [categories, setCategories] = useState<MarketplaceCategory[]>([])
  const [metadata, setMetadata] = useState<MarketplaceMetadata>({})
  const [products, setProducts] = useState<MarketplaceProduct[]>([])
  const [filters, setFilters] = useState<MarketplaceFilter>(initialFilter)
  const [draftFilter, setDraftFilter] = useState<MarketplaceFilter>(initialFilter)
  const [searchDraft, setSearchDraft] = useState('')
  const [isInitialLoading, setIsInitialLoading] = useState(true)
  const [isLoadingProducts, setIsLoadingProducts] = useState(false)
  const [isLoadingMore, setIsLoadingMore] = useState(false)
  const [hasMore, setHasMore] = useState(true)
  const [error, setError] = useState(false)
  const [loadMoreError, setLoadMoreError] = useState(false)
  const [categoriesError, setCategoriesError] = useState(false)
  const generation = useRef(0)
  const productsRef = useRef<MarketplaceProduct[]>([])
  const filtersRef = useRef<MarketplaceFilter>(initialFilter)
  const loadMoreRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    productsRef.current = products
  }, [products])

  const requestProducts = useCallback(async (nextFilter: MarketplaceFilter, mode: 'replace' | 'append' = 'replace') => {
    const token = ++generation.current
    if (mode === 'replace') {
      setIsLoadingProducts(true)
      setError(false)
      setLoadMoreError(false)
    } else {
      setIsLoadingMore(true)
      setLoadMoreError(false)
    }

    try {
      const response = await colibriAPI().marketplace().with({
        filter: cloneFilter(nextFilter),
      }).sendTo('products')
      if (token !== generation.current) return

      const incoming = (response.data?.data || []) as MarketplaceProduct[]
      productsRef.current = mode === 'replace' ? incoming : [...productsRef.current, ...incoming]
      setProducts(productsRef.current)
      setHasMore(incoming.length >= PAGE_SIZE)
      setError(false)
      setLoadMoreError(false)
    } catch {
      if (token === generation.current) {
        if (mode === 'replace') {
          setError(true)
          productsRef.current = []
          setProducts([])
        } else {
          setLoadMoreError(true)
        }
      }
    } finally {
      if (token === generation.current) {
        setIsLoadingProducts(false)
        setIsLoadingMore(false)
      }
    }
  }, [])

  const applyFilter = useCallback((nextFilter: MarketplaceFilter) => {
    const normalized = cloneFilter(nextFilter)
    normalized.query = normalized.query.trim()
    normalized.cursor = null
    filtersRef.current = normalized
    setFilters(normalized)
    setDraftFilter(normalized)
    void requestProducts(normalized, 'replace')
  }, [requestProducts])

  const loadMore = useCallback(() => {
    const last = productsRef.current[productsRef.current.length - 1]
    if (!last?.id || isLoadingMore) return

    const nextFilter = cloneFilter(filtersRef.current)
    nextFilter.cursor = last.id
    void requestProducts(nextFilter, 'append')
  }, [isLoadingMore, requestProducts])

  useEffect(() => {
    let active = true

    const loadSupportingData = async () => {
      setIsInitialLoading(true)
      setCategoriesError(false)
      const [categoryResult, metadataResult] = await Promise.allSettled([
        colibriAPI().marketplace().getFrom('categories'),
        colibriAPI().marketplace().getFrom('metadata'),
      ])

      if (!active) return
      if (categoryResult.status === 'fulfilled') {
        setCategories((categoryResult.value.data?.data || []) as MarketplaceCategory[])
      } else {
        setCategoriesError(true)
      }
      if (metadataResult.status === 'fulfilled') {
        setMetadata((metadataResult.value.data?.data || {}) as MarketplaceMetadata)
      }

      await requestProducts(initialFilter, 'replace')
      if (active) setIsInitialLoading(false)
    }

    void loadSupportingData()
    return () => {
      active = false
      generation.current += 1
    }
  }, [initialFilter, requestProducts])

  useEffect(() => {
    const nextQuery = searchDraft.trim()
    if (nextQuery === filtersRef.current.query) return
    const timer = window.setTimeout(() => {
      applyFilter({
        ...filtersRef.current,
        query: nextQuery,
        cursor: null,
      })
    }, 420)
    return () => window.clearTimeout(timer)
  }, [applyFilter, searchDraft])

  useEffect(() => {
    const target = loadMoreRef.current
    if (!target || !hasMore) return
    const observer = new IntersectionObserver(entries => {
      if (!entries.some(entry => entry.isIntersecting)) return
      if (isInitialLoading || isLoadingProducts || isLoadingMore || loadMoreError || !productsRef.current.length) return

      loadMore()
    }, { rootMargin: '360px 0px' })
    observer.observe(target)
    return () => observer.disconnect()
  }, [hasMore, isInitialLoading, isLoadingMore, isLoadingProducts, loadMore, loadMoreError, products.length])

  const categoryOptions = useMemo(() => [
    { value: 'all', label: labels.forYou },
    ...categories.map(category => ({ value: String(category.id), label: category.name })),
  ], [categories, labels.forYou])

  const activeFiltersCount = countActiveFilters(filters)
  const draftActiveFiltersCount = countActiveFilters(draftFilter)
  const selectedCategory = filters.category_id === null ? 'all' : String(filters.category_id)
  const filterOptions = metadata.filter || {}

  const setDraftValue = <K extends keyof MarketplaceFilter>(key: K, value: MarketplaceFilter[K]) => {
    setDraftFilter(current => ({ ...current, [key]: value }))
  }

  const updateDraftMap = (key: 'currencies' | 'conditions' | 'types', item: string, checked: boolean) => {
    setDraftFilter(current => ({
      ...current,
      [key]: {
        ...current[key],
        [item]: checked,
      },
    }))
  }

  const resetFilters = () => {
    const next = createFilter()
    setSearchDraft('')
    applyFilter(next)
  }

  const applyDraftFilter = () => {
    setSearchDraft(draftFilter.query)
    applyFilter(draftFilter)
  }

  const retry = () => {
    void requestProducts(filtersRef.current, 'replace')
  }

  const openCreateProduct = () => {
    const route = typeof window.embedder === 'function' ? window.embedder('routes.business_dashboard_index', '#') : '#'
    if (!route || route === '#') return
    window.open(route, '_blank', 'noopener,noreferrer')
  }

  const selectCategory = (value: string) => {
    const next = cloneFilter(filtersRef.current)
    next.query = searchDraft.trim()
    next.category_id = value === 'all' ? null : value
    applyFilter(next)
  }

  return (
    <section className="react-marketplace-page" aria-label={labels.title}>
      <header className="react-marketplace-header">
        <div className="react-marketplace-heading">
          <span className="react-marketplace-eyebrow">{labels.eyebrow}</span>
          <h1>{labels.title}</h1>
          <p>{labels.subtitle}</p>
        </div>
        <div className="react-marketplace-actions">
          <GlassButton
            size="md"
            material="tinted"
            icon={<Icon name="bookmark" />}
            iconPosition="start"
            className="react-marketplace-action react-marketplace-action--quiet"
            onClick={() => navigate({ name: 'saved_products' })}
          >
            {labels.saved}
          </GlassButton>
          <GlassButton
            size="md"
            material="tinted"
            icon={<Icon name="plus" />}
            iconPosition="start"
            className="react-marketplace-action react-marketplace-action--primary"
            onClick={openCreateProduct}
          >
            {labels.create}
          </GlassButton>
        </div>
      </header>

      <div className="react-marketplace-toolbar">
        <div className="react-marketplace-search">
          <GlassInput
            value={searchDraft}
            onValueChange={setSearchDraft}
            maxLength={120}
            placeholder={labels.searchPlaceholder}
            aria-label={labels.search}
            start={<Icon name="search" />}
            clearable
            clearLabel={labels.clearSearch}
            size="lg"
            material="tinted"
            className="react-marketplace-search__input w-full"
          />
        </div>
        <GlassPopover onOpenChange={open => {
          if (open) {
            const next = cloneFilter(filtersRef.current)
            next.query = searchDraft.trim()
            setDraftFilter(next)
          }
        }}>
          <GlassPopoverTrigger className="react-marketplace-filter-trigger">
            <Icon name="filter" />
            <span>{labels.filters}</span>
            {activeFiltersCount > 0 && <span className="react-marketplace-filter-count">{activeFiltersCount}</span>}
          </GlassPopoverTrigger>
          <GlassPopoverContent over="edge" side="bottom" align="end" className="react-marketplace-filter-popover">
            <GlassPopoverTitle>{labels.filterTitle}</GlassPopoverTitle>
            <GlassPopoverDescription>{labels.filterDescription}</GlassPopoverDescription>

            <div className="react-marketplace-filter-scroll">
              <FilterSection title={labels.price}>
                <div className="react-marketplace-price-fields">
                  <GlassInput
                    type="number"
                    value={draftFilter.price.from}
                    onValueChange={value => setDraftValue('price', { ...draftFilter.price, from: String(value || '') })}
                    placeholder={labels.priceFrom}
                    aria-label={labels.priceFrom}
                    clearable={false}
                    size="md"
                    material="tinted"
                    className="react-marketplace-price-input w-full"
                  />
                  <GlassInput
                    type="number"
                    value={draftFilter.price.to}
                    onValueChange={value => setDraftValue('price', { ...draftFilter.price, to: String(value || '') })}
                    placeholder={labels.priceTo}
                    aria-label={labels.priceTo}
                    clearable={false}
                    size="md"
                    material="tinted"
                    className="react-marketplace-price-input w-full"
                  />
                </div>
              </FilterSection>

              <FilterSection title={labels.currency}>
                <MetadataChecks
                  items={filterOptions.currencies || []}
                  values={draftFilter.currencies}
                  onChange={(key, checked) => updateDraftMap('currencies', key, checked)}
                />
              </FilterSection>

              <FilterSection title={labels.condition}>
                <MetadataChecks
                  items={filterOptions.conditions || []}
                  values={draftFilter.conditions}
                  onChange={(key, checked) => updateDraftMap('conditions', key, checked)}
                />
              </FilterSection>

              <FilterSection title={labels.discount} caption={labels.discountCaption}>
                <Switch
                  checked={draftFilter.with_discount}
                  onChange={checked => setDraftValue('with_discount', checked)}
                  label={labels.discountLabel}
                  size="md"
                />
              </FilterSection>

              <FilterSection title={labels.rating} caption={labels.ratingCaption}>
                <Switch
                  checked={draftFilter.high_rating}
                  onChange={checked => setDraftValue('high_rating', checked)}
                  label={labels.ratingLabel}
                  size="md"
                />
              </FilterSection>

              <FilterSection title={labels.store} caption={labels.storeCaption}>
                <Switch
                  checked={draftFilter.is_store}
                  onChange={checked => setDraftValue('is_store', checked)}
                  label={labels.storeLabel}
                  size="md"
                />
              </FilterSection>

              <FilterSection title={labels.type}>
                <MetadataChecks
                  items={filterOptions.types || []}
                  values={draftFilter.types}
                  onChange={(key, checked) => updateDraftMap('types', key, checked)}
                />
              </FilterSection>
            </div>

            <div className="react-marketplace-filter-actions">
              <button type="button" className="react-marketplace-filter-reset" onClick={() => setDraftFilter(createFilter())}>
                {labels.reset}
              </button>
              <GlassPopoverClose variant="solid" className="react-marketplace-filter-apply" onClick={applyDraftFilter}>
                {labels.apply}
                {draftActiveFiltersCount > 0 && <span>· {draftActiveFiltersCount}</span>}
              </GlassPopoverClose>
            </div>
          </GlassPopoverContent>
        </GlassPopover>
      </div>

      <div className="react-marketplace-category-row">
        {categoriesError ? (
          <button type="button" className="react-marketplace-category-retry" onClick={() => window.location.reload()}>
            <Icon name="refresh" />
            {labels.retryCategories}
          </button>
        ) : (
          <div className="react-marketplace-category-scroll">
            <GlassTabs
              aria-label={labels.categories}
              value={selectedCategory}
              onValueChange={selectCategory}
              options={categoryOptions}
              size="lg"
              highlightClassName="react-marketplace-tabs__highlight"
              className="react-marketplace-tabs"
            />
          </div>
        )}
        <span className="react-marketplace-result-note">
          {activeFiltersCount ? labels.filtered : labels.curated}
        </span>
      </div>

      {error && !isLoadingProducts && !products.length ? (
        <div className="react-marketplace-feedback is-error" role="alert">
          <div>
            <strong>{labels.loadError}</strong>
            <p>{labels.loadErrorDescription}</p>
          </div>
          <GlassButton size="md" material="tinted" icon={<Icon name="refresh" />} onClick={retry}>
            {labels.retry}
          </GlassButton>
        </div>
      ) : isInitialLoading || (isLoadingProducts && products.length === 0) ? (
        <div className="react-marketplace-grid" aria-busy="true" aria-label={labels.loading}>
          {Array.from({ length: 6 }, (_, index) => <ProductSkeleton key={index} />)}
        </div>
      ) : products.length ? (
        <>
          <div className="react-marketplace-grid">
            {products.map(product => (
              <ProductCard
                key={product.id}
                product={product}
                labels={labels}
                navigate={navigate}
              />
            ))}
          </div>
          <div ref={loadMoreRef} className="react-marketplace-load-more" aria-live="polite">
            {isLoadingMore && (
              <span className="react-marketplace-load-more__spinner" aria-hidden="true" />
            )}
            {loadMoreError && !isLoadingMore && (
              <GlassButton size="md" material="tinted" icon={<Icon name="refresh" />} onClick={loadMore}>
                {labels.retry}
              </GlassButton>
            )}
            {!hasMore && <span>{labels.end}</span>}
          </div>
        </>
      ) : (
        <div className="react-marketplace-empty">
          <span className="react-marketplace-empty__icon" aria-hidden="true"><Icon name="box" /></span>
          <h2>{activeFiltersCount || filters.query ? labels.noFilteredProducts : labels.noProducts}</h2>
          <p>{activeFiltersCount || filters.query ? labels.noFilteredProductsDescription : labels.noProductsDescription}</p>
          {(activeFiltersCount || filters.query) && (
            <GlassButton size="md" material="tinted" onClick={resetFilters}>
              {labels.reset}
            </GlassButton>
          )}
        </div>
      )}
    </section>
  )
}
