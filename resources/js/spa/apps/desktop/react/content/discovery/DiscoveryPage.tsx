import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import type { FormEvent, ReactNode } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassTabs } from '@glass/glass-tabs'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { colibriFollow } from '@/kernel/services/follows/index.js'
import { colibriEventBus } from '@/kernel/events/bus/index.js'
import ProfilePostCard, { type PostData, type PostLabels } from '../profile/ProfilePostCard'

type Count = number | string | { raw?: number; formatted?: string }
type User = {
  id: number
  name: string
  username: string
  avatar_url?: string
  caption?: string
  verified?: boolean
  bio?: string
  website?: string
  followers_count?: Count
  meta?: { relationship?: { follow?: { following?: boolean; requested?: boolean; followed_by?: boolean } } }
}
type Media = { type?: string; source_url?: string; thumbnail_url?: string; metadata?: { width?: number; height?: number } }
type Post = {
  id: number
  hash_id: string
  content?: string
  type?: string
  content_rating?: string
  ai_generated?: boolean
  relations?: { user?: User; media?: Media[]; tags?: { id: number; name: string; slug: string }[] }
  meta?: { age_locked?: boolean; is_sensitive?: boolean; ai_badge_visible?: boolean }
}
type Tag = {
  id: number
  name: string
  slug: string
  description?: string
  posts_count: number
  followers_count: number
  is_following: boolean
}
type Filters = { query: string; type: string; sort: 'latest' | 'popular' }
type Props = {
  routeName: string
  slug: string
  routeQuery: Record<string, string | string[] | undefined>
  fullPath: string
  isGuest: boolean
  locale: string
  labels: Record<string, string>
  navigate: (location: any) => void
  replace: (location: any) => void
  requestGate: (returnTo?: string) => void
  openLightbox: (data: { albumName: string; date?: string; images: string[] }) => void
  postLabels: PostLabels
}

const types = ['image', 'video', 'text', 'gif', 'audio', 'document', 'poll']
const getString = (value: string | string[] | undefined) => Array.isArray(value) ? value[0] || '' : value || ''

function Icon({ name }: { name: 'search' | 'arrow' | 'check' | 'users' | 'image' }) {
  const paths = {
    search: <><circle cx="10.8" cy="10.8" r="6.8" /><path d="m16 16 5 5" /></>,
    arrow: <><path d="M5 12h14" /><path d="m13 6 6 6-6 6" /></>,
    check: <path d="m5 12 4 4L19 6" />,
    users: <><circle cx="9" cy="8" r="3.2" /><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 5.5a3 3 0 0 1 0 5.8M18 14a5.5 5.5 0 0 1 3.5 5" /></>,
    image: <><rect x="3" y="3" width="18" height="18" rx="3" /><circle cx="8.5" cy="8.5" r="1.5" /><path d="m21 15-5-5L5 21" /></>,
  }
  return <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">{paths[name]}</svg>
}

function formatCount(value: Count | undefined, fallback = '0') {
  if (typeof value === 'object' && value) return String(value.formatted ?? value.raw ?? fallback)
  return value == null ? fallback : String(value)
}

function postText(post: Post) {
  const decoder = document.createElement('textarea')
  decoder.innerHTML = post.content || ''
  return decoder.value
}

function postImage(post: Post) {
  if (post.meta?.age_locked || post.content_rating === 'sensitive' || post.meta?.is_sensitive) return ''
  const media = post.relations?.media?.find(item => item.type === 'image' || item.thumbnail_url)
  return media?.thumbnail_url || (media?.type === 'image' ? media.source_url : '') || ''
}

function normalizePeopleFilters(query: Props['routeQuery']): Filters {
  const type = getString(query.type)
  const sort = getString(query.sort)
  return {
    query: getString(query.q),
    type: types.includes(type) ? type : '',
    sort: sort === 'popular' ? 'popular' : 'latest',
  }
}

function FilterTabs({
  value,
  options,
  label,
  onChange,
  className = '',
}: {
  value: string
  options: { value: string; label: string }[]
  label: string
  onChange: (value: string) => void
  className?: string
}) {
  return <GlassTabs className={className} aria-label={label} value={value} onValueChange={onChange} options={options} />
}

function SearchField({
  value,
  placeholder,
  label,
  clearLabel,
  onChange,
}: {
  value: string
  placeholder: string
  label: string
  clearLabel: string
  onChange: (value: string) => void
}) {
  return (
    <label className="react-discovery-search">
      <Icon name="search" />
      <input aria-label={label} type="search" value={value} placeholder={placeholder} onChange={event => onChange(event.target.value)} />
      {value && <button type="button" aria-label={clearLabel} onClick={() => onChange('')}>×</button>}
    </label>
  )
}

function PageState({ title, detail, action }: { title: string; detail?: string; action?: ReactNode }) {
  return <div className="react-discovery-state" role="status"><span className="react-discovery-state__mark"><Icon name="search" /></span><h2>{title}</h2>{detail && <p>{detail}</p>}{action}</div>
}

function PostGrid({
  posts,
  query,
  view,
  navigate,
  locale,
  labels,
}: {
  posts: Post[]
  query?: string
  view: 'grid' | 'list'
  navigate: Props['navigate']
  locale: string
  labels: Record<string, string>
}) {
  const localizedType: Record<string, string> = locale.startsWith('zh')
    ? { text: '文字', image: '图片', video: '视频', gif: 'GIF', audio: '音频', document: '文件', poll: '投票' }
    : { text: 'Text', image: 'Image', video: 'Video', gif: 'GIF', audio: 'Audio', document: 'Document', poll: 'Poll' }

  const marked = (text: string) => {
    const needle = query?.trim()
    if (!needle) return text
    const index = text.toLocaleLowerCase().indexOf(needle.toLocaleLowerCase())
    if (index < 0) return text
    return <>{text.slice(0, index)}<mark>{text.slice(index, index + needle.length)}</mark>{text.slice(index + needle.length)}</>
  }

  return (
    <div className={`react-discovery-work-grid is-${view}`}>
      {posts.map(post => {
        const author = post.relations?.user
        const image = postImage(post)
        const body = postText(post)
        const title = body || author?.name || labels.results
        return (
          <article className="react-discovery-work" key={post.id}>
            <button type="button" className="react-discovery-work__open" onClick={() => navigate({ name: 'publication_index', params: { hash_id: post.hash_id } })}>
              <span className="react-discovery-work__visual">
                {image
                  ? <img src={image} alt="" loading="lazy" />
                  : <span className="react-discovery-work__text"><small>{localizedType[post.type || 'text'] || labels.results}</small><span>{marked(body.slice(0, view === 'grid' ? 180 : 300) || title)}</span></span>}
                {post.type === 'video' && image && <small className="react-discovery-work__media-label">{localizedType.video}</small>}
              </span>
              {(view === 'list' || image) && <strong className="react-discovery-work__title">{marked(title)}</strong>}
            </button>
            <div className="react-discovery-work__meta">
              {post.content_rating && post.content_rating !== 'general' && <span className="react-discovery-badge">{post.content_rating}</span>}
              {post.ai_generated && post.meta?.ai_badge_visible && <span className="react-discovery-badge">{locale.startsWith('zh') ? 'AI 创作' : 'AI generated'}</span>}
            </div>
            {author?.username && (
              <button type="button" className="react-discovery-work__author" onClick={() => navigate({ name: 'profile_index', params: { id: author.username } })}>
                {author.avatar_url ? <img src={author.avatar_url} alt="" loading="lazy" /> : <span>{author.name?.slice(0, 1) || '?'}</span>}
                <span>{author.name} <small>@{author.username}</small></span>
              </button>
            )}
          </article>
        )
      })}
    </div>
  )
}

function usePostRemoval(setPosts: React.Dispatch<React.SetStateAction<Post[]>>) {
  useEffect(() => {
    const remove = (id: number) => setPosts(items => items.filter(post => post.id !== id))
    colibriEventBus.on('timeline:post-deleted', remove)
    return () => colibriEventBus.off('timeline:post-deleted', remove)
  }, [setPosts])
}

function ExplorePosts({ props }: { props: Props }) {
  const { labels } = props
  const [filters, setFilters] = useState(() => normalizePeopleFilters(props.routeQuery))
  const [draftQuery, setDraftQuery] = useState(filters.query)
  const [view, setView] = useState<'grid' | 'list'>('grid')
  const [posts, setPosts] = useState<Post[]>([])
  const [loading, setLoading] = useState(true)
  const [loadingMore, setLoadingMore] = useState(false)
  const [error, setError] = useState(false)
  const [hasMore, setHasMore] = useState(true)
  const page = useRef(0)
  const generation = useRef(0)
  const sentinel = useRef<HTMLDivElement | null>(null)
  const requestState = useRef({ loading: true, loadingMore: false, hasMore: true })
  usePostRemoval(setPosts)
  requestState.current = { loading, loadingMore, hasMore }

  useEffect(() => {
    if (props.isGuest) props.requestGate(props.fullPath)
  }, [props.isGuest, props.fullPath, props.requestGate])

  const load = useCallback(async (reset = false) => {
    const current = requestState.current
    if (props.isGuest || (!reset && (current.loadingMore || current.loading || !current.hasMore))) return
    const token = ++generation.current
    if (reset) {
      setLoading(true)
      setPosts([])
      setHasMore(true)
      page.current = 0
    } else setLoadingMore(true)
    setError(false)
    try {
      const nextPage = reset ? 1 : page.current + 1
      const response = await colibriAPI().explore().with({ filter: { ...filters, page: nextPage } }).sendTo('posts')
      if (token !== generation.current) return
      const batch: Post[] = response.data.data || []
      setPosts(current => {
        const ids = new Set(current.map(post => post.id))
        return reset ? batch : current.concat(batch.filter(post => !ids.has(post.id)))
      })
      page.current = nextPage
      setHasMore(response.data.meta?.has_more ?? batch.length > 0)
    } catch {
      if (token === generation.current) setError(true)
    } finally {
      if (token === generation.current) {
        setLoading(false)
        setLoadingMore(false)
      }
    }
  }, [filters, props.isGuest])

  useEffect(() => {
    const timer = window.setTimeout(() => {
      const next = { query: draftQuery.trim(), type: filters.type, sort: filters.sort }
      setFilters(next)
      const query = { ...props.routeQuery }
      for (const key of ['q', 'type', 'sort']) delete query[key]
      if (next.query) query.q = next.query
      if (next.type) query.type = next.type
      if (next.sort !== 'latest') query.sort = next.sort
      props.replace({ name: 'explore_posts', query })
    }, 300)
    return () => window.clearTimeout(timer)
  }, [draftQuery, filters.type, filters.sort])

  useEffect(() => {
    const next = normalizePeopleFilters(props.routeQuery)
    setFilters(next)
    setDraftQuery(next.query)
  }, [JSON.stringify(props.routeQuery)])

  useEffect(() => {
    void load(true)
    return () => { generation.current++ }
  }, [load])

  useEffect(() => {
    const node = sentinel.current
    if (!node || !hasMore || loading || loadingMore || error) return
    const observer = new IntersectionObserver(entries => {
      if (entries[0]?.isIntersecting) void load()
    }, { rootMargin: '500px 0px' })
    observer.observe(node)
    return () => observer.disconnect()
  }, [error, hasMore, load, loading, loadingMore])

  const options = useMemo(() => [
    { value: '', label: labels.allContent },
    ...types.map(type => ({ value: type, label: type === 'text' ? labels.typeText : labels[`type_${type}`] || type })),
  ], [labels])

  const submit = (event: FormEvent) => { event.preventDefault(); void load(true) }
  const clear = () => {
    setDraftQuery('')
    setFilters({ query: '', type: '', sort: 'latest' })
  }

  return (
    <section className="react-discovery-page react-discovery-posts">
      <header className="react-discovery-heading">
        <span className="react-discovery-eyebrow">{labels.posts}</span>
        <h1>{labels.results}</h1>
      </header>
      <form className="react-discovery-toolbar" role="search" onSubmit={submit}>
        <SearchField value={draftQuery} onChange={setDraftQuery} placeholder={labels.searchPlaceholder} label={labels.search} clearLabel={labels.clearSearch} />
        <FilterTabs value={filters.type} options={options} label={labels.contentType} className="react-discovery-type-tabs" onChange={type => setFilters(current => ({ ...current, type }))} />
      </form>
      <div className="react-discovery-subtoolbar">
        <div className="react-discovery-count" role="status" aria-live="polite"><strong>{labels.results}</strong><span>{loading ? labels.loading : labels.resultCount.replace('{count}', String(posts.length))}</span></div>
        <FilterTabs value={filters.sort} options={[{ value: 'latest', label: labels.latest }, { value: 'popular', label: labels.popular }]} label={labels.sort} onChange={sort => setFilters(current => ({ ...current, sort: sort as Filters['sort'] }))} />
        <FilterTabs value={view} options={[{ value: 'grid', label: labels.grid }, { value: 'list', label: labels.list }]} label={labels.view} onChange={value => setView(value as 'grid' | 'list')} />
      </div>
      {loading && !posts.length ? <div className="react-discovery-skeleton-grid" aria-label={labels.loading}>{Array.from({ length: 6 }, (_, index) => <i key={index} />)}</div>
        : posts.length ? <PostGrid posts={posts} query={filters.query} view={view} navigate={props.navigate} locale={props.locale} labels={labels} />
          : !error ? <PageState title={labels.empty} detail={labels.emptyCaption} action={(filters.query || filters.type || filters.sort !== 'latest') ? <GlassButton size="md" material="tinted" onClick={clear}>{labels.clearFilters}</GlassButton> : undefined} /> : null}
      {error && <div className="react-discovery-feedback" role="alert"><span>{labels.error}</span><GlassButton size="md" material="tinted" onClick={() => void load(posts.length === 0)}>{labels.retry}</GlassButton></div>}
      {hasMore && posts.length > 0 && <div ref={sentinel} className="react-discovery-load-more"><GlassButton size="md" material="tinted" disabled={loadingMore} onClick={() => void load()}>{loadingMore ? labels.loading : labels.loadMore}</GlassButton></div>}
      {!hasMore && posts.length > 0 && <p className="react-discovery-end" role="status">{labels.end}</p>}
    </section>
  )
}

function People({ props }: { props: Props }) {
  const [query, setQuery] = useState('')
  const [people, setPeople] = useState<User[]>([])
  const [loading, setLoading] = useState(true)
  const [searching, setSearching] = useState(false)
  const [loadingMore, setLoadingMore] = useState(false)
  const [error, setError] = useState(false)
  const [hasMore, setHasMore] = useState(true)
  const page = useRef(1)
  const generation = useRef(0)
  const sentinel = useRef<HTMLDivElement | null>(null)
  const requestState = useRef({ loading: true, loadingMore: false, hasMore: true })
  const [pending, setPending] = useState<Record<string, boolean>>({})
  const [relationships, setRelationships] = useState<Record<string, { following: boolean; requested: boolean }>>({})
  const labels = props.labels
  requestState.current = { loading, loadingMore, hasMore }

  useEffect(() => { if (props.isGuest) props.requestGate(props.fullPath) }, [props.isGuest, props.fullPath, props.requestGate])

  const load = useCallback(async (reset = false) => {
    const current = requestState.current
    if (props.isGuest || (!reset && (current.loadingMore || current.loading || !current.hasMore))) return
    const token = ++generation.current
    if (reset) {
      if (page.current === 1 && !people.length) setLoading(true)
      else setSearching(true)
      setPeople([])
      setHasMore(true)
      page.current = 1
    } else setLoadingMore(true)
    setError(false)
    const requestedPage = reset ? 1 : page.current
    try {
      const response = await colibriAPI().explore().with({ filter: { query: query.trim(), page: requestedPage } }).sendTo('people')
      if (token !== generation.current) return
      const batch: User[] = response.data.data || []
      setPeople(current => reset ? batch : [...current, ...batch.filter(person => !current.some(item => item.id === person.id))])
      page.current = requestedPage + 1
      setHasMore(response.data.meta?.has_more ?? batch.length > 0)
    } catch {
      if (token === generation.current) setError(true)
    } finally {
      if (token === generation.current) {
        setLoading(false)
        setSearching(false)
        setLoadingMore(false)
      }
    }
  }, [props.isGuest, query])

  useEffect(() => {
    const timer = window.setTimeout(() => { void load(true) }, 350)
    return () => window.clearTimeout(timer)
  }, [query])

  useEffect(() => {
    const node = sentinel.current
    if (!node || !hasMore || loading || loadingMore || searching || error) return
    const observer = new IntersectionObserver(entries => { if (entries[0]?.isIntersecting) void load() }, { rootMargin: '500px 0px' })
    observer.observe(node)
    return () => observer.disconnect()
  }, [error, hasMore, load, loading, loadingMore, searching])

  const follow = async (person: User) => {
    if (props.isGuest) { props.requestGate(props.fullPath); return }
    const key = String(person.id)
    if (pending[key]) return
    setPending(current => ({ ...current, [key]: true }))
    try {
      const response = await colibriFollow().user(person.id).follow()
      const followData = response?.relationship?.follow
      if (followData) setRelationships(current => ({ ...current, [key]: followData }))
      else setError(true)
    } catch {
      setError(true)
    } finally {
      setPending(current => ({ ...current, [key]: false }))
    }
  }

  const visiblePeople = people.map(person => ({
    ...person,
    meta: {
      ...person.meta,
      relationship: {
        ...person.meta?.relationship,
        follow: relationships[String(person.id)] || person.meta?.relationship?.follow,
      },
    },
  }))

  return (
    <section className="react-discovery-page react-discovery-people">
      <header className="react-discovery-heading">
        <span className="react-discovery-eyebrow">{labels.people}</span>
        <h1>{labels.people}</h1>
      </header>
      <SearchField value={query} onChange={setQuery} placeholder={labels.searchPlaceholder} label={labels.search} clearLabel={labels.clearSearch} />
      {loading && !people.length ? <div className="react-discovery-people-list">{Array.from({ length: 8 }, (_, index) => <div className="react-discovery-person-skeleton" key={index}><i /><span /><b /></div>)}</div>
        : visiblePeople.length ? <div className="react-discovery-people-list" aria-busy={searching}>
          {searching ? <div className="react-discovery-inline-loading" role="status">{labels.loading}</div> : visiblePeople.map(person => {
            const relation = person.meta?.relationship?.follow || {}
            const followLabel = relation.following ? labels.unfollow : relation.requested ? labels.followRequested : labels.follow
            return (
              <article className="react-discovery-person" key={person.id}>
                <button type="button" className="react-discovery-person__avatar" onClick={() => props.navigate({ name: 'profile_index', params: { id: person.username } })} aria-label={person.name}>
                  {person.avatar_url ? <img src={person.avatar_url} alt="" loading="lazy" /> : <span>{person.name?.slice(0, 1) || '?'}</span>}
                </button>
                <div className="react-discovery-person__main">
                  <div className="react-discovery-person__top">
                    <button type="button" className="react-discovery-person__identity" onClick={() => props.navigate({ name: 'profile_index', params: { id: person.username } })}>
                      <strong>{person.name}{person.verified && <span className="react-discovery-verified" aria-label="Verified">✓</span>}</strong>
                      <small>@{person.username}{person.caption ? ` · ${person.caption}` : ''}</small>
                    </button>
                    <GlassButton size="md" material={relation.following ? 'clear' : 'tinted'} disabled={pending[String(person.id)]} aria-pressed={Boolean(relation.following)} onClick={() => void follow(person)}>
                      {pending[String(person.id)] ? labels.loading : followLabel}
                    </GlassButton>
                  </div>
                  {person.bio && <p className="react-discovery-person__bio">{person.bio}</p>}
                  {person.website && <a className="react-discovery-person__website" href={person.website} target="_blank" rel="noreferrer noopener">{person.website}</a>}
                  {!!person.followers_count && <small className="react-discovery-person__followers">{labels.followers.replace('{count}', formatCount(person.followers_count))}</small>}
                </div>
              </article>
            )
          })}
        </div> : !error ? <PageState title={query ? labels.emptyPeopleFilter : labels.emptyPeople} /> : null}
      {error && <div className="react-discovery-feedback" role="alert"><span>{labels.error}</span><GlassButton size="md" material="tinted" onClick={() => void load(people.length === 0)}>{labels.retry}</GlassButton></div>}
      {hasMore && people.length > 0 && <div ref={sentinel} className="react-discovery-load-more"><GlassButton size="md" material="tinted" disabled={loadingMore} onClick={() => void load()}>{loadingMore ? labels.loading : labels.loadMore}</GlassButton></div>}
    </section>
  )
}

function TagDetail({ props }: { props: Props }) {
  const { labels } = props
  const [tag, setTag] = useState<Tag | null>(null)
  const [posts, setPosts] = useState<Post[]>([])
  const [sort, setSort] = useState<'popular' | 'latest'>('popular')
  const [view, setView] = useState<'grid' | 'list'>('grid')
  const [loading, setLoading] = useState(true)
  const [loadingMore, setLoadingMore] = useState(false)
  const [following, setFollowing] = useState(false)
  const [error, setError] = useState(false)
  const [missing, setMissing] = useState(false)
  const [hasMore, setHasMore] = useState(false)
  const page = useRef(0)
  const generation = useRef(0)
  const requestState = useRef({ loading: true, loadingMore: false, hasMore: false })
  usePostRemoval(setPosts)
  requestState.current = { loading, loadingMore, hasMore }

  const load = useCallback(async (reset = false) => {
    const current = requestState.current
    if (!reset && (current.loading || current.loadingMore || !current.hasMore)) return
    const token = ++generation.current
    if (reset) {
      setLoading(true)
      setPosts([])
      setTag(null)
      setMissing(false)
      page.current = 0
    } else setLoadingMore(true)
    setError(false)
    try {
      const [detail, result] = await Promise.all([
        reset ? colibriAPI().tags().getFrom(encodeURIComponent(props.slug)) : Promise.resolve(null),
        colibriAPI().tags().params({ sort, page: reset ? 1 : page.current + 1 }).getFrom(`${encodeURIComponent(props.slug)}/posts`),
      ])
      if (token !== generation.current) return
      if (detail) setTag(detail.data.data)
      const batch: Post[] = result.data.data || []
      setPosts(current => reset ? batch : [...current, ...batch.filter(post => !current.some(item => item.id === post.id))])
      page.current = reset ? 1 : page.current + 1
      setHasMore(Boolean(result.data.meta?.has_more))
    } catch (failure: any) {
      if (token === generation.current) {
        setMissing(failure?.response?.status === 404)
        setError(true)
      }
    } finally {
      if (token === generation.current) { setLoading(false); setLoadingMore(false) }
    }
  }, [props.slug, sort])

  useEffect(() => { void load(true); return () => { generation.current++ } }, [load])
  useEffect(() => {
    const remove = (id: number) => setPosts(items => items.filter(post => post.id !== id))
    const refresh = () => void load(true)
    colibriEventBus.on('timeline:post-deleted', remove)
    colibriEventBus.on('auth:login-succeeded', refresh)
    return () => {
      colibriEventBus.off('timeline:post-deleted', remove)
      colibriEventBus.off('auth:login-succeeded', refresh)
    }
  }, [load])

  const toggleFollow = async () => {
    if (!tag || following) return
    if (props.isGuest) { props.requestGate(props.fullPath); return }
    setFollowing(true)
    try {
      const request = colibriAPI().tags()
      const response = tag.is_following
        ? await request.delete(`${encodeURIComponent(tag.slug)}/follow`)
        : await request.sendTo(`${encodeURIComponent(tag.slug)}/follow`)
      setTag(response.data.data)
    } catch {
      setError(true)
    } finally { setFollowing(false) }
  }

  if (loading && !tag) return <section className="react-discovery-page"><div className="react-discovery-tag-skeleton" aria-label={labels.loading}><i /><span /><b /></div></section>
  if (missing) return <section className="react-discovery-page"><PageState title={labels.tagUnavailable} /></section>

  return (
    <section className="react-discovery-page react-discovery-tag">
      {tag && <>
        <header className="react-discovery-tag-header">
          <div className="react-discovery-tag-header__copy">
            <span className="react-discovery-eyebrow">{labels.allTags}</span>
            <h1><span>#</span>{tag.name}</h1>
            {tag.description && <p>{tag.description}</p>}
            <div className="react-discovery-tag-stats"><span>{labels.tagPosts.replace('{count}', String(tag.posts_count))}</span><i /> <span>{labels.tagFollowers.replace('{count}', String(tag.followers_count))}</span></div>
          </div>
          <GlassButton size="lg" material={tag.is_following ? 'clear' : 'tinted'} disabled={following} aria-pressed={tag.is_following} onClick={() => void toggleFollow()}>
            {following ? labels.loading : tag.is_following ? labels.tagFollowing : labels.tagFollow}
          </GlassButton>
        </header>
        <div className="react-discovery-subtoolbar">
          <FilterTabs value={sort} options={[{ value: 'popular', label: labels.popular }, { value: 'latest', label: labels.latest }]} label={labels.sort} onChange={value => setSort(value as 'popular' | 'latest')} />
          <FilterTabs value={view} options={[{ value: 'grid', label: labels.grid }, { value: 'list', label: labels.list }]} label={labels.view} onChange={value => setView(value as 'grid' | 'list')} />
        </div>
        {loading && !posts.length ? <div className="react-discovery-skeleton-grid" aria-label={labels.loading}>{Array.from({ length: 6 }, (_, index) => <i key={index} />)}</div>
          : posts.length && view === 'grid' ? <PostGrid posts={posts} view={view} navigate={props.navigate} locale={props.locale} labels={labels} />
            : posts.length ? <div className="react-discovery-tag-timeline">{posts.map(post => (
              <ProfilePostCard
                key={post.id}
                post={post as PostData}
                isGuest={props.isGuest}
                labels={props.postLabels}
                locale={props.locale}
                navigate={props.navigate}
                requestGate={() => props.requestGate(props.fullPath)}
                openLightbox={props.openLightbox}
                onDeleted={deleted => setPosts(current => current.filter(item => item.id !== deleted.id))}
              />
            ))}</div>
            : !error ? <PageState title={labels.tagEmpty} /> : null}
        {error && <div className="react-discovery-feedback" role="alert"><span>{labels.tagError}</span><GlassButton size="md" material="tinted" onClick={() => void load(posts.length === 0)}>{labels.retry}</GlassButton></div>}
        {hasMore && !error && <div className="react-discovery-load-more"><GlassButton size="md" material="tinted" disabled={loadingMore} onClick={() => void load()}>{loadingMore ? labels.loading : labels.loadMore}</GlassButton></div>}
      </>}
    </section>
  )
}

export default function DiscoveryPage(props: Props) {
  if (props.routeName === 'tag_show') return <TagDetail props={props} />
  const active = props.routeName === 'explore_people' ? 'explore_people' : 'explore_posts'
  return <>
    <nav className="react-discovery-navigation" aria-label={props.labels.explore}>
      <GlassTabs
        aria-label={props.labels.explore}
        value={active}
        onValueChange={value => props.navigate({ name: value })}
        options={[
          { value: 'explore_posts', label: props.labels.posts },
          { value: 'explore_people', label: props.labels.people },
        ]}
      />
      <button type="button" className="react-discovery-events-link" onClick={() => props.navigate({ name: 'events_index' })}>
        {props.labels.events}
        <Icon name="arrow" />
      </button>
    </nav>
    {active === 'explore_people' ? <People props={props} /> : <ExplorePosts props={props} />}
  </>
}
