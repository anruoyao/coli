import { useCallback, useEffect, useRef, useState, type FormEvent, type ReactNode } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassMenu, GlassMenuContent, GlassMenuItem, GlassMenuTrigger } from '@glass/glass-menu.tsx'
import { GlassButtonGroup, GlassButtonGroupItem } from '@glass/glass-button-group.tsx'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { colibriEventBus } from '@/kernel/events/bus/index.js'
import { createStoryPlayerController } from '@D/views/stories/parts/storyPlayerController.js'
import './stories.css'

type StoryFrame = {
  id: number | string
  type: string
  duration_seconds?: number
  content?: string
  created_at?: string
  date?: { time_ago?: string }
  activity?: { is_seen?: boolean }
  media?: { source_url?: string; lqip_base64?: string }
  views_count?: { formatted?: string | number }
}

type Story = {
  story_uuid: string
  url?: string
  relations?: {
    user?: { id?: number | string; name?: string; username?: string; avatar_url?: string; verified?: boolean }
    frames?: StoryFrame[]
  }
  permissions?: { can_delete?: boolean; can_hide?: boolean; can_report?: boolean }
  meta?: { is_owner?: boolean }
}

type Props = {
  storyUuid: string
  stories: Story[]
  loading: boolean
  loadError: string
  fetchViews: (frameId: number | string) => Promise<any[]>
  recordView: (uuid: string, frameId: number | string) => Promise<void>
  deleteStory: (uuid: string, frameId: number | string) => Promise<void>
  navigateHome: () => void
  navigateChat: (chatId: number | string) => void
  replaceStory: (uuid: string) => void
  locale: string
  shareOptions: Array<{ name?: string; icon?: string; url?: string }>
  labels: Record<string, string>
}

type PlayerState = {
  frameData: StoryFrame & { playable: { playing: boolean; played: boolean; progress: number; leftDuration: number; duration: number } }
  isPaused: boolean
  replyFormOpen: boolean
  frameMediaReady: boolean
  frameStartedAt: number | null
}

function StoryModal({ title, close, children }: { title: string; close: () => void; children: ReactNode }) {
  const dialogRef = useRef<HTMLElement>(null)
  const closeRef = useRef(close)
  closeRef.current = close

  useEffect(() => {
    const dialog = dialogRef.current
    if (!dialog) return
    const previousFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null
    const previousOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    dialog.querySelector<HTMLElement>('button, a, input, textarea, [tabindex="0"]')?.focus()

    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') {
        closeRef.current()
        return
      }
      if (event.key !== 'Tab') return

      const focusable = [...dialog.querySelectorAll<HTMLElement>('button:not(:disabled), a[href], input:not(:disabled), textarea:not(:disabled), [tabindex="0"]')]
      if (!focusable.length) {
        event.preventDefault()
        dialog.focus()
        return
      }
      const first = focusable[0]
      const last = focusable[focusable.length - 1]
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault()
        last.focus()
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault()
        first.focus()
      }
    }

    window.addEventListener('keydown', onKeyDown)
    return () => {
      document.body.style.overflow = previousOverflow
      window.removeEventListener('keydown', onKeyDown)
      previousFocus?.focus()
    }
  }, [])

  return (
    <div className="react-story-modal-backdrop" role="presentation" onMouseDown={event => { if (event.target === event.currentTarget) close() }}>
      <section ref={dialogRef} className="react-story-modal" role="dialog" aria-modal="true" aria-label={title} tabIndex={-1}>
        <header>
          <h2>{title}</h2>
          <button type="button" aria-label={title} onClick={close}>×</button>
        </header>
        {children}
      </section>
    </div>
  )
}

function formatTime(value: string | undefined, locale: string) {
  if (!value) return ''
  try {
    return new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value))
  } catch {
    return value
  }
}

function StoryFramePlayer({
  frame,
  paused,
  replyOpen,
  muted,
  progressElement,
  onFinish,
  labels,
}: {
  frame: StoryFrame
  paused: boolean
  replyOpen: boolean
  muted: boolean
  progressElement: (element: HTMLSpanElement | null, frameId: number | string) => void
  onFinish: () => void
  labels: Record<string, string>
}) {
  const mediaRef = useRef<HTMLVideoElement | HTMLImageElement | null>(null)
  const controllerRef = useRef<ReturnType<typeof createStoryPlayerController> | null>(null)
  const onFinishRef = useRef(onFinish)
  const progressElementRef = useRef(progressElement)
  const stateRef = useRef<PlayerState>({
    frameData: {
      ...frame,
      playable: {
        playing: false,
        played: false,
        progress: 0,
        leftDuration: 0,
        duration: Math.max(1, Number(frame.duration_seconds || 5)),
      },
    },
    isPaused: paused,
    replyFormOpen: replyOpen,
    frameMediaReady: false,
    frameStartedAt: null,
  })
  const [mediaReady, setMediaReady] = useState(false)

  onFinishRef.current = onFinish
  progressElementRef.current = progressElement
  stateRef.current.isPaused = paused
  stateRef.current.replyFormOpen = replyOpen
  stateRef.current.frameData = {
    ...frame,
    playable: stateRef.current.frameData.playable,
  }

  useEffect(() => {
    const controller = createStoryPlayerController(stateRef.current, {
      onFrameFinish: () => onFinishRef.current(),
      onProgress: playable => {
        const element = document.querySelector<HTMLSpanElement>(`[data-story-progress="${frame.id}"]`)
        element?.style.setProperty('--story-progress', `${playable.progress}%`)
      },
    })
    controllerRef.current = controller
    return () => {
      controller.dispose()
      controllerRef.current = null
    }
  }, [frame.id])

  useEffect(() => {
    const controller = controllerRef.current
    if (!controller) return
    if (paused || replyOpen) controller.pause()
    else if (stateRef.current.frameMediaReady) controller.play()
  }, [paused, replyOpen])

  useEffect(() => {
    const video = mediaRef.current instanceof HTMLVideoElement ? mediaRef.current : null
    if (!video || !mediaReady) return
    if (paused || replyOpen) {
      video.pause()
      return
    }
    void video.play().catch(() => {})
  }, [mediaReady, paused, replyOpen])

  const onMediaReady = () => {
    if (stateRef.current.frameMediaReady) return
    stateRef.current.frameMediaReady = true
    setMediaReady(true)
    controllerRef.current?.mediaLoaded()
  }

  return (
    <div className="react-story-media">
      {frame.media?.lqip_base64 && !mediaReady && (
        <img className="react-story-media__preview" src={frame.media.lqip_base64} alt="" aria-hidden="true" />
      )}
      {frame.type === 'video' ? (
        <video
          ref={node => { mediaRef.current = node }}
          src={frame.media?.source_url}
          muted={muted}
          playsInline
          preload="metadata"
          onLoadedData={onMediaReady}
          aria-label={labels.storyMedia}
        />
      ) : (
        <img
          ref={node => { mediaRef.current = node }}
          src={frame.media?.source_url}
          alt={labels.storyMedia}
          onLoad={onMediaReady}
          onError={onMediaReady}
        />
      )}
      {!mediaReady && <div className="react-story-media-loader">{labels.loading}</div>}
    </div>
  )
}

export default function StoriesPage(props: Props) {
  const {
    storyUuid, stories, loading, loadError, fetchViews, recordView, deleteStory,
    navigateHome, navigateChat, replaceStory, locale, shareOptions, labels,
  } = props
  const [activeStoryUuid, setActiveStoryUuid] = useState(storyUuid)
  const [frameIndex, setFrameIndex] = useState(0)
  const [paused, setPaused] = useState(false)
  const [mediaReady, setMediaReady] = useState(false)
  const [modal, setModal] = useState<'content' | 'views' | 'share' | null>(null)
  const [views, setViews] = useState<any[]>([])
  const [viewsLoading, setViewsLoading] = useState(false)
  const [viewsError, setViewsError] = useState('')
  const [replyOpen, setReplyOpen] = useState(false)
  const [reply, setReply] = useState('')
  const [replyLoading, setReplyLoading] = useState(false)
  const [replyError, setReplyError] = useState('')
  const [deleteLoading, setDeleteLoading] = useState(false)
  const [actionError, setActionError] = useState('')
  const [muted, setMuted] = useState(() => localStorage.getItem('stories_videos_muted') === '1')
  const [completedFrames, setCompletedFrames] = useState<Set<string | number>>(() => new Set())
  const progressElements = useRef(new Map<string | number, HTMLSpanElement>())
  const replyWasPlaying = useRef(false)

  const activeIndex = stories.findIndex(item => item.story_uuid === activeStoryUuid)
  const story = activeIndex >= 0 ? stories[activeIndex] : undefined
  const frames = story?.relations?.frames || []
  const frame = frames[frameIndex]
  const author = story?.relations?.user || {}
  const isOwner = Boolean(story?.meta?.is_owner)
  const canDelete = isOwner && Boolean(story?.permissions?.can_delete)

  useEffect(() => {
    setActiveStoryUuid(storyUuid)
  }, [storyUuid])

  useEffect(() => {
    setFrameIndex(0)
    setPaused(false)
    setMediaReady(false)
    setCompletedFrames(new Set())
    setModal(null)
    setReplyOpen(false)
    setActionError('')
  }, [activeStoryUuid])

  useEffect(() => {
    if (frameIndex >= frames.length && frames.length) setFrameIndex(frames.length - 1)
  }, [frameIndex, frames.length])

  useEffect(() => {
    if (!story || !frame || isOwner || frame.activity?.is_seen) return
    void recordView(story.story_uuid, frame.id).catch(() => {})
  }, [frame?.id, isOwner, recordView, story?.story_uuid])

  useEffect(() => {
    const play = () => { if (!replyOpen) setPaused(false) }
    const pause = () => setPaused(true)
    const mute = () => setMuted(true)
    const unmute = () => setMuted(false)
    colibriEventBus.on('story:play', play)
    colibriEventBus.on('story:pause', pause)
    colibriEventBus.on('story:mute', mute)
    colibriEventBus.on('story:unmute', unmute)
    return () => {
      colibriEventBus.off('story:play', play)
      colibriEventBus.off('story:pause', pause)
      colibriEventBus.off('story:mute', mute)
      colibriEventBus.off('story:unmute', unmute)
    }
  }, [replyOpen])

  const finishFrame = useCallback(() => {
    if (frame && frameIndex < frames.length - 1) {
      setCompletedFrames(current => new Set(current).add(frame.id))
      setFrameIndex(index => index + 1)
      setMediaReady(false)
      return
    }
    const nextStory = activeIndex >= 0 ? stories[activeIndex + 1] : undefined
    if (nextStory) {
      setActiveStoryUuid(nextStory.story_uuid)
      replaceStory(nextStory.story_uuid)
      return
    }
    navigateHome()
  }, [activeIndex, frame, frameIndex, frames.length, navigateHome, replaceStory, stories])

  const goToStory = (nextStory: Story) => {
    if (nextStory.story_uuid === activeStoryUuid) return
    setActiveStoryUuid(nextStory.story_uuid)
    setPaused(false)
    replaceStory(nextStory.story_uuid)
  }

  const showFrame = (nextIndex: number) => {
    if (nextIndex < 0 || nextIndex >= frames.length) return
    if (frame && nextIndex > frameIndex) setCompletedFrames(current => new Set(current).add(frame.id))
    if (frame && nextIndex < frameIndex) setCompletedFrames(current => {
      const next = new Set(current)
      next.delete(frame.id)
      return next
    })
    setFrameIndex(nextIndex)
    setMediaReady(false)
  }

  const openViews = async () => {
    if (!frame) return
    setPaused(true)
    setModal('views')
    setViews([])
    setViewsError('')
    setViewsLoading(true)
    try {
      setViews(await fetchViews(frame.id))
    } catch (error: any) {
      setViewsError(error?.message || labels.error)
    } finally {
      setViewsLoading(false)
    }
  }

  const closeModal = () => {
    const shouldResume = modal === 'content' || modal === 'views' || modal === 'share'
    setModal(null)
    if (shouldResume && !replyWasPlaying.current) setPaused(true)
    else if (shouldResume) setPaused(false)
    replyWasPlaying.current = false
  }

  const removeFrame = async () => {
    if (!story || !frame || !canDelete || deleteLoading) return
    setActionError('')
    setDeleteLoading(true)
    try {
      await deleteStory(story.story_uuid, frame.id)
      const remainingFrames = frames.filter(item => item.id !== frame.id)
      if (remainingFrames.length) {
        setFrameIndex(Math.min(frameIndex, remainingFrames.length - 1))
        setMediaReady(false)
        return
      }
      const nextStory = activeIndex >= 0 ? stories[activeIndex + 1] || stories[activeIndex - 1] : undefined
      if (nextStory) goToStory(nextStory)
      else navigateHome()
    } catch (error: any) {
      setActionError(error?.message || labels.error)
    } finally {
      setDeleteLoading(false)
    }
  }

  const shareLink = story?.url || window.location.href
  const copyShareLink = async () => {
    try {
      await navigator.clipboard.writeText(shareLink)
      window.toastSuccess?.(labels.copied)
    } catch {
      window.toastError?.(labels.error)
    }
  }

  const openReply = () => {
    replyWasPlaying.current = !paused
    setPaused(true)
    setReplyOpen(true)
    setReplyError('')
  }

  const closeReply = (resume = replyWasPlaying.current) => {
    setReplyOpen(false)
    setReplyError('')
    setPaused(!resume)
    replyWasPlaying.current = false
  }

  const sendReply = async (event: FormEvent) => {
    event.preventDefault()
    if (!story || !frame || !reply.trim() || !author.id || replyLoading) return
    setReplyLoading(true)
    setReplyError('')
    try {
      const launch = await colibriAPI().messenger().with({ user_id: author.id }).sendTo('chats/launch')
      const chatId = launch.data.data.chat_id
      await colibriAPI().messenger().with({
        chat_id: chatId,
        content: reply.trim(),
        payload: { type: 'story', id: frame.id },
      }).sendTo('chats/launcher-send')
      setReply('')
      closeReply(false)
      navigateChat(chatId)
    } catch (error: any) {
      setReplyError(error?.response?.data?.message || labels.error)
    } finally {
      setReplyLoading(false)
    }
  }

  const progressElement = (element: HTMLSpanElement | null, frameId: number | string) => {
    if (element) progressElements.current.set(frameId, element)
    else progressElements.current.delete(frameId)
  }

  if (loading) {
    return <div className="react-stories-stage"><p role="status">{labels.loading}</p><button type="button" onClick={navigateHome}>{labels.close}</button></div>
  }

  if (loadError || !story || !frame) {
    return (
      <div className="react-stories-stage">
        <section className="react-stories-state" role={loadError ? 'alert' : 'status'}>
          <p>{loadError || labels.storyUnavailable}</p>
          <GlassButton size="md" material="tinted" onClick={navigateHome}>{labels.close}</GlassButton>
        </section>
      </div>
    )
  }

  return (
    <main className="react-stories-stage">
      <header className="react-stories-stage__chrome">
        <span>{author.name} <small>({stories.length})</small></span>
        <button type="button" onClick={navigateHome}>{labels.close}</button>
      </header>

      {stories.length > 1 && (
        <nav className="react-stories-strip" aria-label={labels.stories}>
          {stories.map(item => (
            <button type="button" key={item.story_uuid} className={item.story_uuid === activeStoryUuid ? 'is-active' : ''} aria-current={item.story_uuid === activeStoryUuid ? 'true' : undefined} onClick={() => goToStory(item)}>
              <img src={item.relations?.user?.avatar_url} alt="" />
              <span>{item.relations?.user?.name}</span>
            </button>
          ))}
        </nav>
      )}

      <section className="react-story-card" aria-label={author.name}>
        <div className="react-story-progress" aria-hidden="true">
          {frames.map((item, index) => (
            <span
              key={item.id}
              ref={element => progressElement(element, item.id)}
              data-story-progress={item.id}
              className={completedFrames.has(item.id) ? 'is-played' : ''}
            >
              <i style={{ width: completedFrames.has(item.id) ? '100%' : index < frameIndex ? '100%' : 'var(--story-progress, 0%)' }} />
            </span>
          ))}
        </div>

        <header className="react-story-card__header">
          <div className="react-story-author">
            <img src={author.avatar_url} alt="" />
            <span><strong>{author.name}</strong><small>{frame.date?.time_ago || formatTime(frame.created_at, locale)}</small></span>
          </div>
          <div className="react-story-card__controls">
            <button type="button" aria-label={paused ? labels.play : labels.pause} onClick={() => setPaused(value => !value)}>{paused ? '▶' : 'Ⅱ'}</button>
            {frame.type === 'video' && (
              <button
                type="button"
                aria-label={muted ? labels.unmute : labels.mute}
                onClick={() => {
                  const nextMuted = !muted
                  setMuted(nextMuted)
                  if (nextMuted) localStorage.setItem('stories_videos_muted', '1')
                  else localStorage.removeItem('stories_videos_muted')
                }}
              >{muted ? '⌁' : '◉'}</button>
            )}
            <GlassMenu tempo="default">
              <GlassButtonGroup aria-label={labels.storyActions} size="lg">
                <GlassMenuTrigger asChild>
                  <GlassButtonGroupItem aria-label={labels.storyActions} onClick={() => setPaused(true)}>•••</GlassButtonGroupItem>
                </GlassMenuTrigger>
              </GlassButtonGroup>
              <GlassMenuContent align="end" aria-label={labels.storyActions} className="react-desktop-menu">
                {canDelete && <GlassMenuItem disabled={deleteLoading} onSelect={() => void removeFrame()}>{deleteLoading ? labels.loading : labels.delete}</GlassMenuItem>}
                {isOwner && <GlassMenuItem onSelect={() => void openViews()}>{labels.views}</GlassMenuItem>}
                {story.permissions?.can_hide && <GlassMenuItem onSelect={() => window.alert(labels.comingSoon)}>{labels.hideStory}</GlassMenuItem>}
                {story.permissions?.can_report && <GlassMenuItem onSelect={() => window.alert(labels.comingSoon)}>{labels.reportStory}</GlassMenuItem>}
              </GlassMenuContent>
            </GlassMenu>
          </div>
        </header>

        <button type="button" className="react-story-media-button react-story-media-button--previous" disabled={frameIndex <= 0} onClick={() => showFrame(frameIndex - 1)} aria-label={labels.previous}>‹</button>
        <StoryFramePlayer
          key={frame.id}
          frame={frame}
          paused={paused || Boolean(modal)}
          replyOpen={replyOpen}
          muted={muted}
          progressElement={progressElement}
          onFinish={finishFrame}
          labels={labels}
        />
        <button type="button" className="react-story-media-button react-story-media-button--next" disabled={frameIndex >= frames.length - 1} onClick={() => showFrame(frameIndex + 1)} aria-label={labels.next}>›</button>

        <footer className="react-story-card__footer">
          {frame.content && <button type="button" className="react-story-caption" onClick={() => { setPaused(true); setModal('content') }}>{frame.content.slice(0, 120)}{frame.content.length > 120 ? '…' : ''}</button>}
          {actionError && <p className="react-story-error" role="alert">{actionError}</p>}
          {isOwner ? (
            <button type="button" className="react-story-footer-action" onClick={() => void openViews()}>◉ {frame.views_count?.formatted || 0}</button>
          ) : (
            <div className="react-story-reply-row">
              {replyOpen ? (
                <form onSubmit={sendReply}>
                  <input autoFocus value={reply} onChange={event => setReply(event.target.value)} placeholder={labels.reply} aria-label={labels.reply} />
                  <button type="submit" disabled={!reply.trim() || replyLoading}>{replyLoading ? '…' : labels.send}</button>
                  <button type="button" disabled={replyLoading} onClick={() => closeReply()}>{labels.cancel}</button>
                </form>
              ) : (
                <button type="button" className="react-story-reply-trigger" onClick={openReply}>{labels.reply}</button>
              )}
              <button type="button" onClick={() => { setPaused(true); setModal('share') }} aria-label={labels.share}>↗</button>
            </div>
          )}
          {replyError && <p className="react-story-error" role="alert">{replyError}</p>}
        </footer>
      </section>

      {modal === 'content' && (
        <StoryModal title={labels.description} close={closeModal}>
          <p className="react-story-modal-copy">{frame.content}</p>
        </StoryModal>
      )}
      {modal === 'share' && (
        <StoryModal title={labels.share} close={closeModal}>
          <div className="react-story-share-options">
            {shareOptions.map((option, index) => (
              <a key={`${option.url}-${index}`} href={`${option.url || ''}${shareLink}`} target="_blank" rel="noopener noreferrer">
                {option.icon && <span aria-hidden="true">{option.icon}</span>}
                <strong>{option.name || labels.share}</strong>
                <span aria-hidden="true">›</span>
              </a>
            ))}
            <button type="button" onClick={() => void copyShareLink()}>{labels.copyLink}</button>
          </div>
        </StoryModal>
      )}
      {modal === 'views' && (
        <StoryModal title={labels.views} close={closeModal}>
          <div className="react-story-views">
            {viewsLoading ? <p role="status">{labels.loading}</p> : viewsError ? <p role="alert">{viewsError}</p> : views.length ? views.map(item => (
              <div key={item.id}>
                <img src={item.relations?.user?.avatar_url} alt="" />
                <strong>{item.relations?.user?.name}</strong>
                {item.relations?.user?.verified && <span aria-label={labels.verified}>✓</span>}
                <small>{item.date?.time_ago}</small>
              </div>
            )) : <p>{labels.noViews}</p>}
          </div>
        </StoryModal>
      )}
    </main>
  )
}
