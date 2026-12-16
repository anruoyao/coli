import { useEffect, useState } from 'react'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { colibriFollow } from '@/kernel/services/follows/index.js'

type FollowRelationship = {
  following?: boolean
  requested?: boolean
  [key: string]: unknown
}

type Recommendation = {
  id: number | string
  name?: string
  username: string
  avatar_url?: string
  verified?: boolean
  bio?: string
  caption?: string
  meta?: {
    relationship?: {
      follow?: FollowRelationship
    }
  }
}

type Tag = {
  id: number | string
  name: string
  slug: string
  posts_count?: number | string
}

type Ad = {
  id: number | string
  target_url: string
  preview_image_url: string
  title: string
  content: string
  cta_text: string
}

type Props = {
  authenticated: boolean
  recommendations: Recommendation[]
  ad: Ad | null
  showAd: boolean
  labels: {
    recommendations: string
    moreRecommendations: string
    trending: string
    loading: string
    emptyTags: string
    tagError: string
    retry: string
    ad: string
    follow: string
    following: string
    requested: string
  }
  navigate: (location: { name: string; params?: Record<string, string> }) => void
  requestGate: () => void
}

function PersonIcon() {
  return (
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" aria-hidden="true">
      <circle cx="12" cy="8" r="3.5" />
      <path d="M5 20a7 7 0 0 1 14 0" />
    </svg>
  )
}

function RecommendationList({ props }: { props: Props }) {
  const [relationships, setRelationships] = useState<Record<string, FollowRelationship>>({})
  const [pending, setPending] = useState<Record<string, boolean>>({})
  const relationshipSignature = JSON.stringify(props.recommendations.map(user => [
    user.id,
    user.meta?.relationship?.follow?.following,
    user.meta?.relationship?.follow?.requested,
  ]))

  useEffect(() => {
    setRelationships(Object.fromEntries(props.recommendations.map(user => [
      String(user.id),
      user.meta?.relationship?.follow || {},
    ])))
  }, [relationshipSignature])

  const follow = async (user: Recommendation) => {
    if (!props.authenticated) {
      props.requestGate()
      return
    }

    const key = String(user.id)
    if (pending[key]) return

    setPending(current => ({ ...current, [key]: true }))
    try {
      const response = await colibriFollow().user(Number(user.id)).follow()
      const relationship = response?.relationship?.follow
      if (relationship) {
        setRelationships(current => ({ ...current, [key]: relationship }))
      }
    } finally {
      setPending(current => ({ ...current, [key]: false }))
    }
  }

  if (!props.authenticated || props.recommendations.length === 0) return null

  return (
    <section className="react-context-section" aria-labelledby="react-context-recommendations">
      <h2 id="react-context-recommendations">{props.labels.recommendations}</h2>
      <div className="react-context-people">
        {props.recommendations.map(user => {
          const relationship = relationships[String(user.id)] || {}
          const label = relationship.following
            ? props.labels.following
            : relationship.requested
              ? props.labels.requested
              : props.labels.follow

          return (
            <article className="react-context-person" key={user.id}>
              <button
                className="react-context-person__identity"
                type="button"
                onClick={() => props.navigate({ name: 'profile_index', params: { id: user.username } })}
              >
                {user.avatar_url
                  ? <img src={user.avatar_url} alt="" loading="lazy" />
                  : <span className="react-context-person__avatar"><PersonIcon /></span>}
                <span className="react-context-person__copy">
                  <strong>{user.name || user.username}{user.verified && <span className="react-context-verified" aria-label="Verified">✓</span>}</strong>
                  <small>@{user.username}</small>
                </span>
              </button>
              <button
                className={`react-context-follow${relationship.following ? ' is-following' : ''}`}
                type="button"
                disabled={pending[String(user.id)] || relationship.requested}
                aria-pressed={Boolean(relationship.following)}
                onClick={() => void follow(user)}
              >
                {pending[String(user.id)] ? '…' : label}
              </button>
              {user.bio && <p className="react-context-person__bio">{user.bio}</p>}
            </article>
          )
        })}
      </div>
      <button
        type="button"
        className="react-context-more"
        onClick={() => props.navigate({ name: 'explore_people' })}
      >
        {props.labels.moreRecommendations}
        <span aria-hidden="true">↗</span>
      </button>
    </section>
  )
}

function TagRowsPlaceholder() {
  return (
    <div className="react-context-tags" aria-hidden="true">
      {Array.from({ length: 4 }, (_, index) => (
        <div className="react-context-tag react-context-tag-skeleton" key={index}>
          <span className="react-context-tag__symbol" />
          <span className="react-context-skeleton-line" />
        </div>
      ))}
    </div>
  )
}

export function DesktopContextRailPlaceholder({ signedIn }: { signedIn: boolean }) {
  return (
    <div className="react-context-rail" aria-hidden="true">
      {signedIn && (
        <div className="react-context-section">
          <span className="react-context-skeleton-line" />
          <div className="react-context-people">
            {Array.from({ length: 3 }, (_, index) => (
              <div className="react-context-person" key={index}>
                <div className="react-context-person__identity">
                  <span className="react-context-person__avatar" />
                  <span className="react-context-skeleton-line" />
                </div>
              </div>
            ))}
          </div>
        </div>
      )}
      <div className="react-context-section">
        <span className="react-context-skeleton-line" />
        <TagRowsPlaceholder />
      </div>
    </div>
  )
}

function TrendingTags({ props }: { props: Props }) {
  const [tags, setTags] = useState<Tag[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState(false)

  const load = async () => {
    setLoading(true)
    setError(false)
    try {
      const response = await colibriAPI().tags().getFrom('trending')
      setTags(response.data.data || [])
    } catch {
      setError(true)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    void load()
  }, [])

  return (
    <section className="react-context-section react-context-trending" aria-labelledby="react-context-trending">
      <h2 id="react-context-trending">{props.labels.trending}</h2>
      {loading ? (
        <div role="status" aria-label={props.labels.loading}><TagRowsPlaceholder /></div>
      ) : error ? (
        <div className="react-context-feedback" role="alert">
          <span>{props.labels.tagError}</span>
          <button type="button" onClick={() => void load()}>{props.labels.retry}</button>
        </div>
      ) : tags.length ? (
        <div className="react-context-tags">
          {tags.map(tag => (
            <button
              className="react-context-tag"
              key={tag.id}
              type="button"
              onClick={() => props.navigate({ name: 'tag_show', params: { slug: tag.slug } })}
            >
              <span className="react-context-tag__symbol" aria-hidden="true">#</span>
              <span className="react-context-tag__text">{tag.name}</span>
              <small>{tag.posts_count}</small>
            </button>
          ))}
        </div>
      ) : (
        <p className="react-context-empty">{props.labels.emptyTags}</p>
      )}
    </section>
  )
}

function AdCard({ ad, label }: { ad: Ad; label: string }) {
  return (
    <a className="react-context-ad" href={ad.target_url} target="_blank" rel="nofollow sponsored noopener noreferrer">
      <span className="react-context-ad__image">
        <img src={ad.preview_image_url} alt="" loading="lazy" />
        <span>{label} · 16+</span>
      </span>
      <span className="react-context-ad__copy">
        <strong>{ad.title}</strong>
        <span>{ad.content}</span>
        <span className="react-context-ad__cta">{ad.cta_text}</span>
      </span>
    </a>
  )
}

export default function DesktopContextRail(props: Props) {
  return (
    <aside className="react-context-rail" aria-label={props.labels.trending}>
      <RecommendationList props={props} />
      {props.showAd && props.ad && <AdCard ad={props.ad} label={props.labels.ad} />}
      <TrendingTags props={props} />
    </aside>
  )
}
