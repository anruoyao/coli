import { useCallback, useEffect, useRef, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { appendUnique, listCollections, type Collection, type CollectionPage } from './collectionsApi'
import { CollectionHeading, CollectionImage, CollectionLink, CollectionOwner, CollectionSkeleton, CollectionState, type CollectionUiProps } from './CollectionUi'

function CollectionCard({ item, ui }: { item: Collection; ui: CollectionUiProps }) {
  const { t } = ui
  return <article className="rc-card">
    <CollectionLink ui={ui} to={{ name: 'collection_show', params: { slug: item.slug } }} className="rc-card-link">
      <div className="rc-card-cover">
        <CollectionImage media={item.cover} className="rc-card-image" />
        <span className="rc-visibility">{t(`collection.visibility.${item.visibility}`)}</span>
      </div>
      <div className="rc-card-copy">
        <h2>{item.title}</h2>
        {item.description && <p>{item.description}</p>}
      </div>
    </CollectionLink>
    <footer className="rc-card-meta">
      <div><CollectionOwner owner={item.owner} ui={ui} /><span>{item.posts_count ?? 0} {t('collection.posts')}</span></div>
      <div><span>{item.followers_count ?? 0} {t('collection.followers')}</span>{item.is_following && <span className="rc-following">{t('collection.following')}</span>}</div>
    </footer>
  </article>
}

export default function CollectionIndexPage({ username, requireLogin, ...ui }: CollectionUiProps & {
  username?: string; requireLogin: boolean
}) {
  const [page, setPage] = useState<CollectionPage<Collection[]> | null>(null)
  const [failed, setFailed] = useState(false)
  const [retry, setRetry] = useState(0)
  const [more, setMore] = useState<'idle' | 'loading' | 'error'>('idle')
  const requests = useRef<AbortController | null>(null)
  const loadingMore = useRef(false)
  const sentinel = useRef<HTMLDivElement>(null)
  const { t } = ui

  useEffect(() => {
    if (requireLogin) return
    const controller = new AbortController()
    requests.current = controller
    setFailed(false)
    void listCollections(username, 1, 20, controller.signal).then(result => {
      if (!controller.signal.aborted) setPage(result)
    }).catch(() => {
      if (!controller.signal.aborted) setFailed(true)
    })
    return () => controller.abort()
  }, [username, requireLogin, retry])

  const loadMore = useCallback(async () => {
    const signal = requests.current?.signal
    if (!page?.meta.has_more || !signal || signal.aborted || loadingMore.current) return
    loadingMore.current = true
    setMore('loading')
    try {
      const next = await listCollections(username, page.meta.current_page + 1, page.meta.per_page, signal)
      if (signal.aborted) return
      setPage({ data: appendUnique(page.data, next.data), meta: next.meta })
      setMore('idle')
    } catch {
      if (!signal.aborted) setMore('error')
    } finally {
      loadingMore.current = false
    }
  }, [page, username])

  useEffect(() => {
    if (!sentinel.current || more !== 'idle' || typeof IntersectionObserver === 'undefined') return
    const observer = new IntersectionObserver(([entry]) => {
      if (entry.isIntersecting) void loadMore()
    }, { rootMargin: '180px' })
    observer.observe(sentinel.current)
    return () => observer.disconnect()
  }, [loadMore, more])

  return <section className="react-collections">
    <CollectionHeading ui={ui} title={username ? t('collection.user_title', { name: username }) : t('collection.feed')}
      description={username === undefined ? t('collection.feed_description') : undefined} />
    {requireLogin
      ? <CollectionState ui={ui} message={t('collection.guest_title')} detail={t('collection.guest_description')} icon="lock" action={ui.requestAuth} actionLabel={t('buttons.login')} />
      : failed
        ? <CollectionState ui={ui} message={t('collection.load_failed')} action={() => setRetry(value => value + 1)} />
        : !page
          ? <CollectionSkeleton label={t('collection.loading')} />
          : !page.data.length
            ? <CollectionState ui={ui} message={t('collection.empty')} icon="collection" />
            : <div className="rc-cards">{page.data.map(item => <CollectionCard key={item.id} item={item} ui={ui} />)}</div>}
    {page?.meta.has_more && <div ref={sentinel} className="rc-load-more">
      {more === 'error' && <p role="status">{t('collection.load_failed')}</p>}
      <GlassButton material="tinted" size="lg" className="rc-button" disabled={more === 'loading'} onClick={loadMore}>
        {t(more === 'loading' ? 'collection.loading' : more === 'error' ? 'collection.retry' : 'labels.load_more')}
      </GlassButton>
    </div>}
  </section>
}
