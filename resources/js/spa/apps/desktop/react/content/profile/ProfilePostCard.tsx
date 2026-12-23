import { useCallback, useEffect, useMemo, useRef, useState, type CSSProperties, type FormEvent } from 'react'
import { colibriEventBus } from '@/kernel/events/bus/index.js'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { colibriTranslator } from '@/kernel/services/translator/index.js'
import { mdInlineRenderer } from '@/kernel/helpers/md/index.js'
import { smileysAndEmotionEmojis } from '@/assets/emojis/apple/categories/smileys-and-emotions.js'
import { Icon as OpenSourceIcon } from '@/kernel/creator-studio/icons'
import { confirmAction } from '@D/react/confirmation/confirm-action'
import PostMoreMenu, { type PostMenuAction } from '../../home/PostMoreMenu'

const LIKE_ID = '2764-fe0f'

export type PostData = {
  id: number | string
  hash_id: string
  content?: string
  type?: string
  content_rating?: string
  ai_generated?: boolean
  is_sensitive?: boolean
  license?: string | null
  license_label?: string | null
  license_description?: string | null
  shot_metadata?: Record<string, unknown> | null
  collections?: Array<{ id: number | string; title: string; slug: string }>
  is_ad?: boolean
  ad?: { cta_text?: string; target_url?: string }
  views_count?: { raw?: number; formatted?: string | number }
  comments_count?: { raw?: number; formatted?: string | number }
  date?: { iso?: string; time_ago?: string }
  relations?: {
    user?: {
      id?: number | string
      name?: string
      username?: string
      caption?: string
      avatar_url?: string
      verified?: boolean
    }
    tags?: Array<Record<string, unknown>>
    reactions?: Array<{
      unified_id?: string
      has_reacted?: boolean
      total?: number
      image_url?: string
      native_symbol?: string
    }>
    comments?: Array<{ id: number | string; user?: { avatar_url?: string } }>
    media?: MediaItem[]
    poll?: {
      id?: number | string
      choices?: Array<{ label?: string; text?: string; choice_text?: string; votes?: number; percentage?: number; has_voted_choice?: boolean }>
      votes?: number | Array<{ user_id?: number | string; choice_id?: number }>
      voter_users?: Array<{ id?: number | string; avatar_url?: string; name?: string }>
      has_voted?: boolean
      is_expired?: boolean
      is_anonymous?: boolean
    }
    quoted_post?: PostData
    link_snapshot?: {
      url?: string
      title?: string
      description?: string
      metadata?: { image?: string; image_url?: string }
    }
  }
  meta?: {
    profile_pinned?: boolean
    permissions?: {
      can_pin?: boolean
      can_report?: boolean
      can_delete?: boolean
      can_like?: boolean
      can_comment?: boolean
    }
    activity?: { bookmarked?: boolean }
    is_translatable?: boolean
    is_quoting?: boolean
    age_locked?: boolean
    age_gate_url?: string
    blurred_preview?: string
    ai_generated?: boolean
    ai_badge_visible?: boolean
    content_rating?: string
    is_sensitive?: boolean
  }
}

type MediaItem = {
  id?: number | string
  source_url?: string | null
  thumbnail_url?: string | null
  type?: string
  extension?: string
  metadata?: { is_portrait?: boolean; duration?: number; width?: number; height?: number }
}

export type PostLabels = {
  postActions: string
  viewMedia: string
  like: string
  comments: string
  showAllComments: string
  leaveComment: string
  translate: string
  translating: string
  translatedFrom: (language: string) => string
  showUntranslated: string
  bookmark: string
  unbookmark: string
  openPost: string
  quote: string
  mention: (name: string) => string
  addToCollection: string
  share: string
  copyLink: string
  copyText: string
  report: string
  delete: string
  deleteTitle: string
  deleteDescription: string
  pin: string
  unpin: string
  mediaUnavailable: string
  ageGate: string
  collectionAdded: string
  collectionLoadFailed: string
  collectionNoItems: string
  newCollection: string
  newCollectionPlaceholder: string
  createAndAdd: string
  cancel: string
  save: string
  views: (count: string | number) => string
  contentRating: (rating: string) => string
  aiGenerated: string
  linkPreview: string
  document: string
  addReaction?: string
  sensitiveTitle?: string
  sensitiveDescription?: string
  revealSensitive?: string
  publicPoll?: string
  votes?: (count: number) => string
  activePoll?: string
  finalResults?: string
}

type RouteLocation = {
  name: string
  params?: Record<string, string | number>
  query?: Record<string, string | number | undefined>
}

type ProfilePostCardProps = {
  post: PostData
  isGuest: boolean
  isPinned?: boolean
  labels: PostLabels
  locale: string
  navigate: (destination: RouteLocation) => void
  requestGate: () => void
  openLightbox: (data: { albumName: string; date?: string; images: string[] }) => void
  onDeleted?: (post: PostData) => void
  onBookmarkChanged?: (post: PostData, bookmarked: boolean) => void
}

function notify(kind: 'success' | 'error', message: string) {
  const target = globalThis as typeof globalThis & {
    toastSuccess?: (value: string) => void
    toastError?: (value: string) => void
  }
  if (kind === 'success') target.toastSuccess?.(message)
  else target.toastError?.(message)
}

function Icon({
  name,
  filled = false,
}: {
  name: 'heart' | 'bookmark' | 'message' | 'share' | 'more' | 'pin' | 'arrow' | 'copy' | 'trash' | 'translate' | 'folder' | 'smile'
  filled?: boolean
}) {
  const paths = {
    heart: <path d="M20.8 8.9c0 5.2-8.8 10.1-8.8 10.1S3.2 14.1 3.2 8.9A4.7 4.7 0 0 1 12 6.5a4.7 4.7 0 0 1 8.8 2.4Z" />,
    bookmark: <path d="M6 4.5h12v16l-6-3.6-6 3.6v-16Z" />,
    message: <path d="M20 11.5a7.5 7.5 0 0 1-8 7.5 8.8 8.8 0 0 1-3.2-.6L4 20l1.3-3.7A7.1 7.1 0 0 1 4 11.5 7.5 7.5 0 0 1 12 4a7.5 7.5 0 0 1 8 7.5Z" />,
    share: <><path d="M12 16V4" /><path d="m7 9 5-5 5 5" /><path d="M5 13v5.5A1.5 1.5 0 0 0 6.5 20h11a1.5 1.5 0 0 0 1.5-1.5V13" /></>,
    more: <><circle cx="5" cy="12" r="1" /><circle cx="12" cy="12" r="1" /><circle cx="19" cy="12" r="1" /></>,
    pin: <path d="m15.5 4 4.5 4.5-2.6 1.1-3.5 3.5.4 3.1-1.8 1.8-3.4-3.4-3.5 3.5-.8-.8 3.5-3.5-3.4-3.4 1.8-1.8 3.1.4 3.5-3.5L14.5 6 15.5 4Z" />,
    arrow: <><path d="M5 12h13" /><path d="m13 6 6 6-6 6" /></>,
    copy: <><rect x="8" y="8" width="11" height="12" rx="2" /><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h2" /></>,
    trash: <><path d="M4 7h16" /><path d="M10 11v5M14 11v5" /><path d="m6 7 1 13h10l1-13M9 7V4h6v3" /></>,
    translate: <><path d="M4 5h8M8 3v2a9 9 0 0 1-4 7" /><path d="M5 9c1.1 1.2 2.5 2.3 4 3" /><path d="m14 10 4 10M12.5 16h7" /></>,
    folder: <><path d="M3.5 7.5h6l1.5 2h9.5v8.2a2.3 2.3 0 0 1-2.3 2.3H5.8a2.3 2.3 0 0 1-2.3-2.3V7.5Z" /><path d="M3.5 7.5V6.3A1.8 1.8 0 0 1 5.3 4.5h4l1.6 2h5.8" /></>,
    smile: <><circle cx="12" cy="12" r="9" /><path d="M8 14s1.5 2 4 2 4-2 4-2" /><path d="M9 9h.01M15 9h.01" /></>,
  }
  return (
    <svg className="react-profile-icon" viewBox="0 0 24 24" fill={filled ? 'currentColor' : 'none'} stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      {paths[name]}
    </svg>
  )
}

function mediaSource(media: MediaItem) {
  return media.source_url || media.thumbnail_url || ''
}

function previewRatio(width?: number, height?: number) {
  const ratio = Number(width) / Number(height)
  return ratio > 0 && Number.isFinite(ratio) ? ratio : undefined
}

type ImageState = 'loading' | 'loaded' | 'error'

function PostImageButton({ source, labels, onOpen, onDimensions }: {
  source: string
  labels: Pick<PostLabels, 'viewMedia' | 'mediaUnavailable'>
  onOpen: () => void
  onDimensions?: (source: string, width: number, height: number) => void
}) {
  const [state, setState] = useState<ImageState>(source ? 'loading' : 'error')
  const reportDimensions = useCallback((image: HTMLImageElement) => {
    onDimensions?.(source, image.naturalWidth, image.naturalHeight)
  }, [onDimensions, source])
  const imageRef = useCallback((node: HTMLImageElement | null) => {
    // An already-complete cached image can be shown immediately without replaying the fade.
    if (state === 'loading' && node?.complete && node.naturalWidth > 0) {
      setState('loaded')
      reportDimensions(node)
    }
  }, [reportDimensions, state])
  return (
    <button type="button" className={`react-profile-post__image-button is-${state}`}
      aria-label={state === 'error' ? labels.mediaUnavailable : labels.viewMedia} aria-busy={state === 'loading' || undefined}
      disabled={state === 'error'} onClick={onOpen}>
      {state === 'loading' && <span className="react-profile-post__image-placeholder" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round">
          <rect x="3" y="4" width="18" height="16" rx="3" /><circle cx="8.5" cy="9" r="1" />
          <path d="m4 16 4-4 3 3 4-5 5 6" />
        </svg>
      </span>}
      {state !== 'error' && <img className="react-profile-post__image" src={source} alt="" loading="lazy" decoding="async"
        ref={imageRef}
        onLoad={event => {
          setState('loaded')
          reportDimensions(event.currentTarget)
        }}
        onError={() => setState('error')} />}
      {state === 'error' && <span className="react-profile-post__media-fallback">{labels.mediaUnavailable}</span>}
    </button>
  )
}

function isSensitivePost(post?: PostData | null) {
  return Boolean(
    post?.content_rating === 'sensitive'
    || post?.is_sensitive
    || post?.meta?.is_sensitive
    || post?.meta?.content_rating === 'sensitive',
  )
}

function MediaContent({
  post,
  labels,
  openLightbox,
  covered,
  onRevealSensitive,
}: {
  post: PostData
  labels: PostLabels
  openLightbox: ProfilePostCardProps['openLightbox']
  covered: boolean
  onRevealSensitive: () => void
}) {
  const gallery = useRef<HTMLDivElement>(null)
  const media = post.relations?.media || []
  const images = media.filter(item => item.type === 'image' || item.type === 'gif' || post.type === 'image' || post.type === 'gif')
  const single = images.length === 1 ? images[0] : undefined
  const singleSource = single ? mediaSource(single) : ''
  const [measuredRatios, setMeasuredRatios] = useState<ReadonlyMap<string, number>>(() => new Map())
  const reportImageDimensions = useCallback((source: string, width: number, height: number) => {
    const ratio = previewRatio(width, height)
    if (!ratio) return
    setMeasuredRatios(current => {
      const previous = current.get(source)
      if (previous === ratio) return current
      return new Map(current).set(source, ratio)
    })
  }, [])
  const measuredRatio = singleSource ? measuredRatios.get(singleSource) : undefined
  const ratio = previewRatio(single?.metadata?.width, single?.metadata?.height)
    ?? measuredRatio
    ?? (single?.metadata?.is_portrait ? 9 / 16 : undefined)
  const galleryStyle = (single
    ? { '--post-media-ratio': ratio }
    : { '--post-media-rows': Math.ceil(images.length / 2) }) as CSSProperties

  if (post.meta?.age_locked) {
    return (
      <a className="react-profile-post__age-gate" href={post.meta.age_gate_url || '#'}>
        {post.meta.blurred_preview && <img src={post.meta.blurred_preview} alt="" />}
        <span>{labels.ageGate}</span>
      </a>
    )
  }
  if (!media.length) return null

  const cover = covered && <SensitiveMediaCover labels={labels} onReveal={onRevealSensitive} />

  if (post.type === 'video' || media.some(item => item.type === 'video')) {
    const item = media[0]
    return (
      <div className="react-profile-post__media-wrap" data-portrait={item.metadata?.is_portrait || undefined}>
        <div className="react-profile-post__media" inert={covered} aria-hidden={covered || undefined}>
          <video controls={!covered} preload="metadata" poster={item.thumbnail_url || undefined}>
            <source src={item.source_url || undefined} />
          </video>
        </div>
        {cover}
      </div>
    )
  }
  if (post.type === 'audio' || media.some(item => item.type === 'audio')) {
    return (
      <div className="react-profile-post__media-wrap">
        <div className="react-profile-post__media react-profile-post__media--audio" inert={covered} aria-hidden={covered || undefined}>
          <span className="react-profile-post__media-symbol" aria-hidden="true">♫</span>
          <audio controls={!covered} preload="metadata" src={media[0].source_url || undefined} />
        </div>
        {cover}
      </div>
    )
  }
  if (post.type === 'document' || media.some(item => item.type === 'document')) {
    const item = media[0]
    return (
      <div className="react-profile-post__media-wrap">
        <a className="react-profile-post__document" href={item.source_url || '#'} target="_blank" rel="noreferrer"
          inert={covered} aria-hidden={covered || undefined}>
          <span className="react-profile-post__media-symbol" aria-hidden="true">▤</span>
          <span>{item.extension?.toUpperCase() || labels.document}</span>
          <Icon name="arrow" />
        </a>
        {cover}
      </div>
    )
  }

  if (!images.length) return null
  const galleryClass = single ? 'react-profile-post__gallery' : 'react-profile-post__gallery is-multi'

  const onOpenImages = () => {
    // Only the displayed image elements belong in the lightbox; failed tiles have none.
    const nodes = gallery.current?.querySelectorAll<HTMLImageElement>('.react-profile-post__image')
    const sources = Array.from(nodes ?? [], image => image.getAttribute('src') || '').filter(Boolean)
    if (sources.length) openLightbox({ albumName: post.relations?.user?.name || '', date: post.date?.iso, images: sources })
  }

  return (
    <div className="react-profile-post__gallery-wrap" style={galleryStyle}>
      <div ref={gallery} className={galleryClass} inert={covered} aria-hidden={covered || undefined}>
        {images.map((item, index) => {
          const source = mediaSource(item)
          return (
            <div className="react-profile-post__image-cell" key={item.id == null ? `index:${index}` : `id:${item.id}`}>
              <PostImageButton key={source} source={source} labels={labels} onOpen={onOpenImages}
                onDimensions={reportImageDimensions} />
            </div>
          )
        })}
      </div>
      {cover}
    </div>
  )
}

function SensitiveMediaCover({ labels, onReveal }: { labels: PostLabels; onReveal: () => void }) {
  return (
    <button type="button" className="react-profile-post__sensitive-cover" onClick={onReveal}>
      <strong>{labels.sensitiveTitle || 'Sensitive content'}</strong>
      <span>{labels.sensitiveDescription || 'This publication may contain sensitive content.'}</span>
      <span className="react-profile-post__sensitive-cover-action">{labels.revealSensitive || 'Click to view'}</span>
    </button>
  )
}

function PostInfo({ post, labels, locale }: { post: PostData; labels: PostLabels; locale: string }) {
  const metadata = post.shot_metadata || {}
  const metadataItems = [
    ['camera', locale.startsWith('zh') ? '相机' : 'Camera'],
    ['lens', locale.startsWith('zh') ? '镜头' : 'Lens'],
    ['iso', 'ISO'],
    ['aperture', locale.startsWith('zh') ? '光圈' : 'Aperture'],
    ['shutter', locale.startsWith('zh') ? '快门速度' : 'Shutter'],
    ['focal_length', locale.startsWith('zh') ? '焦距' : 'Focal length'],
    ['location', locale.startsWith('zh') ? '拍摄地点' : 'Location'],
  ] as const
  const hasMetadata = metadataItems.some(([key]) => Boolean(metadata[key]))
  if (!post.license && !hasMetadata) return null

  return (
    <div className="react-profile-post__info">
      {post.license && (
        <div className="react-profile-post__license">
          <span>{post.license_label || post.license}</span>
          {post.license_description && <small>{post.license_description}</small>}
        </div>
      )}
      {hasMetadata && (
        <details>
          <summary>{locale.startsWith('zh') ? '拍摄信息' : 'Shooting information'}</summary>
          <dl>
            {metadataItems.map(([key, label]) => metadata[key] ? (
              <div key={key}>
                <dt>{label}</dt>
                <dd>{String(metadata[key])}</dd>
              </div>
            ) : null)}
          </dl>
        </details>
      )}
    </div>
  )
}

function PollContent({ poll, isGuest, requestGate, onUpdate, labels }: {
  poll: NonNullable<PostData['relations']>['poll']
  isGuest: boolean
  requestGate: () => void
  onUpdate: (poll: NonNullable<PostData['relations']>['poll']) => void
  labels: PostLabels
}) {
  const [busy, setBusy] = useState(false)
  const busyRef = useRef(false)
  const [error, setError] = useState('')
  if (!poll) return null
  const totalVotes = typeof poll.votes === 'number'
    ? poll.votes
    : Array.isArray(poll.votes)
      ? poll.votes.length
      : (poll.choices || []).reduce((total, choice) => total + (choice.votes || 0), 0)
  const vote = async (index: number) => {
    if (isGuest) {
      requestGate()
      return
    }
    if (busyRef.current || poll.has_voted || poll.is_expired) return
    busyRef.current = true
    setBusy(true)
    setError('')
    try {
      const response = await colibriAPI().userTimeline().with({ poll_id: poll.id, choice_id: index }).sendTo('post/poll/vote')
      onUpdate(response.data.data)
    } catch (requestError: any) {
      setError(requestError?.response?.data?.message || 'Unable to submit your vote.')
    } finally {
      busyRef.current = false
      setBusy(false)
    }
  }
  return (
    <div className="react-profile-post__poll">
      {!poll.is_anonymous && <span className="react-profile-post__poll-label">{labels.publicPoll || 'Public poll'}</span>}
      {poll.choices?.map((choice, index) => (
        <button type="button" className="react-profile-post__poll-choice" key={`${choice.label || choice.text}-${index}`}
          disabled={!isGuest && (busy || poll.has_voted || poll.is_expired)} onClick={() => void vote(index)}>
          <span className="react-profile-post__poll-progress" style={{ width: `${Math.max(0, Math.min(100, choice.percentage || 0))}%` }} />
          <span className="react-profile-post__poll-copy">
            <span>{choice.has_voted_choice ? '✓ ' : ''}{choice.choice_text || choice.label || choice.text}</span>
            <strong>{choice.percentage || 0}%</strong>
          </span>
        </button>
      ))}
      <small>
        {(labels.votes || (count => `${count} votes`))(totalVotes)}
        {' · '}
        {poll.is_expired ? labels.finalResults || 'Final results' : labels.activePoll || 'Active poll'}
      </small>
      {!poll.is_anonymous && poll.voter_users?.length ? (
        <div className="react-profile-post__poll-voters" aria-label={(labels.votes || (count => `${count} votes`))(totalVotes)}>
          {poll.voter_users.slice(0, 7).map((voter, index) => (
            <span key={voter.id ?? index} title={voter.name || undefined}>
              {voter.avatar_url ? <img src={voter.avatar_url} alt="" loading="lazy" /> : null}
            </span>
          ))}
        </div>
      ) : null}
      {error && <p className="react-profile-post__poll-error" role="alert">{error}</p>}
    </div>
  )
}

function ReactionPicker({
  labels,
  onSelect,
  onClose,
}: {
  labels: PostLabels
  onSelect: (unifiedId: string) => void
  onClose: () => void
}) {
  const emojiBase = (globalThis as any).embedder?.('links.assets.emoji') || ''
  return (
    <div className="react-profile-post__reaction-picker" role="group" aria-label={labels.addReaction || labels.postActions}
      onKeyDown={event => { if (event.key === 'Escape') onClose() }}>
      {smileysAndEmotionEmojis.emojis.slice(0, 45).map((emoji, index) => (
        <button
          key={emoji.unified}
          type="button"
          autoFocus={index === 0}
          title={emoji.short_name}
          onClick={() => onSelect(emoji.unified.toLowerCase())}
        >
          <img src={`${emojiBase}/${emoji.image}`} alt={emoji.short_name} loading="lazy" />
        </button>
      ))}
      <button type="button" onClick={onClose}>{labels.cancel}</button>
    </div>
  )
}

function ReactionList({
  reactions,
  disabled,
  onSelect,
}: {
  reactions: NonNullable<PostData['relations']>['reactions']
  disabled: boolean
  onSelect: (unifiedId: string) => void
}) {
  if (!reactions?.length) return null
  return (
    <div className="react-profile-post__reaction-list">
      {reactions.map(reaction => (
        <button
          key={reaction.unified_id}
          type="button"
          className={reaction.has_reacted ? 'is-active' : undefined}
          aria-label={`${reaction.native_symbol || reaction.unified_id} ${reaction.total || 0}`}
          aria-pressed={Boolean(reaction.has_reacted)}
          disabled={disabled}
          onClick={() => reaction.unified_id && onSelect(reaction.unified_id)}
        >
          {reaction.image_url
            ? <img src={reaction.image_url} alt="" loading="lazy" />
            : <span>{reaction.native_symbol || '♥'}</span>}
          <span>{reaction.total || 0}</span>
        </button>
      ))}
    </div>
  )
}

function CollectionDialog({
  post,
  labels,
  close,
}: {
  post: PostData
  labels: PostLabels
  close: () => void
}) {
  const [collections, setCollections] = useState<Array<any>>([])
  const [loading, setLoading] = useState(true)
  const [savingSlug, setSavingSlug] = useState('')
  const [creating, setCreating] = useState(false)
  const [title, setTitle] = useState('')
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true
    setLoading(true)
    colibriAPI().collections().params({ page: 1, per_page: 100 }).getFrom('').then(response => {
      if (active) setCollections(response.data.data || [])
    }).catch(() => {
      if (active) setError(labels.collectionLoadFailed)
    }).finally(() => {
      if (active) setLoading(false)
    })
    return () => { active = false }
  }, [])

  const addTo = async (collection: any) => {
    setSavingSlug(collection.slug)
    setError('')
    try {
      await colibriAPI().collections().sendTo(`${encodeURIComponent(collection.slug)}/posts/${post.id}`)
      notify('success', labels.collectionAdded)
      close()
    } catch (requestError: any) {
      setError(requestError?.response?.data?.message || labels.collectionLoadFailed)
    } finally {
      setSavingSlug('')
    }
  }

  const createAndAdd = async (event: FormEvent) => {
    event.preventDefault()
    const value = title.trim()
    if (!value) return
    setSavingSlug('__new__')
    setError('')
    try {
      const response = await colibriAPI().collections().with({ title: value, visibility: 'private' }).sendTo('')
      await addTo(response.data.data)
    } catch (requestError: any) {
      setError(requestError?.response?.data?.message || labels.collectionLoadFailed)
      setSavingSlug('')
    }
  }

  return (
    <div className="react-profile-dialog__scrim" role="presentation" onMouseDown={event => { if (event.target === event.currentTarget) close() }}>
      <section className="react-profile-dialog" role="dialog" aria-modal="true" aria-labelledby="react-collection-dialog-title">
        <header>
          <h2 id="react-collection-dialog-title">{labels.addToCollection}</h2>
          <button type="button" aria-label={labels.cancel} onClick={close}>×</button>
        </header>
        {loading ? (
          <div className="react-profile-dialog__loading" role="status">{labels.translating}</div>
        ) : collections.length ? (
          <div className="react-profile-dialog__collection-list">
            {collections.map(collection => (
              <button type="button" key={collection.id} disabled={Boolean(savingSlug)} onClick={() => void addTo(collection)}>
                {collection.cover?.thumbnail_url || collection.cover?.source_url
                  ? <img src={collection.cover.thumbnail_url || collection.cover.source_url} alt="" />
                  : <Icon name="folder" />}
                <span>
                  <strong>{collection.title}</strong>
                  <small>{collection.posts_count || 0}</small>
                </span>
                {savingSlug === collection.slug ? <span className="react-profile-spinner" /> : <span aria-hidden="true">＋</span>}
              </button>
            ))}
          </div>
        ) : !creating ? (
          <p className="react-profile-dialog__empty">{labels.collectionNoItems}</p>
        ) : null}
        {creating && (
          <form className="react-profile-dialog__create" onSubmit={createAndAdd}>
            <input
              autoFocus
              value={title}
              maxLength={255}
              placeholder={labels.newCollectionPlaceholder}
              onChange={event => setTitle(event.target.value)}
            />
            <div>
              <button type="button" onClick={() => setCreating(false)}>{labels.cancel}</button>
              <button type="submit" disabled={!title.trim() || Boolean(savingSlug)}>{savingSlug === '__new__' ? labels.translating : labels.createAndAdd}</button>
            </div>
          </form>
        )}
        {error && <p className="react-profile-dialog__error" role="alert">{error}</p>}
        {!creating && (
          <button type="button" className="react-profile-dialog__new" onClick={() => setCreating(true)}>
            <Icon name="folder" /> {labels.newCollection}
          </button>
        )}
      </section>
    </div>
  )
}

export default function ProfilePostCard({
  post,
  isGuest,
  isPinned = false,
  labels,
  locale,
  navigate,
  requestGate,
  openLightbox,
  onDeleted,
  onBookmarkChanged,
}: ProfilePostCardProps) {
  const [translated, setTranslated] = useState('')
  const [sourceLanguage, setSourceLanguage] = useState('')
  const [translating, setTranslating] = useState(false)
  const [reactionBusy, setReactionBusy] = useState(false)
  const [bookmarkBusy, setBookmarkBusy] = useState(false)
  const [pinBusy, setPinBusy] = useState(false)
  const [bookmarked, setBookmarked] = useState(Boolean(post.meta?.activity?.bookmarked))
  const [pinned, setPinned] = useState(Boolean(isPinned || post.meta?.profile_pinned))
  const [collectionOpen, setCollectionOpen] = useState(false)
  const [shareOpen, setShareOpen] = useState(false)
  const [reactionPickerOpen, setReactionPickerOpen] = useState(false)
  const [sensitiveRevealed, setSensitiveRevealed] = useState(false)
  const [reactions, setReactions] = useState(post.relations?.reactions || [])
  const [poll, setPoll] = useState(post.relations?.poll)
  const reactionBusyRef = useRef(false)
  const bookmarkBusyRef = useRef(false)
  const pinBusyRef = useRef(false)
  const deletePending = useRef(false)
  const likeButton = useRef<HTMLButtonElement>(null)
  const menu = useRef<HTMLDivElement>(null)
  const author = post.relations?.user
  const like = reactions.find(item => item.unified_id?.toLowerCase() === LIKE_ID)
  const otherReactions = reactions.filter(item => item.unified_id && item.unified_id.toLowerCase() !== LIKE_ID)
  const canReact = isGuest || post.meta?.permissions?.can_like !== false
  const ageLocked = Boolean(post.meta?.age_locked)
  const sensitive = isSensitivePost(post)
  const contentAvailable = !ageLocked
  const displayContent = contentAvailable ? translated || post.content || '' : ''
  const postLink = `${window.location.origin}/publication/${post.hash_id}`
  const postHtml = useMemo(() => mdInlineRenderer(displayContent, { tags: post.relations?.tags || [] }), [displayContent, post.relations?.tags])

  useEffect(() => {
    setTranslated('')
    setSourceLanguage('')
    setSensitiveRevealed(false)
    setReactionPickerOpen(false)
    setBookmarked(Boolean(post.meta?.activity?.bookmarked))
    setPinned(Boolean(isPinned || post.meta?.profile_pinned))
    setReactions(post.relations?.reactions || [])
    setPoll(post.relations?.poll)
  }, [post.id, isGuest])

  const guard = () => {
    if (!isGuest) return true
    requestGate()
    return false
  }

  const closeReactionPicker = () => {
    setReactionPickerOpen(false)
    likeButton.current?.focus()
  }

  const updateReaction = async (unifiedId: string) => {
    if (reactionBusyRef.current || !guard()) return
    if (!canReact) return
    if (reactionPickerOpen) closeReactionPicker()
    reactionBusyRef.current = true
    setReactionBusy(true)
    try {
      const response = await colibriAPI().userTimeline().with({ unified_id: unifiedId, post_id: post.id }).sendTo('post/reaction/add')
      const updated = response.data.data || []
      setReactions(updated)
      post.relations ??= {}
      post.relations.reactions = updated
    } catch (error: any) {
      notify('error', error?.response?.data?.message || 'Unable to update reaction.')
    } finally {
      reactionBusyRef.current = false
      setReactionBusy(false)
    }
  }

  const updateBookmark = async () => {
    if (bookmarkBusyRef.current || !guard()) return
    bookmarkBusyRef.current = true
    setBookmarkBusy(true)
    try {
      const response = await colibriAPI().userTimeline().with({ id: post.id }).sendTo('post/bookmarks/add')
      const next = Boolean(response.data.data?.bookmarked)
      setBookmarked(next)
      post.meta ??= {}
      post.meta.activity ??= {}
      post.meta.activity.bookmarked = next
      onBookmarkChanged?.(post, next)
      notify('success', next ? 'The post has been bookmarked!' : 'The post has been unbookmarked!')
    } catch (error: any) {
      notify('error', error?.response?.data?.message || 'Unable to update bookmark.')
    } finally {
      bookmarkBusyRef.current = false
      setBookmarkBusy(false)
    }
  }

  const translate = async () => {
    if (!guard() || translating) return
    if (translated) {
      setTranslated('')
      setSourceLanguage('')
      return
    }
    setTranslating(true)
    try {
      const result = await colibriTranslator().translate(post.content || '', 'auto', (window as any).BackendEmbeds?.locale || 'en', post.id)
      if (result) {
        setTranslated(result.text || '')
        setSourceLanguage(result.sourceLanguage || '')
      }
    } finally {
      setTranslating(false)
    }
  }

  const togglePin = async () => {
    if (pinBusyRef.current || !guard() || !post.meta?.permissions?.can_pin) return
    pinBusyRef.current = true
    setPinBusy(true)
    try {
      const response = await colibriAPI().userProfile().with({ pinned: !pinned }).putTo(`profile/posts/${post.id}/pin`)
      const data = response.data.data
      setPinned(Boolean(data.profile_pinned))
      post.meta ??= {}
      post.meta.profile_pinned = Boolean(data.profile_pinned)
      colibriEventBus.emit('profile:pin-changed', data)
      notify('success', data.profile_pinned ? 'Post pinned to your profile!' : 'Post unpinned from your profile!')
    } catch (error: any) {
      notify('error', error?.response?.data?.message || 'Unable to update profile pin.')
    } finally {
      pinBusyRef.current = false
      setPinBusy(false)
    }
  }

  const updatePoll = (nextPoll: NonNullable<PostData['relations']>['poll']) => {
    setPoll(nextPoll)
    post.relations ??= {}
    post.relations.poll = nextPoll
  }

  const openShare = async () => {
    if (!guard()) return
    setShareOpen(true)
    await colibriAPI().userTimeline().with({ post_id: post.id }).sendTo('post/share').catch(() => {})
  }

  const copy = async (value: string, message: string) => {
    try {
      await navigator.clipboard.writeText(value)
      notify('success', message)
    } catch {
      notify('error', 'Unable to copy.')
    }
  }

  const selectMenuAction = async (value: string) => {
    if (value === 'open') return navigate({ name: 'publication_index', params: { hash_id: post.hash_id } })
    if (value === 'translate') return void translate()
    if (value === 'reaction') {
      if (canReact && guard()) setReactionPickerOpen(true)
      return
    }
    if (value === 'quote') {
      if (!guard()) return
      colibriEventBus.emit('post-editor:open', { quotePostId: post.id })
      return
    }
    if (value === 'mention') {
      if (!guard()) return
      colibriEventBus.emit('post-editor:open', { mentionName: author?.username })
      return
    }
    if (value === 'collection') {
      if (guard()) setCollectionOpen(true)
      return
    }
    if (value === 'bookmark') return void updateBookmark()
    if (value === 'pin') return void togglePin()
    if (value === 'share') {
      return void openShare()
    }
    if (value === 'link') return void copy(postLink, 'Post link copied!')
    if (value === 'content') return void copy(displayContent, 'Post content copied!')
    if (value === 'report') {
      if (guard() && post.meta?.permissions?.can_report) {
        colibriEventBus.emit('report:open', { type: 'post', reportableId: post.id })
      }
      return
    }
    if (value === 'delete') {
      if (!guard() || !post.meta?.permissions?.can_delete || deletePending.current) return
      deletePending.current = true
      try {
        const answer = await confirmAction({
          title: labels.deleteTitle,
          description: labels.deleteDescription,
          confirmLabel: labels.delete,
          cancelLabel: labels.cancel,
          returnFocus: () => menu.current?.querySelector('button'),
        })
        if (answer !== 'confirm') return
        await colibriAPI().userTimeline().with({ id: post.id }).delete('post/delete')
        onDeleted?.(post)
      } catch (error: any) {
        notify('error', error?.response?.data?.message || 'Unable to delete post.')
      } finally {
        deletePending.current = false
      }
    }
  }

  const menuItems = useMemo<PostMenuAction[]>(() => [
    ...(canReact ? [{ value: 'reaction', label: labels.addReaction || labels.like, disabled: reactionBusy }] : []),
    ...(post.content && post.meta?.is_translatable
      ? [{
          value: 'translate',
          label: translated ? labels.showUntranslated : labels.translate,
          disabled: translating,
        }]
      : []),
    { value: 'open', label: labels.openPost },
    { value: 'quote', label: labels.quote },
    ...(author?.username ? [{ value: 'mention', label: labels.mention(author.username) }] : []),
    { value: 'collection', label: labels.addToCollection },
    {
      value: 'bookmark',
      label: bookmarked ? labels.unbookmark : labels.bookmark,
      disabled: bookmarkBusy,
    },
    ...(post.meta?.permissions?.can_pin
      ? [{
          value: 'pin',
          label: pinned ? labels.unpin : labels.pin,
          disabled: pinBusy,
        }]
      : []),
    { value: 'share', label: labels.share },
    { value: 'link', label: labels.copyLink },
    ...(post.content ? [{ value: 'content', label: labels.copyText }] : []),
    ...(post.meta?.permissions?.can_report
      ? [{ value: 'report', label: labels.report, destructive: true }]
      : []),
    ...(post.meta?.permissions?.can_delete
      ? [{ value: 'delete', label: labels.delete, destructive: true }]
      : []),
  ], [
    author?.username,
    bookmarkBusy,
    bookmarked,
    canReact,
    labels,
    pinBusy,
    pinned,
    post.content,
    post.meta?.is_translatable,
    post.meta?.permissions?.can_delete,
    post.meta?.permissions?.can_pin,
    post.meta?.permissions?.can_report,
    reactionBusy,
    translated,
    translating,
  ])

  return (
    <article className="react-profile-post">
      <div className="react-profile-post__body">
        <div className="react-profile-post__author">
          <button type="button" className="react-profile-post__avatar" onClick={() => author?.username && navigate({ name: 'profile_index', params: { id: author.username } })}>
            {author?.avatar_url ? <img src={author.avatar_url} alt="" loading="lazy" /> : <span aria-hidden="true" />}
          </button>
          <div className="react-profile-post__author-copy">
            <button type="button" onClick={() => author?.username && navigate({ name: 'profile_index', params: { id: author.username } })}>
              <strong>{author?.name || author?.username}</strong>
              {author?.verified && <span className="react-profile-post__verified" aria-label="Verified">✓</span>}
              {post.is_ad && <span className="react-profile-post__ad">Ad</span>}
            </button>
            <span>@{author?.username} · {post.date?.time_ago}</span>
          </div>
          {(pinned || post.meta?.profile_pinned) && <span className="react-profile-post__pin-label"><Icon name="pin" /></span>}
        </div>

        <MediaContent key={post.id} post={post} labels={labels} openLightbox={openLightbox}
          covered={sensitive && !sensitiveRevealed} onRevealSensitive={() => setSensitiveRevealed(true)} />
        {contentAvailable && poll && <PollContent poll={poll} isGuest={isGuest} requestGate={requestGate} onUpdate={updatePoll} labels={labels} />}
        {contentAvailable && post.relations?.quoted_post && (
          <button type="button" className="react-profile-post__quote" onClick={() => navigate({ name: 'publication_index', params: { hash_id: post.relations?.quoted_post?.hash_id || '' } })}>
            <strong>{post.relations.quoted_post.relations?.user?.name}</strong>
            <span>{post.relations.quoted_post.content}</span>
          </button>
        )}
        {contentAvailable && post.relations?.link_snapshot && (
          <a className="react-profile-post__link-preview" href={post.relations.link_snapshot.url || '#'} target="_blank" rel="noreferrer">
            {post.relations.link_snapshot.metadata?.image_url || post.relations.link_snapshot.metadata?.image
              ? <img src={post.relations.link_snapshot.metadata.image_url || post.relations.link_snapshot.metadata.image} alt="" />
              : null}
            <span><strong>{post.relations.link_snapshot.title || labels.linkPreview}</strong><small>{post.relations.link_snapshot.description}</small></span>
          </a>
        )}

        {(post.content_rating && post.content_rating !== 'general' || post.meta?.ai_generated && post.meta.ai_badge_visible) && (
          <div className="react-profile-post__badges">
            {post.content_rating && post.content_rating !== 'general' && <span>{labels.contentRating(post.content_rating)}</span>}
            {post.meta?.ai_generated && post.meta.ai_badge_visible && <span>{labels.aiGenerated}</span>}
          </div>
        )}
        {displayContent && <div className="react-profile-post__content" dangerouslySetInnerHTML={{ __html: postHtml }} />}
        {displayContent && post.meta?.is_translatable && (
          <button type="button" className="react-profile-post__translate" disabled={translating} onClick={() => void translate()}>
            <Icon name="translate" />
            {translating ? labels.translating : translated ? (sourceLanguage ? labels.translatedFrom(sourceLanguage) : labels.showUntranslated) : labels.translate}
          </button>
        )}
        <PostInfo post={post} labels={labels} locale={locale} />
        {post.collections?.length ? (
          <div className="react-profile-post__collections">
            {post.collections.map(collection => <button type="button" key={collection.id} onClick={() => navigate({ name: 'collection_show', params: { slug: collection.slug } })}>{collection.title}</button>)}
          </div>
        ) : null}
        {post.ad?.target_url && (
          <a className="react-profile-post__ad-link" href={post.ad.target_url} target="_blank" rel="nofollow sponsored noopener">
            {post.ad.cta_text || labels.openPost} <Icon name="arrow" />
          </a>
        )}

        <ReactionList reactions={otherReactions} disabled={reactionBusy || !canReact} onSelect={unifiedId => void updateReaction(unifiedId)} />
        <div className="react-profile-post__actions" role="group" aria-label={labels.postActions}>
          <button ref={likeButton} type="button" aria-label={labels.like} aria-pressed={Boolean(like?.has_reacted)}
            disabled={reactionBusy || !canReact} onClick={() => void updateReaction(LIKE_ID)}>
            <Icon name="heart" filled={Boolean(like?.has_reacted)} /><span>{like?.total || ''}</span>
          </button>
          <button type="button" aria-label={labels.comments} onClick={() => navigate({ name: 'publication_index', params: { hash_id: post.hash_id } })}>
            <Icon name="message" /><span>{post.comments_count?.formatted || ''}</span>
          </button>
          <button type="button" aria-label={labels.share} onClick={() => setShareOpen(value => !value)}>
            <Icon name="share" />
          </button>
          <button type="button" aria-label={bookmarked ? labels.unbookmark : labels.bookmark} aria-pressed={bookmarked} disabled={bookmarkBusy} onClick={() => void updateBookmark()}>
            <Icon name="bookmark" filled={bookmarked} />
          </button>
          <span className="react-profile-post__actions-spacer" />
          {post.views_count?.formatted !== undefined && (
            <span className="react-profile-post__views">
              <OpenSourceIcon name="eye" size={16} />
              <span>{labels.views(post.views_count.formatted)}</span>
            </span>
          )}
        </div>
        {reactionPickerOpen && <ReactionPicker labels={labels} onSelect={unifiedId => void updateReaction(unifiedId)} onClose={closeReactionPicker} />}
        {shareOpen && (
          <div className="react-profile-post__share-popover">
            <button type="button" onClick={() => void copy(postLink, 'Link has been copied to clipboard!')}>{labels.copyLink}</button>
            <button type="button" onClick={() => void copy(displayContent, 'Post content copied!')}>{labels.copyText}</button>
          </div>
        )}
      </div>
      <div className="react-profile-post__menu-wrap" ref={menu}>
        <PostMoreMenu
          label={labels.postActions}
          items={menuItems}
          onSelect={value => void selectMenuAction(value)}
        />
      </div>
      {collectionOpen && <CollectionDialog post={post} labels={labels} close={() => setCollectionOpen(false)} />}
    </article>
  )
}
