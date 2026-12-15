import { useEffect, useRef } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassTabs } from '@glass/glass-tabs'
import PostCard from './PostCard'

type FeedState = {
  loading: boolean
  paging: boolean
  hasMore: boolean
}

type Story = {
  story_uuid: string
  is_owner?: boolean
  is_seen?: boolean
  relations?: { user?: { name?: string; avatar_url?: string } }
}

export type HomePost = {
  id: number | string
  hash_id: string
  [key: string]: any
}

export type HomePageProps = {
  routeName: string
  routePath: string
  routeQuery: Record<string, any>
  isGuest: boolean
  user: null | { id: number | string; name?: string; username?: string; avatarUrl?: string }
  locale: string
  labels: Record<string, any>
  activeTab: number
  recommendationSource: string
  current: FeedState
  activePosts: HomePost[]
  activeUpdates: HomePost[]
  globalPinnedPosts: HomePost[]
  feedError: boolean
  stories: Story[]
  navigate: (to: any) => void
  requestGate: () => void
  switchTab: (index: number) => void
  switchSource: (source: string) => void
  applyUpdate: () => void
  loadMorePosts: () => void
  retryFeed: () => void
  openEditor: (section?: string) => void
  createStory: () => void
  openLightbox: (album: any) => void
  removePost: (post: HomePost) => void
}

function Icon({ name }: { name: 'image' | 'folder' | 'story' | 'pin' | 'refresh' | 'search' | 'explore' }) {
  const paths = {
    image: <><rect x="3" y="3" width="18" height="18" rx="3" /><circle cx="8.5" cy="8.5" r="1.5" /><path d="m21 15-5-5L5 21" /></>,
    folder: <><path d="M3 7.5a2 2 0 0 1 2-2h4.4l2 2H19a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" /><path d="M8 13h8" /></>,
    story: <><rect x="3" y="3" width="18" height="18" rx="9" /><path d="M12 7v5l3 2" /></>,
    pin: <><path d="m16 3 5 5-4 1-4 4-1 4-2-2-5 5-1-1 5-5-2-2 4-1 4-4z" /></>,
    refresh: <><path d="M20 11a8 8 0 0 0-14.6-4.5L4 8" /><path d="M4 4v4h4M4 13a8 8 0 0 0 14.6 4.5L20 16M20 20v-4h-4" /></>,
    search: <><circle cx="10.8" cy="10.8" r="6.8" /><path d="m16 16 5 5" /></>,
    explore: <><path d="m21 3-7.5 18-3.2-7.3L3 10.5 21 3Z" /><path d="m10.3 13.7 5.1-5.1" /></>,
  }

  return <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">{paths[name]}</svg>
}

function Avatar({ src, name, size = 'normal' }: { src?: string; name?: string; size?: 'normal' | 'large' }) {
  return <span className={`react-home-avatar react-home-avatar--${size}`}>
    {src ? <img src={src} alt="" loading="lazy" decoding="async" /> : <span>{name?.trim()?.[0] || '?'}</span>}
  </span>
}

function Composer({ props }: { props: HomePageProps }) {
  const { labels, user } = props
  return <section className="react-home-composer" aria-label={labels.feed}>
    <Avatar src={user?.avatarUrl} name={user?.name} />
    <button type="button" className="react-home-composer__prompt" onClick={() => props.openEditor()}>
      {labels.composerPlaceholder}
    </button>
    <div className="react-home-composer__tools">
      <button type="button" aria-label={labels.uploadImages} title={labels.uploadImages} onClick={() => props.openEditor('image')}>
        <Icon name="image" />
      </button>
      <button type="button" aria-label={labels.addToCollection} title={labels.addToCollection} onClick={() => props.openEditor('collection')}>
        <Icon name="folder" />
      </button>
    </div>
  </section>
}

function Stories({ props }: { props: HomePageProps }) {
  const { labels, stories, isGuest, user } = props
  if (isGuest) return null
  return <section className="react-home-stories" aria-label={labels.stories}>
    <button type="button" className="react-home-story" onClick={props.createStory}>
      <span className="react-home-story__avatar is-create">
        <Avatar src={user?.avatarUrl} name={user?.name} size="large" />
        <span className="react-home-story__plus">+</span>
      </span>
      <span>{labels.newStory}</span>
    </button>
    {stories.map(story => {
      const person = story.relations?.user || {}
      return <button key={story.story_uuid} type="button" className="react-home-story" onClick={() => props.navigate({ name: 'stories_index', params: { story_uuid: story.story_uuid } })}>
        <span className={`react-home-story__avatar${!story.is_seen && !story.is_owner ? ' is-unseen' : ''}`}>
          <Avatar src={person.avatar_url} name={person.name} size="large" />
        </span>
        <span>{person.name || labels.story}</span>
      </button>
    })}
  </section>
}

function EmptyFeed({ props }: { props: HomePageProps }) {
  const { labels, isGuest } = props
  return <section className="react-home-state">
    <span className="react-home-state__icon"><Icon name="story" /></span>
    <h2>{labels.emptyFeed}</h2>
    <p>{labels.emptyFeedCaption}</p>
    {isGuest ? <GlassButton size="md" material="tinted" onClick={() => props.navigate({ name: 'search_index' })}>
      <Icon name="search" />{labels.search}
    </GlassButton> : <div className="react-home-state__actions">
      <GlassButton size="md" material="tinted" onClick={() => props.openEditor()}>{labels.newPost}</GlassButton>
      <GlassButton size="md" material="tinted" onClick={() => props.navigate({ name: 'explore_posts' })}>
        <Icon name="explore" />{labels.explore}
      </GlassButton>
    </div>}
  </section>
}

function LoadingFeed({ label }: { label: string }) {
  return <div className="react-home-skeletons" role="status" aria-label={label} aria-busy="true">
    {Array.from({ length: 3 }, (_, index) => <article className="react-home-skeleton" key={index}>
      <span className="react-home-skeleton__avatar" />
      <span className="react-home-skeleton__line is-author" />
      <span className="react-home-skeleton__line is-copy" />
      {index === 0 && <span className="react-home-skeleton__media" />}
      <span className="react-home-skeleton__actions" />
    </article>)}
  </div>
}

export default function HomePage(props: HomePageProps) {
  const sentinel = useRef<HTMLDivElement>(null)
  const busyRef = useRef(false)
  const { labels } = props

  useEffect(() => {
    busyRef.current = props.current.loading || props.current.paging
  }, [props.current.loading, props.current.paging])

  useEffect(() => {
    const node = sentinel.current
    if (!node || !props.current.hasMore || props.feedError || typeof IntersectionObserver === 'undefined') return
    const observer = new IntersectionObserver(entries => {
      if (!entries.some(entry => entry.isIntersecting) || busyRef.current) return
      busyRef.current = true
      props.loadMorePosts()
    }, { rootMargin: '620px 0px' })
    observer.observe(node)
    return () => observer.disconnect()
  }, [props.current.hasMore, props.feedError, props.loadMorePosts])

  const followingLabel = labels.following
  const recommendedLabel = labels.forYou

  return <main className="react-home-page">
    <header className="react-home-header">
      <div>
        <span className="react-home-eyebrow">{labels.homeEyebrow}</span>
        <h1>{labels.feed}</h1>
      </div>
      {!props.isGuest && <GlassTabs
        aria-label={labels.feed}
        value={String(props.activeTab)}
        onValueChange={value => props.switchTab(Number(value))}
        options={[
          { value: '0', label: followingLabel },
          { value: '1', label: recommendedLabel },
        ]}
        size="lg"
        className="react-home-tabs"
      />}
    </header>

    {!props.isGuest && <Composer props={props} />}
    <Stories props={props} />

    {!props.isGuest && props.activeTab === 1 && <div className="react-home-source-tabs-wrap">
      <GlassTabs
        aria-label={labels.recommendationSource}
        value={props.recommendationSource}
        onValueChange={props.switchSource}
        options={[
          { value: '', label: labels.allSources },
          { value: 'tags', label: labels.followedTags },
        ]}
        size="md"
        className="react-home-source-tabs"
      />
    </div>}

    {props.current.loading ? <LoadingFeed label={labels.loading} /> : <>
      {!props.isGuest && props.globalPinnedPosts.map(post => <article className="react-home-post-wrap" key={`pin_${post.hash_id}`}>
        <div className="react-home-pinned"><Icon name="pin" />{labels.pinned}</div>
        <PostCard
          post={post}
          isGuest={props.isGuest}
          locale={props.locale}
          labels={labels.post}
          navigate={props.navigate}
          requestGate={props.requestGate}
          openLightbox={props.openLightbox}
          onDeleted={() => props.removePost(post)}
        />
      </article>)}

      {props.activeUpdates.length > 0 && <button type="button" className="react-home-updates" onClick={props.applyUpdate}>
        <Icon name="refresh" />
        <span>{labels.newPosts.replace('{count}', String(props.activeUpdates.length))}</span>
      </button>}

      {props.activePosts.map(post => <div className="react-home-post-wrap" key={post.hash_id}>
        <PostCard
          post={post}
          isGuest={props.isGuest}
          locale={props.locale}
          labels={labels.post}
          navigate={props.navigate}
          requestGate={props.requestGate}
          openLightbox={props.openLightbox}
          onDeleted={() => props.removePost(post)}
        />
      </div>)}

      {props.feedError && <div className="react-home-feedback" role="alert">
        <span>{labels.loadError}</span>
        <GlassButton size="md" material="tinted" disabled={props.current.paging} onClick={props.retryFeed}>{labels.retry}</GlassButton>
      </div>}

      {!props.activePosts.length && !props.feedError && (!props.globalPinnedPosts.length || props.isGuest)
        ? <EmptyFeed props={props} />
        : null}

      {props.activePosts.length > 0 && props.current.hasMore && <div className="react-home-load-more">
        <div ref={sentinel} aria-hidden="true" />
        {props.current.paging
          ? <span className="react-home-loading-more" role="status">{labels.loading}</span>
          : <GlassButton size="md" material="tinted" onClick={props.loadMorePosts}>{labels.loadMore}</GlassButton>}
      </div>}
    </>}
  </main>
}
