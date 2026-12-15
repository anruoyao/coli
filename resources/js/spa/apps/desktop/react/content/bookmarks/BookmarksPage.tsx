import { useEffect, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import ProfilePostCard, { type PostData, type PostLabels } from '../profile/ProfilePostCard'

type RouteLocation = {
  name: string
  params?: Record<string, string | number>
}

type Props = {
  bookmarks: PostData[]
  locale: string
  labels: {
    title: string
    description: string
    posts: string
    loading: string
    error: string
    retry: string
    empty: string
    back: string
    postActions: string
    post: PostLabels
  }
  navigate: (destination: RouteLocation) => void
  requestGate: () => void
  openLightbox: (data: { albumName: string; date?: string; images: string[] }) => void
  load: () => Promise<unknown>
}

function Icon({ name }: { name: 'back' | 'bookmark' }) {
  const content = name === 'back'
    ? <><path d="m14.5 5-7 7 7 7" /><path d="M8 12h12" /></>
    : <path d="M6 4.5h12v16l-6-3.6-6 3.6v-16Z" />
  return (
    <svg className="react-bookmarks-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      {content}
    </svg>
  )
}

export default function BookmarksPage({
  bookmarks,
  locale,
  labels,
  navigate,
  requestGate,
  openLightbox,
  load,
}: Props) {
  const [loading, setLoading] = useState(true)
  const [failed, setFailed] = useState(false)
  const [items, setItems] = useState<PostData[]>(bookmarks)

  useEffect(() => {
    setItems(bookmarks)
  }, [bookmarks])

  useEffect(() => {
    let active = true
    setLoading(true)
    setFailed(false)
    void load().catch(() => {
      if (active) setFailed(true)
    }).finally(() => {
      if (active) setLoading(false)
    })
    return () => { active = false }
  }, [])

  const removeBookmark = (post: PostData, bookmarked: boolean) => {
    if (!bookmarked) {
      setItems(current => current.filter(item => item.id !== post.id))
    }
  }

  return (
    <section className="react-bookmarks-page">
      <header className="react-bookmarks-heading">
        <button type="button" className="react-bookmarks-back" aria-label={labels.back} onClick={() => navigate({ name: 'home_index' })}>
          <Icon name="back" />
        </button>
        <div className="react-bookmarks-heading__icon"><Icon name="bookmark" /></div>
        <div>
          <span className="react-bookmarks-eyebrow">{labels.posts}</span>
          <h1>{labels.title}</h1>
          <p>{labels.description}</p>
        </div>
      </header>

      {loading ? (
        <div className="react-bookmarks-list" role="status" aria-busy="true">
          <span className="react-bookmarks-skeleton" />
          <span className="react-bookmarks-skeleton" />
          <span className="react-bookmarks-skeleton" />
        </div>
      ) : failed ? (
        <div className="react-bookmarks-state" role="alert">
          <p>{labels.error}</p>
          <GlassButton size="md" material="tinted" onClick={() => {
            setLoading(true)
            setFailed(false)
            void load().catch(() => setFailed(true)).finally(() => setLoading(false))
          }}>{labels.retry}</GlassButton>
        </div>
      ) : !items.length ? (
        <div className="react-bookmarks-state">
          <div className="react-bookmarks-state__icon"><Icon name="bookmark" /></div>
          <p>{labels.empty}</p>
        </div>
      ) : (
        <div className="react-bookmarks-list">
          {items.map(post => (
            <ProfilePostCard
              key={post.id}
              post={post}
              isGuest={false}
              labels={labels.post}
              locale={locale}
              navigate={navigate}
              requestGate={requestGate}
              openLightbox={openLightbox}
              onBookmarkChanged={removeBookmark}
            />
          ))}
        </div>
      )}
    </section>
  )
}
