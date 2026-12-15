import { useCallback, useEffect, useMemo, useRef, useState, type FormEvent, type MouseEvent } from 'react'
import MarkdownParser from 'markdown-it'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { colibriTranslator } from '@/kernel/services/translator/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import MarkdownHashtagPlugin from '@/kernel/plugins/markdownit/hashtag.plugin.js'
import MarkdownMentionPlugin from '@/kernel/plugins/markdownit/mention.plugin.js'
import MarkdownUnderlinePlugin from '@/kernel/plugins/markdownit/underline.plugin.js'
import MarkdownHighlightPlugin from '@/kernel/plugins/markdownit/highlight.plugin.js'
import MarkdownTagPlugin from '@/kernel/plugins/markdownit/tag.plugin.js'
import { smileysAndEmotionEmojis } from '@/assets/emojis/apple/categories/smileys-and-emotions.js'
import { GlassButtonGroup, GlassButtonGroupItem } from '@glass/glass-button-group'
import { GlassMenu, GlassMenuContent, GlassMenuItem, GlassMenuTrigger } from '@glass/glass-menu'
import CreatorGiftBox from './CreatorGiftBox'

type Id = number | string
type User = { id?: Id; name: string; username: string; avatar_url?: string; verified?: boolean; caption?: string }
type Reaction = { unified_id: string; total: number; has_reacted: boolean; image_url?: string }
type Media = {
  id: Id; source_url?: string | null; thumbnail_url?: string | null; lqip_base64?: string | null
  extension?: string; type?: string; size?: number; status?: string
  metadata?: Record<string, any>
}
type Comment = {
  id: Id; post_id?: Id; parent_id?: Id | null; root_id?: Id | null; has_parent?: boolean; deleted?: boolean
  content: string; replies_total?: number; relations: { user: User; reactions: Reaction[]; parent?: { content: string; user: User } | null; preview_replies?: Comment[] }
  date: { iso?: string; time_ago?: string }; meta: { permissions?: { can_delete?: boolean }; is_translatable?: boolean }
}
type Thread = {
  root: Comment; previews: Comment[]; loaded: Comment[]; total: number; expanded: boolean
  loadingFirst: boolean; loadingMore: boolean; error: boolean; cursor: number; hasMore: boolean; firstLoaded: boolean
}
type Post = {
  id: Id; hash_id: string; content: string; type: string; content_rating?: string; ai_generated?: boolean; is_ad?: boolean
  ad?: { cta_text?: string; target_url?: string }
  relations: {
    user: User; tags?: any[]; media?: Media[]; poll?: any; quoted_post?: Post | null; link_snapshot?: any
    reactions?: Reaction[]; comments?: { id: Id; user: { avatar_url?: string } }[]
  }
  comments_count: { raw: number; formatted: string }; views_count: { raw: number; formatted: string }
  date: { iso?: string; time_ago?: string }; meta: {
    permissions?: { can_pin?: boolean; can_delete?: boolean; can_report?: boolean }
    activity?: { bookmarked?: boolean }; profile_pinned?: boolean; is_translatable?: boolean
    is_quoting?: boolean; age_locked?: boolean; age_gate_url?: string; blurred_preview?: string
    ai_badge_visible?: boolean
  }
  collections?: any[]
}
type Labels = Record<string, any>
type Props = {
  hashId: string; path: string; fullPath: string; query: Record<string, any>; routeParams: Record<string, any>
  authCheck: boolean; isGuest: boolean; user: null | { id: Id; name: string; username: string; avatarUrl?: string }
  locale: string; baseUrl: string; sharingOptions: { name: string; url: string; icon?: string }[]
  labels: Labels; navigate: (to: any) => void; navigatePath: (path: string) => void; back: () => void
  requestGate: () => void; emit: (name: string, payload?: any) => void
  addLightbox: (data: { albumName: string; date?: string; images: string[] }) => void
  playAudio: (media: Media, label: string) => void; toggleAudio: () => void
  audioDataId: Id | null; audioPlaying: boolean
}

const LIKE_ID = '2764-fe0f'
const PREVIEW_LIMIT = 2
const md = new MarkdownParser({ html: false, breaks: true, linkify: true })
md.use(MarkdownHashtagPlugin)
md.use(MarkdownMentionPlugin)
md.use(MarkdownTagPlugin)
md.use(MarkdownUnderlinePlugin)
md.use(MarkdownHighlightPlugin)

function message(error: any, fallback: string) {
  return error?.response?.data?.message || fallback
}

function isLiked(reactions: Reaction[] = []) {
  return Boolean(reactions.find(item => item.unified_id === LIKE_ID)?.has_reacted)
}

function useAuthAction(props: Props) {
  return useCallback(() => {
    if (props.authCheck) return true
    props.requestGate()
    return false
  }, [props.authCheck, props.requestGate])
}

function Icon({ name }: { name: 'back' | 'heart' | 'smile' | 'message' | 'share' | 'bookmark' | 'more' | 'send' | 'close' | 'chevron' | 'download' | 'play' | 'pause' | 'external' | 'pin' | 'link' | 'trash' | 'translate' | 'folder' | 'copy' }) {
  const paths: Record<typeof name, React.ReactNode> = {
    back: <path d="M19 12H5m7 7-7-7 7-7" />,
    heart: <path d="M20.8 8.6c0 5.4-8.8 11-8.8 11s-8.8-5.6-8.8-11A4.8 4.8 0 0 1 12 6.4a4.8 4.8 0 0 1 8.8 2.2Z" />,
    smile: <><circle cx="12" cy="12" r="9" /><path d="M8 14s1.3 2 4 2 4-2 4-2M9 9h.01M15 9h.01" /></>,
    message: <><path d="M20 11.5a7.5 7.5 0 0 1-8 7.5 9 9 0 0 1-3.5-.7L4 20l1.5-4A7.2 7.2 0 0 1 4 11.5 7.5 7.5 0 0 1 12 4a7.5 7.5 0 0 1 8 7.5Z" /><path d="M8 11.5h.01M12 11.5h.01M16 11.5h.01" /></>,
    share: <><path d="M12 15V3m-4 4 4-4 4 4M6 11H4v9h16v-9h-2" /></>,
    bookmark: <path d="M6 4h12v17l-6-4-6 4V4Z" />,
    more: <><circle cx="5" cy="12" r="1" /><circle cx="12" cy="12" r="1" /><circle cx="19" cy="12" r="1" /></>,
    send: <><path d="m22 2-7 20-4-9-9-4Z" /><path d="M22 2 11 13" /></>,
    close: <path d="m6 6 12 12M18 6 6 18" />,
    chevron: <path d="m9 18 6-6-6-6" />,
    download: <><path d="M12 3v12m-5-5 5 5 5-5M5 20h14" /></>,
    play: <path d="m8 5 12 7-12 7V5Z" />,
    pause: <><path d="M8 5h3v14H8zM15 5h3v14h-3z" /></>,
    external: <><path d="M14 4h6v6M20 4l-9 9" /><path d="M18 13v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h6" /></>,
    pin: <><path d="m16 3 5 5-4 1-4 4-1 4-2-2-5 5-1-1 5-5-2-2 4-1 4-4z" /></>,
    link: <><path d="M10 13a5 5 0 0 0 7.1 0l3-3A5 5 0 0 0 13 2.9l-1.7 1.7" /><path d="M14 11a5 5 0 0 0-7.1 0l-3 3A5 5 0 0 0 11 21.1l1.7-1.7" /></>,
    trash: <><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" /></>,
    translate: <><path d="m5 8 6 6m-7 0 7-7m-5-3h9m-4-2v2m7 10-4-8-4 8m1.5-3h5" /></>,
    folder: <><path d="M3 7.5a2 2 0 0 1 2-2h4.4l2 2H19a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" /><path d="M8 13h8" /></>,
    copy: <><rect x="8" y="8" width="12" height="12" rx="2" /><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3" /></>,
  }
  return <svg className="rp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">{paths[name]}</svg>
}

function Avatar({ user, size = 'normal' }: { user?: User; size?: 'small' | 'normal' }) {
  return <span className={`rp-avatar rp-avatar--${size}`}>
    {user?.avatar_url ? <img src={user.avatar_url} alt="" loading="lazy" /> : <span aria-hidden="true">{user?.name?.trim()?.[0] || '?'}</span>}
  </span>
}

function internalClick(event: MouseEvent<HTMLElement>, callback: () => void) {
  if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return false
  event.preventDefault()
  callback()
  return true
}

function PostText({ content, tags = [], labels, onNavigate }: { content: string; tags?: any[]; labels: Labels; onNavigate: (path: string) => void }) {
  const [expanded, setExpanded] = useState(false)
  const [overflows, setOverflows] = useState(false)
  const ref = useRef<HTMLDivElement>(null)
  const html = useMemo(() => md.renderInline(content || '', { tags }), [content, tags])
  useEffect(() => {
    const node = ref.current
    if (!node) return
    const measure = () => setOverflows(node.scrollHeight > node.clientHeight + 2)
    measure()
    const observer = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(measure)
    observer?.observe(node)
    return () => observer?.disconnect()
  }, [html, expanded])
  return <div className="rp-post-text-wrap">
    <div
      ref={ref}
      className={`rp-post-text${expanded ? ' is-expanded' : ''}`}
      dangerouslySetInnerHTML={{ __html: html }}
      onClick={event => {
        const anchor = (event.target as HTMLElement).closest<HTMLAnchorElement>('[data-tag-link], a[href^="/@"]')
        if (anchor) internalClick(event, () => onNavigate(anchor.getAttribute('href') || '/'))
      }}
    />
    {overflows && <button type="button" className="rp-text-toggle" onClick={() => setExpanded(value => !value)}>{expanded ? labels.showLess : labels.showMore}</button>}
  </div>
}

function ImageTile({ media, sensitive, alt, onClick }: { media: Media; sensitive?: boolean; alt: string; onClick?: () => void }) {
  const [failed, setFailed] = useState(false)
  return <button type="button" className="rp-image-tile" onClick={onClick} aria-label={alt}>
    {media.lqip_base64 && <img className="rp-image-blur" src={media.lqip_base64} alt="" aria-hidden="true" />}
    {media.source_url && !failed && <img src={media.source_url} alt="" loading="lazy" decoding="async" onError={() => setFailed(true)} />}
    {failed && <span className="rp-media-failed">{alt}</span>}
    {sensitive && <span className="rp-sensitive-shade"><strong>{alt}</strong></span>}
  </button>
}

function PostMedia({ post, labels, onOpenLightbox, playAudio, toggleAudio, audioDataId, audioPlaying }: {
  post: Post; labels: Labels; onOpenLightbox: () => void; playAudio: Props['playAudio']; toggleAudio: Props['toggleAudio']
  audioDataId: Id | null; audioPlaying: boolean
}) {
  const media = post.relations.media || []
  const sensitive = post.content_rating === 'sensitive'
  const duration = (item: Media) => {
    const d = item.metadata?.duration
    if (!d) return ''
    return [d.hours, d.minutes, d.seconds].filter(Boolean).join(':')
  }
  if (post.meta.age_locked) {
    return <a className="rp-age-gate" href={post.meta.age_gate_url || '#'} onClick={event => {
      if (!post.meta.age_gate_url) event.preventDefault()
    }}>
      {post.meta.blurred_preview && <img src={post.meta.blurred_preview} alt="" />}
      <span><strong>{labels.verifyToView}</strong></span>
    </a>
  }
  if (post.type === 'image' || post.type === 'gif') {
    return <div className={`rp-media-grid rp-media-grid--${Math.min(media.length, 5)}`}>
      {media.map((item, index) => <ImageTile key={item.id} media={item} sensitive={sensitive} alt={labels.viewMedia} onClick={() => onOpenLightbox()} />)}
    </div>
  }
  if (post.type === 'video') {
    const item = media[0]
    if (!item) return null
    if (item.status === 'processing') return <div className={`rp-video-processing${item.metadata?.is_portrait ? ' is-portrait' : ''}`}>
      {item.thumbnail_url && <img src={item.thumbnail_url} alt="" />}
      <span>{labels.videoProcessing}</span>
    </div>
    return <video className={`rp-video${item.metadata?.is_portrait ? ' is-portrait' : ''}`} controls preload="metadata" poster={item.thumbnail_url || undefined} src={item.source_url || undefined} />
  }
  if (post.type === 'audio' || post.type === 'recording') {
    const item = media[0]
    if (!item) return null
    const active = String(audioDataId) === String(item.id)
    return <div className="rp-audio">
      <button type="button" className="rp-audio-play" aria-label={active && audioPlaying ? labels.pause : labels.play} disabled={item.status === 'processing'} onClick={() => active ? toggleAudio() : playAudio(item, post.relations.user.name)}>
        <Icon name={active && audioPlaying ? 'pause' : 'play'} />
      </button>
      <div className="rp-audio-info"><strong>{item.metadata?.file_name || post.relations.user.name}</strong><span>{duration(item)}{item.size ? ` · ${formatBytes(item.size)}` : ''}</span>
        {item.status === 'processing' && <small>{labels.audioProcessing}</small>}
      </div>
      <div className="rp-wave" aria-hidden="true">{Array.from({ length: 34 }, (_, i) => <i key={i} style={{ height: `${18 + ((i * 19 + 7) % 68)}%` }} />)}</div>
    </div>
  }
  if (post.type === 'document') return <div className="rp-documents">
    {media.map(item => <div key={item.id} className={`rp-document${item.deleted ? ' is-deleted' : ''}`}>
      <span className="rp-filetype">{(item.extension || 'FILE').slice(0, 5).toUpperCase()}</span>
      <span className="rp-document-info"><strong>{item.metadata?.file_name || labels.download}</strong><small>{formatBytes(item.size || 0)} · {item.extension}{item.metadata?.downloads ? ` · ${labels.downloads(item.metadata.downloads)}` : ''}</small></span>
      {item.source_url && <a href={item.source_url} download={item.metadata?.file_name || undefined} aria-label={labels.download}><Icon name="download" /></a>}
    </div>)}
  </div>
  return null
}

function formatBytes(bytes: number) {
  if (!bytes) return '0 B'
  const units = ['B', 'KB', 'MB', 'GB']
  const index = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1)
  return `${(bytes / 1024 ** index).toFixed(index ? 1 : 0)} ${units[index]}`
}

function Poll({ poll: initial, postId, labels, requireAuth, updatePoll }: { poll: any; postId: Id; labels: Labels; requireAuth: () => boolean; updatePoll: (poll: any) => void }) {
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const poll = initial || {}
  const votes = Array.isArray(poll.votes) ? poll.votes.length : Number(poll.votes || 0)
  async function vote(index: number) {
    if (!requireAuth() || busy || poll.has_voted) return
    setBusy(true); setError('')
    try {
      const response = await colibriAPI().userTimeline().with({ poll_id: poll.id, choice_id: index }).sendTo('post/poll/vote')
      updatePoll(response.data.data)
    } catch (requestError) {
      setError(message(requestError, labels.actionFailed))
    } finally { setBusy(false) }
  }
  return <section className="rp-poll">
    <p className="rp-poll-label">{labels.publicPoll}</p>
    <div className="rp-poll-options">{(poll.choices || []).map((choice: any, index: number) => <button type="button" key={index} className="rp-poll-choice" disabled={busy || (poll.has_voted && !choice.has_voted_choice)} onClick={() => void vote(index)}>
      <span className="rp-poll-progress" style={{ width: `${Math.max(0, Math.min(100, Number(choice.percentage || 0)))}%` }} />
      <span className="rp-poll-copy"><span>{choice.has_voted_choice ? '✓ ' : ''}{choice.choice_text}</span><strong>{choice.percentage || 0}%</strong></span>
    </button>)}</div>
    <p className="rp-poll-meta">{labels.votes(votes)} · {poll.is_expired ? labels.finalResults : labels.activePoll}</p>
    {error && <p className="rp-inline-error" role="alert">{error}</p>}
  </section>
}

function Quote({ post, labels, navigate }: { post?: Post | null; labels: Labels; navigate: Props['navigate'] }) {
  if (!post) return <div className="rp-quote-missing">{labels.noQuotedPost}</div>
  const media = post.relations?.media || []
  const target = { name: 'publication_index', params: { hash_id: post.hash_id } }
  return <button type="button" className="rp-quote" onClick={() => navigate(target)}>
    <span className="rp-quote-author"><Avatar user={post.relations.user} size="small" /><span><strong>{post.relations.user.name}</strong><small>{post.relations.user.caption} · {post.date.time_ago}</small></span></span>
    {post.content && <span className="rp-quote-text">{post.content}</span>}
    {media.length > 0 && <span className="rp-quote-media">{media.slice(0, 2).map(item => <img key={item.id} src={item.thumbnail_url || item.source_url || ''} alt="" loading="lazy" />)}</span>}
  </button>
}

function ReactionList({ reactions, onReact }: { reactions: Reaction[]; onReact: (id: string) => void }) {
  if (!reactions?.length) return null
  return <div className="rp-reaction-list">{reactions.map(item => <button key={item.unified_id} type="button" className={item.has_reacted ? 'is-active' : ''} onClick={() => onReact(item.unified_id)}>
    {item.image_url && <img src={item.image_url} alt="" loading="lazy" />}<span>{item.total}</span>
  </button>)}</div>
}

function ReactionPicker({ labels, onPick, close }: { labels: Labels; onPick: (id: string) => void; close: () => void }) {
  const base = typeof window !== 'undefined' ? window.embedder?.('links.assets.emoji') || '' : ''
  return <div className="rp-emoji-picker" role="group" aria-label={labels.addReaction}>
    {smileysAndEmotionEmojis.emojis.slice(0, 45).map(item => <button key={item.unified} type="button" title={item.short_name} onClick={() => { onPick(item.unified.toLowerCase()); close() }}>
      <img src={`${base}/${item.image}`} alt={item.short_name} loading="lazy" />
    </button>)}
  </div>
}

function CommentItem({ comment, variant = 'root', preview = false, labels, translatedContent, translating, onReply, onDelete, onReact, onTranslate, requireAuth }: {
  comment: Comment; variant?: 'root' | 'reply'; preview?: boolean; labels: Labels
  translatedContent?: string; translating?: boolean
  onReply: (comment: Comment) => void; onDelete: (comment: Comment) => void
  onReact: (comment: Comment, reaction: string) => void; onTranslate: (comment: Comment) => void; requireAuth: () => boolean
}) {
  const [menu, setMenu] = useState(false)
  const [picker, setPicker] = useState(false)
  const replyName = variant === 'reply' ? comment.relations.parent?.user?.username || '' : ''
  const deleted = Boolean(comment.deleted)
  return <article className={`rp-comment rp-comment--${variant}${preview ? ' is-preview' : ''}`}>
    <Avatar user={comment.relations.user} size={variant === 'root' ? 'normal' : 'small'} />
    <div className="rp-comment-main">
      <header><strong>{comment.relations.user.name}</strong><time>{comment.date.time_ago}</time></header>
      {variant === 'root' && comment.has_parent && comment.relations.parent && <p className="rp-parent-preview"><b>↳ {comment.relations.parent.user.name}</b> {comment.relations.parent.content}</p>}
      <p className={`rp-comment-content${preview ? ' is-clamped' : ''}`}>
        {replyName && <span className="rp-reply-prefix">{labels.replyTo(replyName)} </span>}
        <span dangerouslySetInnerHTML={{ __html: md.renderInline(translatedContent || comment.content || '') }} />
      </p>
      {deleted && <span className="rp-deleted-comment">{labels.commentWasDeleted}</span>}
      {!deleted && !preview && <ReactionList reactions={comment.relations.reactions || []} onReact={reaction => onReact(comment, reaction)} />}
      {!deleted && !preview && <div className="rp-comment-actions">
        <button type="button" aria-label={labels.like} aria-pressed={isLiked(comment.relations.reactions)} className={isLiked(comment.relations.reactions) ? 'is-liked' : ''} onClick={() => onReact(comment, LIKE_ID)}><Icon name="heart" /></button>
        <button type="button" aria-label={labels.addReaction} onClick={() => setPicker(value => !value)}><Icon name="smile" /></button>
        <button type="button" onClick={() => onReply(comment)}>{labels.reply}</button>
        {comment.meta?.is_translatable && <button type="button" disabled={translating} onClick={() => onTranslate(comment)}>
          <Icon name="translate" />{translating ? labels.translating : translatedContent ? labels.showOriginal : labels.translate}
        </button>}
        {comment.meta?.permissions?.can_delete && <div className="rp-comment-menu-wrap">
          <button type="button" aria-label={labels.commentActions} aria-expanded={menu} onClick={() => setMenu(value => !value)}><Icon name="more" /></button>
          {menu && <div className="rp-menu rp-comment-menu" role="menu">
            <button role="menuitem" type="button" onClick={() => {
              void navigator.clipboard.writeText(comment.content).then(() => toast.success({ title: labels.postCopied })).catch(() => toast.error({ title: labels.actionFailed }))
              setMenu(false)
            }}><Icon name="copy" />{labels.copyComment}</button>
            <button role="menuitem" type="button" className="is-destructive" onClick={() => { setMenu(false); onDelete(comment) }}><Icon name="trash" />{labels.deleteComment}</button>
          </div>}
        </div>}
      </div>}
      {picker && <ReactionPicker labels={labels} onPick={reaction => { if (requireAuth()) onReact(comment, reaction); setPicker(false) }} close={() => setPicker(false)} />}
    </div>
  </article>
}

function ThreadView({ thread, labels, commentTranslations, translatingComment, onToggle, onLoadMore, onReply, onDelete, onReact, onTranslate, requireAuth }: {
  thread: Thread; labels: Labels; onToggle: () => void; onLoadMore: () => void
  commentTranslations: Record<string, string>; translatingComment: string | null
  onReply: (comment: Comment) => void; onDelete: (comment: Comment) => void
  onReact: (comment: Comment, reaction: string) => void; onTranslate: (comment: Comment) => void; requireAuth: () => boolean
}) {
  const shownReplies = thread.expanded ? thread.loaded : thread.previews
  const commentTranslationProps = (comment: Comment) => ({
    translatedContent: commentTranslations[String(comment.id)],
    translating: translatingComment === String(comment.id),
  })
  return <section className="rp-thread">
    <CommentItem comment={thread.root} {...commentTranslationProps(thread.root)} labels={labels} onReply={onReply} onDelete={onDelete} onReact={onReact} onTranslate={onTranslate} requireAuth={requireAuth} />
    {thread.total > 0 && <div className="rp-replies">
      <span className="rp-reply-rail" aria-hidden="true" />
      <div className="rp-replies-card">
        {!thread.expanded ? <>
          {shownReplies.map(comment => <CommentItem key={comment.id} comment={comment} variant="reply" preview labels={labels} onReply={onReply} onDelete={onDelete} onReact={onReact} onTranslate={onTranslate} requireAuth={requireAuth} />)}
          <button className="rp-replies-toggle" type="button" aria-expanded={false} onClick={onToggle}>
            {thread.total > thread.previews.length ? labels.totalReplies(thread.total) : labels.expandReplies}<span>⌄</span>
          </button>
        </> : <>
          <button className="rp-replies-heading" type="button" aria-expanded onClick={onToggle}>
            <span>{labels.allReplies(thread.total)}</span><span>{labels.collapseReplies} ⌃</span>
          </button>
          <div className="rp-replies-scroll">
            {thread.loaded.map(comment => <CommentItem key={comment.id} comment={comment} {...commentTranslationProps(comment)} variant="reply" labels={labels} onReply={onReply} onDelete={onDelete} onReact={onReact} onTranslate={onTranslate} requireAuth={requireAuth} />)}
            {thread.error && <button className="rp-replies-error" type="button" onClick={onLoadMore}>{labels.repliesLoadFailed}</button>}
            {(thread.loadingFirst || thread.loadingMore) && <span className="rp-small-loading" role="status">{labels.loading}</span>}
            {!thread.error && !thread.loadingFirst && !thread.loadingMore && thread.hasMore && <button className="rp-replies-toggle" type="button" onClick={onLoadMore}>{labels.viewMoreReplies(Math.max(0, thread.total - thread.loaded.length))} ⌄</button>}
          </div>
        </>}
      </div>
    </div>}
  </section>
}

function PostActionMenu({ post, labels, onAction }: { post: Post; labels: Labels; onAction: (action: string) => void }) {
  const item = (name: string, label: string, destructive = false) => (
    <GlassMenuItem key={name} destructive={destructive || undefined} onSelect={() => onAction(name)}>{label}</GlassMenuItem>
  )
  return <div className="rp-action-menu-wrap">
    <GlassMenu tempo="default">
      <GlassButtonGroup aria-label={labels.postActions} size="lg" className="rp-post-menu-group">
        <GlassMenuTrigger asChild>
          <GlassButtonGroupItem aria-label={labels.postActions} className="rp-post-menu-trigger"><Icon name="more" /></GlassButtonGroupItem>
        </GlassMenuTrigger>
      </GlassButtonGroup>
      <GlassMenuContent align="end" aria-label={labels.postActions} className="rp-glass-post-menu">
        {item('reaction', labels.addReaction)}
        {post.meta.is_translatable && item('translate', labels.translate)}
        {item('quote', labels.quotePost)}
        {item('mention', labels.mentionAuthor(`@${post.relations.user.name}`))}
        {item('collection', labels.collectionAdd)}
        {item('bookmark', post.meta.activity?.bookmarked ? labels.unbookmark : labels.bookmark)}
        {post.meta.permissions?.can_pin && item('pin', post.meta.profile_pinned ? labels.unpin : labels.pin)}
        {item('share', labels.share)}
        {item('link', labels.copyLink)}
        {post.content && item('content', labels.copyText)}
        {post.meta.permissions?.can_report && item('report', labels.reportPost, true)}
        {post.meta.permissions?.can_delete && item('delete', labels.deletePost, true)}
      </GlassMenuContent>
    </GlassMenu>
    <span className="rp-post-menu-mark" aria-hidden="true"><Icon name="more" /></span>
  </div>
}

function CollectionDialog({ postId, labels, close }: { postId: Id; labels: Labels; close: () => void }) {
  const [items, setItems] = useState<any[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [title, setTitle] = useState('')
  const [creating, setCreating] = useState(false)
  const [saving, setSaving] = useState('')
  const load = useCallback(async () => {
    setLoading(true); setError('')
    try { const response = await colibriAPI().collections().params({ page: 1, per_page: 100 }).getFrom(''); setItems(response.data.data || []) }
    catch (requestError) { setError(message(requestError, labels.collectionLoadFailed)) }
    finally { setLoading(false) }
  }, [labels.collectionLoadFailed])
  useEffect(() => { void load() }, [load])
  const add = async (slug: string) => {
    setSaving(slug); setError('')
    try {
      await colibriAPI().collections().sendTo(`${encodeURIComponent(slug)}/posts/${postId}`)
      toast.success({ title: labels.collectionAdded }); close()
    } catch (requestError) { setError(message(requestError, labels.collectionFailed)) }
    finally { setSaving('') }
  }
  const create = async (event: FormEvent) => {
    event.preventDefault()
    if (!title.trim() || saving) return
    setSaving('new'); setError('')
    try {
      const response = await colibriAPI().collections().with({ title: title.trim(), visibility: 'private' }).sendTo('')
      await colibriAPI().collections().sendTo(`${encodeURIComponent(response.data.data.slug)}/posts/${postId}`)
      toast.success({ title: labels.collectionAdded }); close()
    } catch (requestError) { setError(message(requestError, labels.collectionFailed)) }
    finally { setSaving('') }
  }
  return <div className="rp-dialog-scrim" role="presentation" onMouseDown={event => { if (event.target === event.currentTarget && !saving) close() }}>
    <section className="rp-dialog" role="dialog" aria-modal="true" aria-labelledby="rp-collection-title">
      <header><h2 id="rp-collection-title">{labels.collectionAdd}</h2><button type="button" className="rp-icon-button" aria-label={labels.cancel} onClick={close}><Icon name="close" /></button></header>
      {loading ? <p className="rp-dialog-message">{labels.loading}</p> : error && !items.length ? <div className="rp-dialog-message"><p role="alert">{error}</p><button type="button" onClick={() => void load()}>{labels.retry}</button></div> :
        <div className="rp-collection-list">{items.map(item => <button type="button" key={item.id} disabled={Boolean(saving)} onClick={() => void add(item.slug)}><Icon name="folder" /><span><strong>{item.title}</strong><small>{item.posts_count || 0} {labels.collectionPosts}</small></span>{saving === item.slug ? '…' : '+'}</button>)}
          {!items.length && !creating && <p>{labels.collectionNoCollections}</p>}
        </div>}
      {creating ? <form className="rp-collection-form" onSubmit={create}><input autoFocus maxLength={255} value={title} onChange={event => setTitle(event.target.value)} placeholder={labels.collectionTitle} aria-label={labels.collectionTitle} /><button type="submit" disabled={!title.trim() || Boolean(saving)}>{labels.collectionCreateAndAdd}</button><button type="button" onClick={() => setCreating(false)}>{labels.cancel}</button></form>
        : <button type="button" className="rp-create-collection" onClick={() => setCreating(true)}>＋ {labels.collectionCreate}</button>}
      {error && items.length > 0 && <p className="rp-inline-error" role="alert">{error}</p>}
    </section>
  </div>
}

export default function PublicationDetailPage(props: Props) {
  const { hashId, labels } = props
  const requireAuth = useAuthAction(props)
  const [post, setPost] = useState<Post | null>(null)
  const [threads, setThreads] = useState<Thread[]>([])
  const [loading, setLoading] = useState(true)
  const [loadError, setLoadError] = useState(false)
  const [commentsLoading, setCommentsLoading] = useState(false)
  const [commentsError, setCommentsError] = useState(false)
  const [noMoreComments, setNoMoreComments] = useState(false)
  const [commentText, setCommentText] = useState('')
  const [replyTarget, setReplyTarget] = useState<Comment | null>(null)
  const [submitting, setSubmitting] = useState(false)
  const [picker, setPicker] = useState(false)
  const [reactionPicker, setReactionPicker] = useState(false)
  const [shareOpen, setShareOpen] = useState(false)
  const [collectionOpen, setCollectionOpen] = useState(false)
  const [bookmarking, setBookmarking] = useState(false)
  const [pinning, setPinning] = useState(false)
  const [reacting, setReacting] = useState(false)
  const [translatingPost, setTranslatingPost] = useState(false)
  const [translatedPost, setTranslatedPost] = useState('')
  const [postTranslated, setPostTranslated] = useState(false)
  const [commentTranslations, setCommentTranslations] = useState<Record<string, string>>({})
  const [translatingComment, setTranslatingComment] = useState<string | null>(null)
  const [poll, setPoll] = useState<any>(null)
  const generation = useRef(0)
  const loadingRoots = useRef(false)
  const sentinel = useRef<HTMLDivElement>(null)
  const editor = useRef<HTMLTextAreaElement>(null)
  const postLink = `${props.baseUrl.replace(/\/?$/, '/') }publication/${hashId}`
  const publisher = post?.relations.user

  const makeThread = (root: Comment): Thread => ({
    root, previews: root.relations?.preview_replies || [], loaded: [], total: root.replies_total || 0,
    expanded: false, loadingFirst: false, loadingMore: false, error: false, cursor: 0,
    hasMore: false, firstLoaded: false,
  })

  const fetchInitial = useCallback(async () => {
    const token = ++generation.current
    setLoading(true); setLoadError(false); setCommentsLoading(false); setCommentsError(false); setNoMoreComments(false)
    setThreads([]); setPost(null); setPoll(null); setCommentText(''); setReplyTarget(null)
    const api = props.isGuest ? colibriAPI().guest() : colibriAPI().userTimeline()
    try {
      const response = await api.params({ threaded: 1 }).getFrom(`post/${encodeURIComponent(hashId)}`)
      if (token !== generation.current) return
      const data = response.data.data
      setPost(data.post)
      setPoll(data.post.relations?.poll || null)
      setThreads((data.comments || []).map(makeThread))
      setLoading(false)
    } catch (error: any) {
      if (token !== generation.current) return
      setLoading(false); setLoadError(true)
      const ageGateUrl = error?.response?.data?.age_gate_url
      if (ageGateUrl) { window.location.assign(ageGateUrl); return }
      if (error?.response?.status === 404) {
        props.navigate({ name: 'error_404', params: { pathMatch: props.path.substring(1).split('/') }, query: props.query, hash: window.location.hash })
      }
    }
  }, [hashId, props.isGuest, props.authCheck, props.path, props.query, props.navigate])

  useEffect(() => {
    void fetchInitial()
    return () => { generation.current++ }
  }, [fetchInitial])

  useEffect(() => {
    const onLogin = () => { void fetchInitial() }
    props.emit('publication-detail:mounted')
    // The event bus is shared with Vue. This module is explicitly tied to the desktop page.
    const { colibriEventBus } = requireEventBus()
    colibriEventBus.on('auth:login-succeeded', onLogin)
    return () => colibriEventBus.off('auth:login-succeeded', onLogin)
  }, [fetchInitial, props.emit])

  const fetchRootPage = useCallback(async () => {
    if (!post || commentsLoading || noMoreComments || loadingRoots.current || !threads.length) return
    const token = generation.current
    const cursor = Math.min(...threads.map(thread => Number(thread.root.id)))
    if (!cursor) return
    loadingRoots.current = true; setCommentsLoading(true); setCommentsError(false)
    try {
      const api = props.isGuest ? colibriAPI().guest() : colibriAPI().userTimeline()
      const response = await api.params({ cursor, threaded: 1 }).getFrom(`post/${encodeURIComponent(hashId)}/comments`)
      if (token !== generation.current) return
      const incoming: Comment[] = response.data.data || []
      if (!incoming.length) setNoMoreComments(true)
      else setThreads(current => {
        const seen = new Set(current.map(thread => String(thread.root.id)))
        return [...current, ...incoming.filter(item => !seen.has(String(item.id))).map(makeThread)]
      })
    } catch { if (token === generation.current) setCommentsError(true) }
    finally {
      if (token === generation.current) { setCommentsLoading(false); loadingRoots.current = false }
    }
  }, [post, commentsLoading, noMoreComments, threads, props.isGuest, hashId])

  useEffect(() => {
    if (!sentinel.current || loading || noMoreComments || commentsError || !threads.length || typeof IntersectionObserver === 'undefined') return
    const observer = new IntersectionObserver(([entry]) => { if (entry.isIntersecting) void fetchRootPage() }, { rootMargin: '300px' })
    observer.observe(sentinel.current)
    return () => observer.disconnect()
  }, [fetchRootPage, loading, noMoreComments, commentsError, threads.length])

  const fetchReplies = async (rootId: Id, first: boolean) => {
    const currentThread = threads.find(item => String(item.root.id) === String(rootId))
    if (!currentThread || currentThread.loadingFirst || currentThread.loadingMore) return
    const totalToShow = currentThread.total
    if (first && totalToShow <= currentThread.previews.length) {
      setThreads(items => items.map(item => String(item.root.id) === String(rootId)
        ? { ...item, loaded: [...item.previews], firstLoaded: true, hasMore: false } : item))
      return
    }
    const cursor = first ? 0 : currentThread.cursor
    setThreads(items => items.map(item => String(item.root.id) === String(rootId)
      ? { ...item, loadingFirst: first, loadingMore: !first, error: false } : item))
    try {
      const api = props.isGuest ? colibriAPI().guest() : colibriAPI().userTimeline()
      const response = await api.params(first ? {} : { cursor }).getFrom(`post/comment/${rootId}/replies`)
      const incoming: Comment[] = response.data.data || []
      setThreads(items => items.map(item => {
        if (String(item.root.id) !== String(rootId)) return item
        const all = first ? incoming : [...item.loaded, ...incoming]
        const merged = all.filter((reply, index) => all.findIndex(other => String(other.id) === String(reply.id)) === index)
        const total = response.data.meta?.total ?? item.total
        const lastCursor = incoming.length ? Math.min(...incoming.map(reply => Number(reply.id))) : item.cursor
        return {
          ...item, loaded: merged, total, cursor: lastCursor, firstLoaded: true,
          hasMore: merged.length < total && incoming.length > 0, loadingFirst: false, loadingMore: false, error: false,
        }
      }))
    } catch {
      setThreads(items => items.map(item => String(item.root.id) === String(rootId)
        ? { ...item, loadingFirst: false, loadingMore: false, error: true } : item))
    }
  }

  const toggleExpand = (rootId: Id) => {
    const thread = threads.find(item => String(item.root.id) === String(rootId))
    if (!thread) return
    if (thread.expanded) setThreads(items => items.map(item => String(item.root.id) === String(rootId) ? { ...item, expanded: false } : item))
    else {
      setThreads(items => items.map(item => String(item.root.id) === String(rootId) ? { ...item, expanded: true } : item))
      if (!thread.firstLoaded) void fetchReplies(rootId, true)
    }
  }

  const findComment = (id: Id) => {
    for (const thread of threads) {
      if (String(thread.root.id) === String(id)) return thread.root
      const comment = [...thread.previews, ...thread.loaded].find(item => String(item.id) === String(id))
      if (comment) return comment
    }
    return null
  }

  const applyCommentReactions = (id: Id, reactions: Reaction[]) => {
    setThreads(items => items.map(thread => {
      const update = (item: Comment) => String(item.id) === String(id) ? { ...item, relations: { ...item.relations, reactions } } : item
      return {
        ...thread,
        root: update(thread.root),
        previews: thread.previews.map(update),
        loaded: thread.loaded.map(update),
      }
    }))
  }

  const reactToPost = async (unifiedId: string) => {
    if (!post || reacting || !requireAuth()) return
    setReacting(true); setReactionPicker(false)
    try {
      const response = await colibriAPI().userTimeline().with({ unified_id: unifiedId, post_id: post.id }).sendTo('post/reaction/add')
      setPost(current => current ? { ...current, relations: { ...current.relations, reactions: response.data.data } } : current)
    } catch (error) { toast.error({ title: message(error, labels.actionFailed) }) }
    finally { setReacting(false) }
  }

  const reactToComment = async (comment: Comment, unifiedId: string) => {
    if (!requireAuth()) return
    try {
      const response = await colibriAPI().userTimeline().with({ unified_id: unifiedId, comment_id: comment.id }).sendTo('comment/reaction/add')
      applyCommentReactions(comment.id, response.data.data)
    } catch (error) { toast.error({ title: message(error, labels.actionFailed) }) }
  }

  const toggleBookmark = async () => {
    if (!post || bookmarking || !requireAuth()) return
    setBookmarking(true)
    try {
      const response = await colibriAPI().userTimeline().with({ id: post.id }).sendTo('post/bookmarks/add')
      const bookmarked = Boolean(response.data.data.bookmarked)
      setPost(current => current ? { ...current, meta: { ...current.meta, activity: { ...current.meta.activity, bookmarked } } } : current)
      toast.success({ title: bookmarked ? labels.postBookmarked : labels.postUnbookmarked })
    } catch (error) { toast.error({ title: message(error, labels.actionFailed) }) }
    finally { setBookmarking(false) }
  }

  const togglePin = async () => {
    if (!post || pinning || !requireAuth()) return
    setPinning(true)
    try {
      const response = await colibriAPI().userProfile().with({ pinned: !post.meta.profile_pinned }).putTo(`profile/posts/${post.id}/pin`)
      setPost(current => current ? { ...current, meta: { ...current.meta, profile_pinned: response.data.data.profile_pinned } } : current)
      props.emit('profile:pin-changed', response.data.data)
    } catch (error) { toast.error({ title: message(error, labels.actionFailed) }) }
    finally { setPinning(false) }
  }

  const translatePost = async () => {
    if (!post || translatingPost || !requireAuth()) return
    if (postTranslated) { setPostTranslated(false); setTranslatedPost(''); return }
    setTranslatingPost(true)
    try {
      const result = await colibriTranslator().translate(post.content, 'auto', props.locale, post.id)
      if (result) { setTranslatedPost(result.text || ''); setPostTranslated(true) }
    } catch (error) {
      toast.error({ title: message(error, labels.actionFailed) })
    } finally {
      setTranslatingPost(false)
    }
  }

  const translateComment = async (comment: Comment) => {
    if (!requireAuth()) return
    const key = String(comment.id)
    if (commentTranslations[key]) { setCommentTranslations(current => { const next = { ...current }; delete next[key]; return next }); return }
    setTranslatingComment(key)
    try {
      const result = await colibriTranslator().translate(comment.content, 'auto', props.locale)
      if (result) setCommentTranslations(current => ({ ...current, [key]: result.text || '' }))
    } catch (error) {
      toast.error({ title: message(error, labels.actionFailed) })
    } finally {
      setTranslatingComment(null)
    }
  }

  const deleteComment = (comment: Comment) => {
    if (!requireAuth()) return
    props.emit('confirmation-modal:open', {
      title: labels.deleteCommentTitle, description: labels.deleteCommentDescription,
      onConfirm: async () => {
        try {
          const response = await colibriAPI().userTimeline().with({ id: comment.id }).delete('post/comment/delete')
          const count = response.data.data.post.comments_count
          setPost(current => current ? { ...current, comments_count: count } : current)
          setThreads(current => {
            if (current.some(item => String(item.root.id) === String(comment.id))) return current.filter(item => String(item.root.id) !== String(comment.id))
            return current.map(item => {
              const had = [...item.previews, ...item.loaded].some(reply => String(reply.id) === String(comment.id))
              const previews = item.previews.filter(reply => String(reply.id) !== String(comment.id))
              const loaded = item.loaded.filter(reply => String(reply.id) !== String(comment.id))
              return had ? { ...item, previews: !item.expanded && item.firstLoaded && previews.length < PREVIEW_LIMIT ? loaded.slice(0, PREVIEW_LIMIT) : previews,
                loaded, total: Math.max(0, item.total - 1), hasMore: loaded.length < Math.max(0, item.total - 1) } : item
            })
          })
          toast.success({ title: labels.commentDeleted })
        } catch (error) { toast.error({ title: message(error, labels.actionFailed) }) }
      },
    })
  }

  const deletePost = () => {
    if (!post || !requireAuth()) return
    props.emit('confirmation-modal:open', {
      title: labels.deletePostTitle, description: labels.deletePostDescription,
      onConfirm: async () => {
        try {
          await colibriAPI().userTimeline().with({ id: post.id }).delete('post/delete')
          props.emit('timeline:post-deleted', post.id)
          props.navigate({ name: 'home_index' })
        } catch (error) { toast.error({ title: message(error, labels.actionFailed) }) }
      },
    })
  }

  const submitComment = async (event: FormEvent) => {
    event.preventDefault()
    if (!post || !commentText.trim() || submitting || !requireAuth()) return
    setSubmitting(true)
    try {
      const response = await colibriAPI().userTimeline().with({
        post_id: post.id, content: commentText.trim(), parent_id: replyTarget?.id || null,
      }).sendTo('post/comment/create')
      const created: Comment = response.data.data.comment
      const count = response.data.data.post.comments_count
      setPost(current => current ? { ...current, comments_count: count } : current)
      setThreads(current => {
        if (!created.parent_id) return [makeThread(created), ...current]
        const threadIndex = current.findIndex(thread => String(thread.root.id) === String(created.root_id))
        if (threadIndex < 0) return current
        return current.map((thread, index) => index !== threadIndex ? thread : {
          ...thread, total: thread.total + 1, previews: [created, ...thread.previews].slice(0, PREVIEW_LIMIT),
          loaded: thread.firstLoaded && !thread.loaded.some(reply => String(reply.id) === String(created.id)) ? [created, ...thread.loaded] : thread.loaded,
        })
      })
      if (created.parent_id && !currentThreadExists(created.root_id, threads)) void fetchInitial()
      setCommentText(''); setReplyTarget(null); setPicker(false)
      if (editor.current) editor.current.style.height = '32px'
    } catch (error) { toast.error({ title: message(error, labels.actionFailed) }) }
    finally { setSubmitting(false) }
  }

  const startReply = (comment: Comment) => {
    if (!requireAuth()) return
    setReplyTarget(comment)
    setTimeout(() => { editor.current?.focus(); editor.current?.scrollIntoView({ block: 'center', behavior: 'smooth' }) }, 0)
  }

  const selectPostAction = (action: string) => {
    if (!post) return
    if (['reaction', 'bookmark', 'pin', 'quote', 'mention', 'collection', 'translate'].includes(action) && !requireAuth()) return
    switch (action) {
      case 'reaction': setReactionPicker(value => !value); break
      case 'bookmark': void toggleBookmark(); break
      case 'pin': void togglePin(); break
      case 'quote': props.emit('post-editor:open', { quotePostId: post.id }); break
      case 'mention': props.emit('post-editor:open', { mentionName: post.relations.user.username }); break
      case 'collection': setCollectionOpen(true); break
      case 'translate': void translatePost(); break
      case 'share':
        if (!requireAuth()) return
        setShareOpen(value => !value)
        if (!shareOpen) colibriAPI().userTimeline().with({ post_id: post.id }).sendTo('post/share').catch(() => {})
        break
      case 'link': void navigator.clipboard.writeText(postLink).then(() => toast.success({ title: labels.linkCopied })).catch(() => toast.error({ title: labels.actionFailed })); break
      case 'content': void navigator.clipboard.writeText(postTranslated ? translatedPost : post.content).then(() => toast.success({ title: labels.postCopied })).catch(() => toast.error({ title: labels.actionFailed })); break
      case 'report': props.emit('report:open', { type: 'post', reportableId: post.id }); break
      case 'delete': deletePost(); break
    }
  }

  const openLightbox = () => {
    if (!post || !post.relations.media?.length) return
    props.addLightbox({
      albumName: `${publisher?.name || ''} ${publisher?.caption || ''}`.trim(),
      date: post.date.iso,
      images: post.relations.media.map(item => item.source_url).filter((source): source is string => Boolean(source)),
    })
  }

  const updatePoll = (nextPoll: any) => {
    setPoll(nextPoll)
    setPost(current => current ? { ...current, relations: { ...current.relations, poll: nextPoll } } : current)
  }

  if (loading) return <main className="react-publication" aria-busy="true">
    <PageHeader title={labels.title} back={props.back} labels={labels} />
    <div className="rp-skeleton"><i /><div><b /><b /></div><span /><span /><span /></div>
  </main>

  if (loadError || !post) return <main className="react-publication">
    <PageHeader title={labels.title} back={props.back} labels={labels} />
    <section className="rp-state" role="alert"><strong>{labels.loadError}</strong><button type="button" className="rp-button" onClick={() => void fetchInitial()}>{labels.retry}</button></section>
  </main>

  const postReactions = post.relations.reactions || []
  const postLiked = isLiked(postReactions)
  const commentsCount = Number(post.comments_count?.raw || 0)
  const currentContent = postTranslated ? translatedPost : post.content
  const avatarPreviews = post.relations.comments || []

  return <main className="react-publication">
    <PageHeader title={labels.title} back={props.back} labels={labels} />
    <article className="rp-post">
      <header className="rp-post-head">
        <button type="button" className="rp-post-author" onClick={() => publisher?.username && props.navigate({ name: 'profile_index', params: { id: publisher.username } })}>
          <Avatar user={publisher} />
          <span className="rp-author-copy"><strong>{publisher?.name || ''}{publisher?.verified && <span className="rp-verified" aria-label="Verified">✓</span>}{post.is_ad && <em>{labels.ad}</em>}</strong>
            <small>@{publisher?.username}{publisher?.caption ? ` · ${publisher.caption}` : ''} · {post.date.time_ago}</small>
          </span>
        </button>
        <PostActionMenu post={post} labels={labels} onAction={selectPostAction} />
      </header>

      <div className="rp-post-body">
        <PostMedia post={post} labels={labels} onOpenLightbox={openLightbox} playAudio={props.playAudio} toggleAudio={props.toggleAudio} audioDataId={props.audioDataId} audioPlaying={props.audioPlaying} />
        {poll && <Poll poll={poll} postId={post.id} labels={labels} requireAuth={requireAuth} updatePoll={updatePoll} />}
        {post.meta.is_quoting && <Quote post={post.relations.quoted_post} labels={labels} navigate={props.navigate} />}
        {post.relations.link_snapshot && !post.meta.age_locked && <LinkSnapshot snapshot={post.relations.link_snapshot} />}
        {(post.content_rating && post.content_rating !== 'general' || (post.ai_generated && post.meta.ai_badge_visible)) && <div className="rp-badges">
          {post.content_rating && post.content_rating !== 'general' && <span>{post.content_rating}</span>}
          {post.ai_generated && post.meta.ai_badge_visible && <span>AI</span>}
        </div>}
        {currentContent && !post.meta.age_locked && <div className="rp-caption">
          <PostText content={currentContent} tags={post.relations.tags || []} labels={labels} onNavigate={props.navigatePath} />
          {post.meta.is_translatable && <button type="button" className="rp-text-toggle" disabled={translatingPost} onClick={() => void translatePost()}>{translatingPost ? labels.translating : postTranslated ? labels.showOriginal : labels.translate}</button>}
        </div>}
        {post.is_ad && post.ad?.target_url && <a className="rp-ad-cta" href={post.ad.target_url} target="_blank" rel="nofollow sponsored noopener">{post.ad.cta_text || labels.openPost}<Icon name="external" /></a>}
        {post.collections?.length ? <div className="rp-collection-chips">{post.collections.map(item => <span key={item.slug || item.id}>{item.title || item.name}</span>)}</div> : null}
        <ReactionList reactions={postReactions} onReact={reaction => void reactToPost(reaction)} />
        <div className="rp-post-actions" role="group" aria-label={labels.postActions}>
          <div className="rp-action-anchor">
            <button type="button" disabled={reacting} aria-label={labels.like} aria-pressed={postLiked} className={postLiked ? 'is-liked' : ''} onClick={() => void reactToPost(LIKE_ID)}><Icon name="heart" />{postReactions.find(item => item.unified_id === LIKE_ID)?.total ? <span>{postReactions.find(item => item.unified_id === LIKE_ID)?.total}</span> : null}</button>
          </div>
          <div className="rp-action-anchor">
            <button type="button" aria-label={labels.addReaction} aria-expanded={reactionPicker} onClick={() => { if (requireAuth()) setReactionPicker(value => !value) }}><Icon name="smile" /></button>
            {reactionPicker && <ReactionPicker labels={labels} onPick={reaction => void reactToPost(reaction)} close={() => setReactionPicker(false)} />}
          </div>
          <button type="button" aria-label={labels.comments} onClick={() => { if (!requireAuth()) return; editor.current?.focus(); editor.current?.scrollIntoView({ block: 'center', behavior: 'smooth' }) }}><Icon name="message" /><span>{commentsCount}</span></button>
          <div className="rp-action-anchor">
            <button type="button" aria-label={labels.share} aria-expanded={shareOpen} onClick={() => selectPostAction('share')}><Icon name="share" /></button>
            {shareOpen && <SharePopover labels={labels} link={postLink} options={props.sharingOptions} close={() => setShareOpen(false)} />}
          </div>
          <div className="rp-comment-preview">
            <div className="rp-avatar-stack">{avatarPreviews.slice(0, 3).map(item => <Avatar key={item.id} user={{ name: '', username: '', avatar_url: item.user?.avatar_url }} size="small" />)}</div>
            <span>{commentsCount ? labels.showAllComments || labels.comments : labels.leaveComment}</span>
          </div>
          <button type="button" disabled={bookmarking} aria-label={post.meta.activity?.bookmarked ? labels.unbookmark : labels.bookmark} aria-pressed={Boolean(post.meta.activity?.bookmarked)} className={post.meta.activity?.bookmarked ? 'is-active' : ''} onClick={() => void toggleBookmark()}><Icon name="bookmark" /></button>
          <button type="button" className="rp-views" title={labels.views(post.views_count?.raw || 0)}
            onClick={() => toast({ title: labels.views(post.views_count?.raw || 0) })}>
            <span>{post.views_count?.formatted || 0}</span>
          </button>
        </div>
      </div>
    </article>

    <CreatorGiftBox postId={post.id} isGuest={props.isGuest} requestGate={props.requestGate} />
    <section className="rp-collection-actions">
      <GlassButton size="md" material="tinted" onClick={() => {
        if (requireAuth()) setCollectionOpen(true)
      }}>{labels.collectionAdd}</GlassButton>
    </section>

    <section className="rp-comments" aria-labelledby="rp-comments-title">
      <h2 id="rp-comments-title">{labels.commentsHeading}</h2>
      {!props.isGuest ? <form className="rp-editor" onSubmit={submitComment} aria-busy={submitting}>
        {replyTarget && <div className="rp-replying"><span><b>{replyTarget.relations.user.name}</b> · {replyTarget.date.time_ago}<small>{replyTarget.content}</small></span><button type="button" aria-label={labels.cancel} onClick={() => setReplyTarget(null)}><Icon name="close" /></button></div>}
        <div className="rp-editor-row"><Avatar user={props.user ? { ...props.user, avatar_url: props.user.avatarUrl } : undefined} />
          <textarea ref={editor} value={commentText} rows={1} placeholder={labels.commentPlaceholder} aria-label={labels.commentPlaceholder} onChange={event => {
            setCommentText(event.target.value)
            event.currentTarget.style.height = '32px'
            event.currentTarget.style.height = `${Math.min(event.currentTarget.scrollHeight, 288)}px`
          }} onKeyDown={event => { if (event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); event.currentTarget.form?.requestSubmit() } }} />
          <div className="rp-editor-tools"><div className="rp-action-anchor">
            <button type="button" aria-label={labels.addReaction} aria-expanded={picker} onClick={() => setPicker(value => !value)}><Icon name="smile" /></button>
            {picker && <ReactionPicker labels={labels} onPick={emoji => {
              const field = editor.current
              if (!field) { setCommentText(value => value + `:${emoji}:`); return }
              const start = field.selectionStart, end = field.selectionEnd
              const insertion = emojiToCharacter(emoji)
              const next = commentText.slice(0, start) + insertion + commentText.slice(end)
              setCommentText(next)
              requestAnimationFrame(() => { field.focus(); field.setSelectionRange(start + insertion.length, start + insertion.length) })
              setPicker(false)
            }} close={() => setPicker(false)} />}
          </div><button type="submit" aria-label={labels.leaveComment} disabled={!commentText.trim() || submitting}><Icon name="send" /></button></div>
        </div>
      </form> : <button type="button" className="rp-gate" onClick={props.requestGate}>{labels.gateCaption}</button>}
      <div className="rp-comment-count">{labels.commentCount(commentsCount)}</div>

      {threads.length ? <div className="rp-thread-list">
        {threads.map(thread => <ThreadView key={thread.root.id} thread={thread} labels={labels}
          commentTranslations={commentTranslations} translatingComment={translatingComment}
          onToggle={() => toggleExpand(thread.root.id)}
          onLoadMore={() => void fetchReplies(thread.root.id, !thread.firstLoaded)} onReply={startReply} onDelete={deleteComment}
          onReact={(comment, reaction) => void reactToComment(comment, reaction)} onTranslate={comment => void translateComment(comment)} requireAuth={requireAuth} />)}
        {commentsLoading && <div className="rp-load-indicator" role="status">{labels.loading}</div>}
      </div> : <p className="rp-empty-comments">{labels.emptyComments}</p>}
      {commentsError && <div className="rp-comments-error" role="alert"><span>{labels.loadError}</span><button type="button" disabled={commentsLoading} onClick={() => void fetchRootPage()}>{labels.retry}</button></div>}
      {threads.length > 0 && !noMoreComments && <div className="rp-load-more"><button type="button" className="rp-button" disabled={commentsLoading} onClick={() => void fetchRootPage()}>{commentsLoading ? labels.loading : commentsError ? labels.retry : labels.loadMore}</button></div>}
      <div ref={sentinel} aria-hidden="true" />
    </section>
    {collectionOpen && <CollectionDialog postId={post.id} labels={labels} close={() => setCollectionOpen(false)} />}
  </main>
}

function emojiToCharacter(unified: string) {
  try { return String.fromCodePoint(...unified.split('-').map(part => parseInt(part, 16))) }
  catch { return '' }
}

function currentThreadExists(rootId: Id | null | undefined, threads: Thread[]) {
  return Boolean(rootId && threads.some(thread => String(thread.root.id) === String(rootId)))
}

function requireEventBus() {
  return { colibriEventBus: (globalThis as any).__colibriEventBus || eventBusImport }
}

import { colibriEventBus as eventBusImport } from '@/kernel/events/bus/index.js'

function PageHeader({ title, back, labels }: { title: string; back: () => void; labels: Labels }) {
  return <header className="rp-page-header">
    <button type="button" className="rp-back" aria-label={labels.back} onClick={back}><Icon name="back" /></button>
    <h1>{title}</h1>
  </header>
}

function SharePopover({ labels, link, options, close }: { labels: Labels; link: string; options: Props['sharingOptions']; close: () => void }) {
  return <div className="rp-share-popover" role="dialog" aria-label={labels.shareTitle}>
    <strong>{labels.shareTitle}</strong>
    <div className="rp-share-options">{options.map((option, index) => <a key={`${option.name}-${index}`} href={`${option.url}${encodeURIComponent(link)}`} target="_blank" rel="noopener noreferrer" onClick={close}>{option.name}<Icon name="external" /></a>)}</div>
    <button type="button" onClick={() => void navigator.clipboard.writeText(link).then(() => { toast.success({ title: labels.shareCopied }); close() }).catch(() => toast.error({ title: labels.actionFailed }))}>{labels.copy}</button>
  </div>
}

function LinkSnapshot({ snapshot }: { snapshot: any }) {
  return <article className="rp-link-snapshot">
    {snapshot.metadata?.preview_image_base64 && <img src={snapshot.metadata.preview_image_base64} alt="" loading="lazy" />}
    <div><strong>{snapshot.title}</strong>{snapshot.description && <p>{snapshot.description}</p>}<a href={snapshot.url} target="_blank" rel="noopener noreferrer">{snapshot.url}<Icon name="external" /></a></div>
  </article>
}
