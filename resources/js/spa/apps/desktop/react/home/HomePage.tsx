import { useEffect, useRef, type ComponentProps } from 'react'
import { GlassTabs } from '@glass/glass-tabs'
import { HomeFeedSkeleton, HomeLayout, HomeStorySkeletons } from './HomeLoading'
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

type PostCardProps = ComponentProps<typeof PostCard>
type HomePost = PostCardProps['post']

type HomeLabels = {
  feed: string
  following: string
  forYou: string
  recommendationSource: string
  allSources: string
  followedTags: string
  stories: string
  newStory: string
  story: string
  composerPlaceholder: string
  uploadImages: string
  addToCollection: string
  emptyFeed: string
  emptyFeedCaption: string
  search: string
  newPost: string
  explore: string
  pinned: string
  newPosts: string
  loadError: string
  retry: string
  loading: string
  loadMore: string
  post: PostCardProps['labels']
}

export type HomePageProps = {
  isGuest: boolean
  user: null | { id: number | string; name?: string; username?: string; avatarUrl?: string }
  locale: string
  labels: HomeLabels
  activeTab: number
  recommendationSource: string
  current: FeedState
  activePosts: HomePost[]
  activeUpdates: HomePost[]
  globalPinnedPosts: HomePost[]
  feedError: boolean
  stories: Story[]
  storiesLoading: boolean
  navigate: PostCardProps['navigate']
  requestGate: () => void
  switchTab: (index: number) => void
  switchSource: (source: string) => void
  applyUpdate: () => void
  loadMorePosts: () => void
  retryFeed: () => void
  openEditor: (section?: string) => void
  createStory: () => void
  openLightbox: PostCardProps['openLightbox']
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
  return <section className="react-home-composer" aria-label={labels.newPost}>
    <Avatar src={user?.avatarUrl} name={user?.name} />
    <button type="button" className="react-home-composer__prompt" aria-haspopup="dialog" onClick={() => props.openEditor()}>
      {labels.composerPlaceholder}
    </button>
    <div className="react-home-composer__tools">
      <button type="button" aria-haspopup="dialog" aria-label={labels.uploadImages} title={labels.uploadImages} onClick={() => props.openEditor('image')}>
        <Icon name="image" />
      </button>
      <button type="button" aria-haspopup="dialog" aria-label={labels.addToCollection} title={labels.addToCollection} onClick={() => props.openEditor('collection')}>
        <Icon name="folder" />
      </button>
    </div>
  </section>
}

function Stories({ props }: { props: HomePageProps }) {
  const { labels, stories, storiesLoading, user } = props
  return <section className="react-home-stories" aria-label={labels.stories}>
    <div className="react-home-section-heading">
      <span>{labels.stories}</span>
    </div>
    <div className="react-home-stories__track">
      <button type="button" className="react-home-story" aria-haspopup="dialog" onClick={props.createStory}>
        <span className="react-home-story__avatar is-create">
          <Avatar src={user?.avatarUrl} name={user?.name} size="large" />
          <span className="react-home-story__plus">+</span>
        </span>
        <span className="react-home-story__caption">{labels.newStory}</span>
      </button>
      {storiesLoading && stories.length === 0 && <HomeStorySkeletons count={4} />}
      {stories.map(story => {
        const person = story.relations?.user || {}
        return <button key={story.story_uuid} type="button" className="react-home-story" onClick={() => props.navigate({ name: 'stories_index', params: { story_uuid: story.story_uuid } })}>
          <span className={`react-home-story__avatar${!story.is_seen && !story.is_owner ? ' is-unseen' : ''}`}>
            <Avatar src={person.avatar_url} name={person.name} size="large" />
          </span>
          <span className="react-home-story__caption">{person.name || labels.story}</span>
        </button>
      })}
    </div>
  </section>
}

function EmptyFeed({ props }: { props: HomePageProps }) {
  const { labels, isGuest } = props
  return <section className="react-home-state">
    <span className="react-home-state__icon"><Icon name="story" /></span>
    <h2>{labels.emptyFeed}</h2>
    <p>{labels.emptyFeedCaption}</p>
    <div className="react-home-state__actions">
      {isGuest ? (
        <button type="button" className="react-home-action is-primary" onClick={() => props.navigate({ name: 'search_index' })}>
          <Icon name="search" />{labels.search}
        </button>
      ) : (
        <>
          <button type="button" className="react-home-action is-primary" onClick={() => props.openEditor()}>{labels.newPost}</button>
          <button type="button" className="react-home-action" onClick={() => props.navigate({ name: 'explore_posts' })}>
            <Icon name="explore" />{labels.explore}
          </button>
        </>
      )}
    </div>
  </section>
}

export default function HomePage(props: HomePageProps) {
  const sentinel = useRef<HTMLDivElement>(null)
  const { labels, isGuest, activeTab, recommendationSource, current, feedError, activePosts, loadMorePosts } = props
  const canPage = !current.loading && !feedError && activePosts.length > 0 && current.hasMore
  const showPinned = !isGuest && props.globalPinnedPosts.length > 0

  useEffect(() => {
    const node = sentinel.current
    if (!node || !canPage || current.paging || typeof IntersectionObserver === 'undefined') return
    const observer = new IntersectionObserver(entries => {
      if (!entries.some(entry => entry.isIntersecting)) return
      observer.disconnect()
      loadMorePosts()
    }, { rootMargin: '620px 0px' })
    observer.observe(node)
    return () => observer.disconnect()
  }, [isGuest, activeTab, recommendationSource, canPage, current.paging, loadMorePosts])

  const renderPost = (post: HomePost) => (
    <PostCard
      key={post.hash_id}
      post={post}
      isGuest={isGuest}
      locale={props.locale}
      labels={labels.post}
      navigate={props.navigate}
      requestGate={props.requestGate}
      openLightbox={props.openLightbox}
      onDeleted={props.removePost}
    />
  )

  return (
    <HomeLayout
      title={labels.feed}
      tabs={!isGuest && <GlassTabs
        aria-label={labels.feed}
        value={String(activeTab)}
        onValueChange={value => props.switchTab(Number(value))}
        options={[
          { value: '0', label: labels.following },
          { value: '1', label: labels.forYou },
        ]}
        size="lg"
        className="react-home-tabs"
      />}
      composer={!isGuest && <Composer props={props} />}
      stories={!isGuest && <Stories props={props} />}
      sourceTabs={!isGuest && activeTab === 1 && <GlassTabs
        aria-label={labels.recommendationSource}
        value={recommendationSource}
        onValueChange={props.switchSource}
        options={[
          { value: '', label: labels.allSources },
          { value: 'tags', label: labels.followedTags },
        ]}
        size="md"
        className="react-home-source-tabs"
      />}
    >
      {current.loading ? <HomeFeedSkeleton label={labels.loading} /> : (
        <div className="react-home-feed">
          {showPinned && props.globalPinnedPosts.map((post, index) => (
            <div
              className={`react-home-pinned-post react-home-feed__post${!activePosts.length && index === props.globalPinnedPosts.length - 1 ? ' react-home-feed__post--last' : ''}`}
              key={`pin_${post.hash_id}`}
            >
              <span className="react-home-pinned"><Icon name="pin" />{labels.pinned}</span>
              {renderPost(post)}
            </div>
          ))}

          {props.activeUpdates.length > 0 && (
            <button type="button" className="react-home-action react-home-updates" onClick={props.applyUpdate}>
              <Icon name="refresh" />
              {labels.newPosts.replace('{count}', String(props.activeUpdates.length))}
            </button>
          )}

          {activePosts.map((post, index) => (
            <div
              className={`react-home-feed__post${index === activePosts.length - 1 ? ' react-home-feed__post--last' : ''}`}
              key={post.hash_id}
            >
              {renderPost(post)}
            </div>
          ))}

          {feedError && (
            <div className="react-home-feedback">
              <span role="alert">{labels.loadError}</span>
              <button type="button" className="react-home-action" onClick={props.retryFeed}>{labels.retry}</button>
            </div>
          )}

          {!activePosts.length && !feedError && !showPinned && <EmptyFeed props={props} />}

          {canPage && (
            <div className="react-home-load-more" ref={sentinel}>
              <button type="button" className="react-home-action" disabled={current.paging} onClick={loadMorePosts}>
                {current.paging ? <span className="react-home-loading-more" role="status">{labels.loading}</span> : labels.loadMore}
              </button>
            </div>
          )}
        </div>
      )}
    </HomeLayout>
  )
}
