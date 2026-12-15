import { useEffect, useRef, useState, type FormEvent, type RefObject } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassTabs } from '@glass/glass-tabs'
import { isAxiosError } from 'axios'
import { appendUnique, changeFollowing, getCollection, getCollectionEntry, saveCollection, visibilities, type Collection, type CollectionEdit, type CollectionPage, type CollectionPost } from './collectionsApi'
import { CollectionHeading, CollectionIcon, CollectionImage, CollectionOwner, CollectionSkeleton, CollectionState, type CollectionUiProps } from './CollectionUi'
import CollectionReader, { CollectionPosts } from './CollectionReader'

type Access = 'loading' | 'ready' | 'guest' | 'private' | 'paid' | 'error'
type Mode = 'grid' | 'list'
type ReaderLookup = { hash: string; entry: Awaited<ReturnType<typeof getCollectionEntry>> | null; canRetry?: boolean }
const emptyPosts: CollectionPost[] = []
const validPostHash = (hash: string) => /^[a-zA-Z0-9]+$/.test(hash)

function readPosition(storageKey: string) {
  try {
    const value = localStorage.getItem(storageKey)
    return value !== null && Number.isFinite(Number(value)) ? Number(value) : null
  } catch {
    return null
  }
}

function useScrollProgress(ready: boolean, scope: RefObject<HTMLElement | null>) {
  const [progress, setProgress] = useState(0)
  useEffect(() => {
    if (!ready) return
    const update = () => {
      const distance = document.documentElement.scrollHeight - window.innerHeight
      setProgress(distance > 0 ? Math.round(Math.max(0, Math.min(100, (window.scrollY / distance) * 100))) : 0)
    }
    update()
    window.addEventListener('scroll', update, { passive: true })
    window.addEventListener('resize', update)
    const observer = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(update) : null
    if (scope.current) observer?.observe(scope.current)
    return () => {
      observer?.disconnect()
      window.removeEventListener('scroll', update)
      window.removeEventListener('resize', update)
    }
  }, [ready, scope])
  return progress
}

function CollectionEditForm({ ui, collection, saving, error, cancel, save }: {
  ui: CollectionUiProps; collection: Collection; saving: boolean; error: string
  cancel: () => void; save: (payload: CollectionEdit) => Promise<void>
}) {
  const { t } = ui
  const [title, setTitle] = useState(collection.title)
  const [description, setDescription] = useState(collection.description ?? '')
  const [visibility, setVisibility] = useState(collection.visibility)

  function submit(event: FormEvent) {
    event.preventDefault()
    if (title.trim() && !saving) void save({ title: title.trim(), description: description.trim(), visibility })
  }

  return <form className="rc-edit" onSubmit={submit} aria-busy={saving}>
    <label>{t('collection.title_placeholder')}<input required maxLength={255} value={title} onChange={event => setTitle(event.target.value)} /></label>
    <label>{t('labels.description')}<textarea rows={4} maxLength={10000} value={description} onChange={event => setDescription(event.target.value)} /></label>
    <label>{t('labels.privacy')}<select value={visibility} onChange={event => {
      const value = visibilities.find(option => option === event.target.value)
      if (value) setVisibility(value)
    }}>
      {visibilities.map(value => <option key={value} value={value}>{t(`collection.visibility.${value}`)}</option>)}
    </select></label>
    {error && <p className="rc-error" role="alert">{error}</p>}
    <div className="rc-actions">
      <GlassButton size="lg" material="tinted" className="rc-button" disabled={saving} onClick={cancel}>{t('collection.cancel')}</GlassButton>
      <GlassButton size="lg" material="tinted" className="rc-button rc-button--primary" type="submit" disabled={saving || !title.trim()}>{t(saving ? 'collection.saving' : 'collection.save')}</GlassButton>
    </div>
  </form>
}

export default function CollectionDetailPage({
  slug, viewerId, isGuest, readerHash, updateReaderHash, viewLabels, notify, ...ui
}: CollectionUiProps & {
  slug: string
  viewerId: number | string | null
  isGuest: boolean
  readerHash: string
  updateReaderHash: (hash: string, expected?: string) => void
  viewLabels: { layout: string; grid: string; list: string }
  notify: (kind: 'success' | 'error', message: string) => void
}) {
  const { t } = ui
  const [page, setPage] = useState<CollectionPage<Collection> | null>(null)
  const [access, setAccess] = useState<Access>('loading')
  const [retry, setRetry] = useState(0)
  const [mode, setMode] = useState<Mode>('grid')
  const [more, setMore] = useState(false)
  const [moreError, setMoreError] = useState(false)
  const [following, setFollowing] = useState(false)
  const [editing, setEditing] = useState(false)
  const [saving, setSaving] = useState(false)
  const [editError, setEditError] = useState('')
  const [lookup, setLookup] = useState<ReaderLookup | null>(null)
  const [readerRetry, setReaderRetry] = useState(0)
  const storageKey = `mariawk:collection:position:${slug}`
  const [savedPosition, setSavedPosition] = useState(() => readPosition(storageKey))
  const restoreOnce = useRef(false)
  const requests = useRef<AbortController | null>(null)
  const scope = useRef<HTMLElement>(null)
  const progress = useScrollProgress(access === 'ready', scope)

  const collection = page?.data
  const posts = collection?.posts ?? emptyPosts
  const readerIndex = posts.findIndex(post => post.hash_id === readerHash)
  const findEntry = access === 'ready' && Boolean(readerHash) && readerIndex === -1
  const activeLookup = lookup?.hash === readerHash ? lookup : null
  const readerEntry = activeLookup?.entry
  const readerPost = posts[readerIndex] ?? readerEntry?.post
  const isOwner = viewerId !== null && collection?.owner != null && String(viewerId) === String(collection.owner.id)
  const canFollow = !isGuest && viewerId !== null && !isOwner && collection?.visibility !== 'private'
  const hasMore = page?.meta.has_more === true

  useEffect(() => {
    const controller = new AbortController()
    requests.current = controller
    setAccess('loading')
    void getCollection(slug, 1, 100, controller.signal).then(result => {
      if (!controller.signal.aborted) {
        setPage(result)
        setAccess('ready')
      }
    }).catch(error => {
      if (controller.signal.aborted) return
      const status = isAxiosError(error) ? error.response?.status : undefined
      if (status === 401 || (isGuest && (status === 402 || status === 403 || status === 404))) setAccess('guest')
      else if (status === 402) setAccess('paid')
      else if (status === 403 || status === 404) setAccess('private')
      else setAccess('error')
    })
    return () => controller.abort()
  }, [isGuest, slug, retry])

  useEffect(() => {
    if (!page || restoreOnce.current) return
    restoreOnce.current = true
    if (readerHash || savedPosition === null) return
    const savedPost = posts.find(post => Number(post.position) === savedPosition)
    let savedHash = savedPost?.hash_id
    if (!savedHash) {
      try { savedHash = localStorage.getItem(`${storageKey}:post`) || undefined } catch { /* Storage can be disabled. */ }
    }
    if (savedHash && validPostHash(savedHash)) updateReaderHash(savedHash)
  }, [page, posts, readerHash, savedPosition, storageKey, updateReaderHash])

  useEffect(() => {
    if (!findEntry || !validPostHash(readerHash)) return
    const controller = new AbortController()
    setLookup(null)
    void getCollectionEntry(slug, readerHash, controller.signal).then(entry => {
      if (!controller.signal.aborted) setLookup({ hash: readerHash, entry })
    }).catch(error => {
      if (controller.signal.aborted) return
      const status = isAxiosError(error) ? error.response?.status : undefined
      setLookup({ hash: readerHash, entry: null, canRetry: status !== 403 && status !== 404 })
    })
    return () => controller.abort()
  }, [findEntry, readerHash, readerRetry, slug])

  useEffect(() => {
    if (!readerPost) return
    const position = Number(readerPost.position)
    if (!Number.isFinite(position)) return
    setSavedPosition(position)
    try {
      localStorage.setItem(storageKey, String(position))
      localStorage.setItem(`${storageKey}:post`, readerPost.hash_id)
    } catch { /* Storage can be disabled. */ }
  }, [readerPost, storageKey])

  function patchCollection(patch: Partial<Collection>) {
    setPage(current => current && { ...current, data: { ...current.data, ...patch, posts: current.data.posts } })
  }

  async function loadMore(advanceFrom?: string) {
    const signal = requests.current?.signal
    if (!page || !hasMore || !signal || signal.aborted || more) return
    setMore(true)
    setMoreError(false)
    try {
      const result = await getCollection(slug, page.meta.current_page + 1, page.meta.per_page, signal)
      if (signal.aborted) return
      const nextPosts = appendUnique(posts, result.data.posts ?? [])
      setPage(current => current && { data: { ...current.data, posts: nextPosts }, meta: result.meta })
      if (advanceFrom && nextPosts[posts.length]) updateReaderHash(nextPosts[posts.length].hash_id, advanceFrom)
    } catch {
      if (!signal.aborted) setMoreError(true)
    } finally {
      if (!signal.aborted) setMore(false)
    }
  }

  const actionError = (error: unknown) => {
    const message = isAxiosError<{ message?: string }>(error) ? error.response?.data?.message : undefined
    return message || t('collection.action_failed')
  }

  async function follow() {
    const signal = requests.current?.signal
    if (!collection || !canFollow || !signal || signal.aborted || following) return
    setFollowing(true)
    try {
      const patch = await changeFollowing(collection, signal)
      if (!signal.aborted) patchCollection(patch)
    } catch (error) {
      if (!signal.aborted) notify('error', actionError(error))
    } finally {
      if (!signal.aborted) setFollowing(false)
    }
  }

  async function save(payload: CollectionEdit) {
    const signal = requests.current?.signal
    if (!isOwner || !signal || signal.aborted || saving) return
    setSaving(true)
    setEditError('')
    try {
      const patch = await saveCollection(slug, payload, signal)
      if (signal.aborted) return
      patchCollection(patch)
      setEditing(false)
      notify('success', t('toast.forms.changes_saved'))
    } catch (error) {
      if (!signal.aborted) setEditError(actionError(error))
    } finally {
      if (!signal.aborted) setSaving(false)
    }
  }

  async function share() {
    try {
      await navigator.clipboard.writeText(window.location.href)
      notify('success', t('toast.share_copied'))
    } catch {
      notify('error', t('collection.action_failed'))
    }
  }

  function startReading() {
    const savedPost = posts.find(post => Number(post.position) === savedPosition)
    let savedHash = savedPost?.hash_id
    if (!savedHash && savedPosition !== null) {
      try { savedHash = localStorage.getItem(`${storageKey}:post`) || undefined } catch { /* Storage can be disabled. */ }
    }
    if (savedHash === readerHash || !savedHash || !validPostHash(savedHash)) savedHash = posts[0]?.hash_id
    if (savedHash) updateReaderHash(savedHash)
  }

  const published = collection?.published_at
  const publishedDate = published && Number.isFinite(Date.parse(published))
    ? new Date(published).toLocaleDateString(ui.locale, { dateStyle: 'medium' })
    : ''
  const readingProgress = `${t('collection.reading_progress')} ${progress}%`
  const backHash = readerIndex >= 0 ? posts[readerIndex - 1]?.hash_id : readerEntry?.previous
  const forwardHash = readerIndex >= 0 ? posts[readerIndex + 1]?.hash_id : readerEntry?.next
  const canAdvancePage = readerIndex >= 0 && hasMore && !forwardHash

  return <section className="react-collections" ref={scope}>
    <CollectionHeading ui={ui} title={t('collection.title')} detail={access === 'ready'} />
    {access === 'loading' && <CollectionSkeleton label={t('collection.loading')} detail />}
    {(access === 'guest' || access === 'private' || access === 'paid') && <CollectionState ui={ui}
      message={t(`collection.${access}_title`)} detail={t(`collection.${access}_description`)} icon="lock"
      action={access === 'guest' ? ui.requestAuth : undefined} actionLabel={t('buttons.login')} />}
    {access === 'error' && <CollectionState ui={ui} message={t('collection.error_title')} detail={t('collection.error_description')}
      action={() => setRetry(value => value + 1)} actionLabel={t('collection.retry_detail')} />}
    {access === 'ready' && collection && <>
      <header className="rc-hero">
        <div className="rc-card-cover">
          <CollectionImage media={collection.cover} className="rc-hero-image" eager />
          <span className="rc-visibility">{t(`collection.visibility.${collection.visibility}`)}</span>
        </div>
        <progress className="rc-hero-progress" aria-label={readingProgress} value={progress} max={100} />
        <div className="rc-hero-copy">
          <h1>{collection.title}</h1>
          {editing
            ? <CollectionEditForm ui={ui} collection={collection} saving={saving} error={editError} cancel={() => setEditing(false)} save={save} />
            : <>
              <CollectionOwner owner={collection.owner} ui={ui} full />
              {collection.description && <p className="rc-description">{collection.description}</p>}
              <div className="rc-hero-meta">
                <span>{collection.posts_count ?? 0} {t('collection.posts')}</span>
                <span>{collection.followers_count ?? 0} {t('collection.followers')}</span>
                {publishedDate && <span>{t('collection.published')} <time dateTime={published || undefined}>{publishedDate}</time></span>}
              </div>
              <div className="rc-actions">
                {canFollow && <GlassButton size="lg" material="tinted" disabled={following} aria-pressed={!!collection.is_following}
                  className={`rc-button${collection.is_following ? '' : ' rc-button--primary'}`} onClick={follow}>
                  {t(collection.is_following ? 'collection.unfollow' : 'collection.follow')}
                </GlassButton>}
                <GlassButton size="lg" material="tinted" className="rc-button" onClick={share} icon={<CollectionIcon name="share" />} iconPosition="start">{t('collection.share')}</GlassButton>
                {isOwner && <GlassButton size="lg" material="tinted" className="rc-button" onClick={() => { setEditError(''); setEditing(true) }}>{t('collection.edit')}</GlassButton>}
              </div>
            </>}
        </div>
      </header>

      <section className="rc-post-section" aria-labelledby="rc-posts-title">
        <div className="rc-post-toolbar">
          <div>
            <h2 id="rc-posts-title">{t('collection.posts')}</h2>
            <p>{readingProgress}</p>
          </div>
          {posts.length > 0 && <div className="rc-actions">
            {!readerPost && <GlassButton size="lg" material="tinted" className="rc-button rc-button--primary" onClick={startReading}>{t(savedPosition === null ? 'collection.start_reading' : 'collection.continue_reading')}</GlassButton>}
            <GlassTabs<Mode> size="lg" aria-label={viewLabels.layout} className="rc-tabs" value={mode} onValueChange={setMode}
              options={[{ value: 'grid', label: viewLabels.grid }, { value: 'list', label: viewLabels.list }]} highlightClassName="rc-tab-highlight" />
          </div>}
        </div>
        {readerPost && <CollectionReader ui={ui} post={readerPost}
          number={readerIndex >= 0 ? readerIndex + 1 : readerEntry?.number ?? 1}
          total={readerIndex >= 0 ? Math.max(posts.length, collection.posts_count ?? 0) : readerEntry?.total ?? 1}
          previous={backHash ? () => updateReaderHash(backHash) : undefined}
          next={forwardHash ? () => updateReaderHash(forwardHash) : canAdvancePage ? () => void loadMore(readerHash) : undefined}
          forwardDisabled={more && canAdvancePage}
          close={() => updateReaderHash('')} />}
        {findEntry && !readerPost && (validPostHash(readerHash) && !activeLookup
          ? <CollectionSkeleton label={t('collection.loading')} detail />
          : <section className="rc-state">
            <h3>{t('empty_state.missing_content.quoted_post')}</h3>
            <div className="rc-actions">
              <GlassButton size="lg" material="tinted" className="rc-button" onClick={() => updateReaderHash('')}>{t('collection.close_reader')}</GlassButton>
              {activeLookup?.canRetry && <GlassButton size="lg" material="tinted" className="rc-button" onClick={() => setReaderRetry(value => value + 1)}>{t('collection.retry')}</GlassButton>}
            </div>
          </section>)}
        {posts.length
          ? <CollectionPosts ui={ui} posts={posts} mode={mode} activeHash={readerHash} />
          : <CollectionState ui={ui} message={t('collection.posts_empty')} icon="post" />}
        {hasMore && <div className="rc-load-more">
          {moreError && <p role="status">{t('collection.load_failed')}</p>}
          <GlassButton size="lg" material="tinted" className="rc-button" onClick={() => loadMore()} disabled={more}>
            {t(more ? 'collection.loading' : moreError ? 'collection.retry' : 'collection.load_more')}
          </GlassButton>
        </div>}
      </section>
    </>}
  </section>
}
