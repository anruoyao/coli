import { useEffect, useMemo, useRef, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassTabs } from '@glass/glass-tabs'
import {
  GlassDropdownMenu,
  GlassDropdownMenuContent,
  GlassDropdownMenuItem,
  GlassDropdownMenuSeparator,
  GlassDropdownMenuTrigger,
} from '@glass/glass-dropdown-menu'
import { colibriEventBus } from '@/kernel/events/bus/index.js'
import BRD from '@/kernel/websockets/brd/index.js'
import { mdInlineRenderer } from '@/kernel/helpers/md/index.js'
import { colibriTranslator } from '@/kernel/services/translator/index.js'
import { useLightboxStore } from '@D/store/lightbox/lightbox.store.js'
import { smileysAndEmotionEmojis } from '@/assets/emojis/apple/categories/smileys-and-emotions.js'
import { notifyError, notifySuccess, t } from './api'
import { createTypingSender, subscribeMessengerChat, type MessengerConnection } from './realtime'
import type {
  ChatListItem,
  ChatRequest,
  ConfirmPayload,
  MessageData,
  MessengerLabels,
  MessengerUser,
  Participant,
  Reaction,
} from './types'

export function Icon({
  name,
  className = '',
  size = 'normal',
}: {
  name: string
  className?: string
  size?: 'small' | 'normal' | 'large'
}) {
  const paths: Record<string, React.ReactNode> = {
    back: <><path d="m14.5 5-7 7 7 7" /><path d="M8 12h12" /></>,
    close: <><path d="m6 6 12 12M18 6 6 18" /></>,
    search: <><circle cx="10.8" cy="10.8" r="6.8" /><path d="m16 16 5 5" /></>,
    plus: <><path d="M12 5v14M5 12h14" /></>,
    archive: <><path d="M4 7h16v13H4z" /><path d="M3 4h18v3H3zM9 11h6" /></>,
    inbox: <><path d="M4 5h16v14H4z" /><path d="M4 14h4l2 2h4l2-2h4" /></>,
    chat: <><path d="M20 11.5a7.5 7.5 0 0 1-8 7.5 9 9 0 0 1-3.5-.7L4 20l1.5-4A7.2 7.2 0 0 1 4 11.5 7.5 7.5 0 0 1 12 4a7.5 7.5 0 0 1 8 7.5Z" /><path d="M8 11.5h.01M12 11.5h.01M16 11.5h.01" /></>,
    group: <><circle cx="9" cy="8" r="3" /><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3 3 0 0 1 0 6M17 14a6 6 0 0 1 4.5 6" /></>,
    more: <><circle cx="5" cy="12" r="1.1" /><circle cx="12" cy="12" r="1.1" /><circle cx="19" cy="12" r="1.1" /></>,
    info: <><circle cx="12" cy="12" r="9" /><path d="M12 10v6M12 7h.01" /></>,
    send: <><path d="m21 3-7.4 18-3.7-7.9L2 9.5 21 3Z" /><path d="M10 13.5 21 3" /></>,
    image: <><rect x="3" y="4" width="18" height="16" rx="2" /><circle cx="8.5" cy="9" r="1.4" /><path d="m4 17 5-5 3 3 2-2 6 5" /></>,
    smile: <><circle cx="12" cy="12" r="9" /><path d="M8 14s1.3 2 4 2 4-2 4-2M9 9h.01M15 9h.01" /></>,
    reply: <><path d="m10 8-5 4 5 4" /><path d="M6 12h7a5 5 0 0 1 5 5v1" /></>,
    heart: <path d="M20.8 8.6c0 5.4-8.8 10.2-8.8 10.2S3.2 14 3.2 8.6A4.4 4.4 0 0 1 12 6.4a4.4 4.4 0 0 1 8.8 2.2Z" />,
    copy: <><rect x="8" y="8" width="11" height="11" rx="2" /><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2" /></>,
    trash: <><path d="M4 7h16M10 11v6M14 11v6" /><path d="m6 7 1 13h10l1-13M9 7V4h6v3" /></>,
    translate: <><path d="M4 5h8M8 5v2a9 9 0 0 1-4 7M6 10c1.5 1.5 3 2.5 5 3" /><path d="M14 14h6M17 11l-4 9M15.5 17h4" /></>,
    check: <path d="m5 12 4 4L19 6" />,
    checkDouble: <><path d="m3 12 4 4 7-8" /><path d="m10 16 2 2 9-10" /></>,
    edit: <><path d="m4 20 4.5-1 10-10a2.1 2.1 0 0 0-3-3l-10 10L4 20Z" /><path d="m14 7 3 3" /></>,
    users: <><circle cx="9" cy="8" r="3" /><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 5a3 3 0 0 1 0 6M17 14a6 6 0 0 1 4.5 6" /></>,
    userPlus: <><circle cx="9" cy="8" r="3" /><path d="M2.5 20a6.5 6.5 0 0 1 13 0M19 8v6M16 11h6" /></>,
    userMinus: <><circle cx="9" cy="8" r="3" /><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 11h6" /></>,
    settings: <><circle cx="12" cy="12" r="3" /><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.7 1l-.3 1.9h-2.8l-.3-1.9a8 8 0 0 1-1.7-1l-1.7.7-1.4-2.4L7.3 15a7 7 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.7-1l.3-1.9h2.8l.3 1.9a8 8 0 0 1 1.7 1l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1-.1 2Z" /></>,
    eye: <><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z" /><circle cx="12" cy="12" r="2.5" /></>,
    external: <><path d="M14 4h6v6M20 4l-9 9" /><path d="M18 13v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h6" /></>,
    signal: <><path d="M3 17a13 13 0 0 1 18 0M6.5 13.5a8 8 0 0 1 11 0M10 10a3 3 0 0 1 4 0M12 20h.01" /></>,
  }

  const sizeClass = size === 'small' ? ' messenger-icon--small' : size === 'large' ? ' messenger-icon--large' : ''
  return (
    <svg className={`messenger-icon${sizeClass}${className ? ` ${className}` : ''}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      {paths[name] || paths.more}
    </svg>
  )
}

export function Avatar({ user, size = 'normal', alt = '' }: { user?: Pick<MessengerUser, 'name' | 'avatar_url' | 'avatarUrl'> | null; size?: 'small' | 'normal' | 'medium' | 'large'; alt?: string }) {
  const source = user?.avatar_url || user?.avatarUrl
  return source ? (
    <img className={`messenger-avatar messenger-avatar--${size}`} src={source} alt={alt || user?.name || ''} loading="lazy" />
  ) : (
    <span className={`messenger-avatar messenger-avatar--${size} messenger-avatar--empty`} aria-hidden="true">
      <Icon name="users" size="small" />
    </span>
  )
}

export function Verified({ verified }: { verified?: boolean }) {
  return verified ? <span className="messenger-verified" title={t('labels.verified', '已认证')}>✓</span> : null
}

export function CountBadge({ value }: { value?: number | string }) {
  if (!value || value === 0 || value === '0') return null
  return <span className="messenger-count">{value}</span>
}

export function LoadingRows({ count = 6 }: { count?: number }) {
  return (
    <div className="messenger-loading-list" aria-busy="true">
      {Array.from({ length: count }, (_, index) => (
        <div className="messenger-skeleton-row" key={index}>
          <span className="messenger-skeleton messenger-skeleton-avatar" />
          <span className="messenger-skeleton messenger-skeleton-copy" />
        </div>
      ))}
    </div>
  )
}

export function EmptyState({ title, description }: { title: string; description?: string }) {
  return (
    <div className="messenger-empty">
      <div className="messenger-empty-icon"><Icon name="chat" /></div>
      <strong>{title}</strong>
      {description ? <p>{description}</p> : null}
    </div>
  )
}

export function SearchField({
  value,
  onChange,
  placeholder,
  onClear,
}: {
  value: string
  onChange: (value: string) => void
  placeholder: string
  onClear?: () => void
}) {
  return (
    <label className="messenger-search">
      <Icon name="search" size="small" />
      <input
        type="search"
        value={value}
        placeholder={placeholder}
        onChange={event => onChange(event.target.value)}
        aria-label={placeholder}
      />
      {value && onClear ? (
        <button type="button" onClick={onClear} aria-label={t('pages.clear', '清除')}>
          <Icon name="close" size="small" />
        </button>
      ) : null}
    </label>
  )
}

export function SectionHeader({
  title,
  description,
  action,
  onBack,
}: {
  title: string
  description?: string
  action?: React.ReactNode
  onBack?: () => void
}) {
  return (
    <header className="messenger-section-header">
      <div className="messenger-section-header__copy">
        {onBack ? (
          <button type="button" className="messenger-icon-button" onClick={onBack} aria-label={t('pages.back', '返回')}>
            <Icon name="back" />
          </button>
        ) : null}
        <div>
          <h1>{title}</h1>
          {description ? <p>{description}</p> : null}
        </div>
      </div>
      {action}
    </header>
  )
}

export function ConnectionAlert({ labels, connected }: { labels: MessengerLabels; connected: boolean }) {
  if (connected) return null
  return (
    <div className="messenger-connection-alert" role="status">
      <Icon name="signal" />
      <span>{labels.wsUnavailable}</span>
    </div>
  )
}

export function ActionButton({
  icon,
  label,
  onClick,
  disabled = false,
  tone = 'normal',
}: {
  icon: string
  label: string
  onClick: () => void
  disabled?: boolean
  tone?: 'normal' | 'danger'
}) {
  return (
    <button type="button" className={`messenger-action-button messenger-action-button--${tone}`} onClick={onClick} disabled={disabled} aria-label={label} title={label}>
      <Icon name={icon} size="small" />
      <span>{label}</span>
    </button>
  )
}

export function useTypingChannel(chatIds: string[], connection: MessengerConnection) {
  const [typing, setTyping] = useState<Record<string, any>>({})
  const ids = [...new Set(chatIds.filter(Boolean))].sort().join('|')

  useEffect(() => {
    setTyping({})
    if (!connection.connected || !connection.echo || !ids) return undefined
    const timers = new Map<string, ReturnType<typeof setTimeout>>()
    const cleanups = ids.split('|').map(chatId => subscribeMessengerChat(connection.echo, chatId, {
      typing(event) {
        const timer = timers.get(chatId)
        if (timer) clearTimeout(timer)
        setTyping(current => ({ ...current, [chatId]: event?.data }))
        if (event?.data?.is_typing) {
          timers.set(chatId, setTimeout(() => {
            setTyping(current => ({ ...current, [chatId]: null }))
          }, 4000))
        }
      },
    }))
    return () => {
      cleanups.forEach(cleanup => cleanup())
      timers.forEach(timer => clearTimeout(timer))
    }
  }, [ids, connection.connected, connection.echo, connection.version])

  useEffect(() => {
    if (!connection.connected) setTyping({})
  }, [connection.connected])

  return typing
}

export function useMessageTyping(chatId: string, user: MessengerUser | null | undefined, connection: MessengerConnection) {
  const sender = useMemo(() => {
    if (!user || !connection.echo) return null
    return createTypingSender(connection, chatId, user)
  }, [chatId, connection.echo, user?.id, user?.name, user?.avatar_url, user?.avatarUrl])

  useEffect(() => () => sender?.stop(), [sender])
  useEffect(() => {
    if (!connection.connected) sender?.stop()
  }, [connection.connected, sender])

  return useCallback(() => sender?.start(), [sender])
}

export function confirmViaEventBus(payload: ConfirmPayload) {
  return new Promise<'confirm' | 'secondary' | 'cancel'>(resolve => {
    let settled = false
    const finish = (value: 'confirm' | 'secondary' | 'cancel') => {
      if (settled) return
      settled = true
      resolve(value)
    }

    colibriEventBus.emit('confirmation-modal:open', {
      ...payload,
      onConfirm: async () => {
        try {
          await payload.onConfirm?.()
        } finally {
          finish('confirm')
        }
      },
      onConfirmSecondary: async () => {
        try {
          await payload.onConfirmSecondary?.()
        } finally {
          finish('secondary')
        }
      },
      onCancel: () => {
        try {
          payload.onCancel?.()
        } finally {
          finish('cancel')
        }
      },
    })
  })
}

function reactionImage(unifiedId: string, emojiAssetBase?: string) {
  return `${emojiAssetBase || (globalThis as any).embedder?.('links.assets.emoji') || ''}/${unifiedId.toLowerCase()}.png`
}

export function ReactionPicker({
  onSelect,
  emojiAssetBase,
  labels,
}: {
  onSelect: (unifiedId: string) => void
  emojiAssetBase?: string
  labels: MessengerLabels
}) {
  const emojis = smileysAndEmotionEmojis.emojis.slice(0, 48)
  return (
    <div className="messenger-reaction-picker" role="menu" aria-label={labels.addReaction}>
      <div className="messenger-reaction-picker__title">{labels.addReaction}</div>
      <div className="messenger-reaction-grid">
        {emojis.map(emoji => (
          <button key={emoji.unified} type="button" onClick={() => onSelect(emoji.unified)} title={emoji.short_name}>
            <img src={reactionImage(emoji.unified, emojiAssetBase)} alt={emoji.short_name} loading="lazy" />
          </button>
        ))}
      </div>
    </div>
  )
}

export function ReactionList({ reactions, onSelect }: { reactions?: Reaction[]; onSelect: (unifiedId: string) => void }) {
  if (!reactions?.length) return null
  return (
    <div className="messenger-reaction-list">
      {reactions.map(reaction => (
        <button type="button" key={reaction.unified_id} onClick={() => reaction.unified_id && onSelect(reaction.unified_id)}>
          {reaction.image_url ? <img src={reaction.image_url} alt="" loading="lazy" /> : <span>☺</span>}
          <small>{reaction.total || 0}</small>
        </button>
      ))}
    </div>
  )
}

export function renderMessageMedia(message: MessageData, onOpenImage: () => void) {
  const media = message.relations?.media
  if (!media) return null
  if (message.type === 'image') {
    return (
      <button type="button" className="messenger-message-image" onClick={onOpenImage}>
        <img src={media.source_url || media.thumbnail_url} alt={media.name || 'image'} loading="lazy" />
      </button>
    )
  }
  if (message.type === 'audio') {
    return <audio className="messenger-message-audio" controls src={media.source_url} />
  }
  if (message.type === 'video_circle') {
    return <video className="messenger-message-video" controls poster={media.thumbnail_url} src={media.source_url} />
  }
  return null
}

export function MessageReplyQuote({ message, labels }: { message: any; labels: MessengerLabels }) {
  if (!message) return null
  const color = message.participant?.color || message.relations?.participant?.color || 'var(--messenger-accent)'
  return (
    <div className="messenger-reply-quote" style={{ '--reply-color': color } as React.CSSProperties}>
      <strong>{message.user?.name || message.relations?.user?.name || labels.reply}</strong>
      {message.type === 'image' ? <span>{labels.imageMessage}</span> : message.type === 'audio' ? <span>{labels.audioMessage}</span> : <span>{message.content || ''}</span>}
    </div>
  )
}

export function MessageActions({
  message,
  labels,
  onReply,
  onCopy,
  onDelete,
  onReaction,
  onTranslate,
  translated,
  onCancelTranslation,
}: {
  message: MessageData
  labels: MessengerLabels
  onReply: () => void
  onCopy: () => void
  onDelete: () => void
  onReaction: (unifiedId: string) => void
  onTranslate: () => void
  translated: boolean
  onCancelTranslation: () => void
}) {
  const [reactionOpen, setReactionOpen] = useState(false)
  const canAct = !message.meta?.is_deleted
  if (!canAct) return null
  return (
    <div className="messenger-message-actions">
      <button type="button" onClick={onReply} aria-label={labels.reply} title={labels.reply}><Icon name="reply" size="small" /></button>
      <div className="messenger-action-popover">
        <button type="button" onClick={() => setReactionOpen(open => !open)} aria-label={labels.addReaction} title={labels.addReaction}><Icon name="heart" size="small" /></button>
        {reactionOpen ? (
          <div className="messenger-reaction-popover">
            <ReactionPicker labels={labels} onSelect={reaction => { setReactionOpen(false); onReaction(reaction) }} />
          </div>
        ) : null}
      </div>
      <GlassDropdownMenu>
        <GlassDropdownMenuTrigger asChild>
          <button type="button" className="messenger-message-more" aria-label={labels.more || t('labels.more', '更多')} title={labels.more || t('labels.more', '更多')}><Icon name="more" size="small" /></button>
        </GlassDropdownMenuTrigger>
        <GlassDropdownMenuContent className="messenger-dropdown">
          <GlassDropdownMenuItem onSelect={() => setReactionOpen(true)}><Icon name="heart" size="small" />{labels.addReaction}</GlassDropdownMenuItem>
          {message.meta?.is_translatable ? (
            <GlassDropdownMenuItem onSelect={translated ? onCancelTranslation : onTranslate}><Icon name="translate" size="small" />{translated ? labels.showUntranslated : labels.translate}</GlassDropdownMenuItem>
          ) : null}
          <GlassDropdownMenuItem onSelect={onReply}><Icon name="reply" size="small" />{labels.reply}</GlassDropdownMenuItem>
          <GlassDropdownMenuItem onSelect={onCopy}><Icon name="copy" size="small" />{labels.copy}</GlassDropdownMenuItem>
          <GlassDropdownMenuSeparator />
          <GlassDropdownMenuItem destructive onSelect={onDelete}><Icon name="trash" size="small" />{labels.deleteMessage}</GlassDropdownMenuItem>
        </GlassDropdownMenuContent>
      </GlassDropdownMenu>
    </div>
  )
}

export function MessageBubble({
  message,
  compact,
  isSender,
  isSeen,
  labels,
  emojiAssetBase,
  onReply,
  onCopy,
  onDelete,
  onReaction,
}: {
  message: MessageData
  compact: boolean
  isSender: boolean
  isSeen: boolean
  labels: MessengerLabels
  emojiAssetBase?: string
  onReply: (message: MessageData) => void
  onCopy: (message: MessageData) => void
  onDelete: (message: MessageData) => void
  onReaction: (message: MessageData, unifiedId: string) => void
}) {
  const [translated, setTranslated] = useState(false)
  const [translatedText, setTranslatedText] = useState('')
  const [sourceLanguage, setSourceLanguage] = useState('')
  const [translating, setTranslating] = useState(false)
  const lightboxStore = useLightboxStore()
  const user = message.relations?.user
  const color = message.relations?.participant?.color || 'var(--messenger-accent)'
  const deleted = Boolean(message.meta?.is_deleted)
  const parent = message.relations?.parent
  const content = translated ? translatedText : message.content || ''

  const translate = async () => {
    if (translating || translated) return
    setTranslating(true)
    const result = await colibriTranslator().translate(message.content || '')
    if (result) {
      setTranslatedText(result.text || '')
      setSourceLanguage(result.sourceLanguage || '')
      setTranslated(true)
    }
    setTranslating(false)
  }

  const openImage = () => {
    const source = message.relations?.media?.source_url
    if (!source) return
    lightboxStore.add({
      albumName: user?.name || '',
      date: message.date?.iso || '',
      images: [source],
    })
  }

  return (
    <article
      className={`messenger-message${compact ? ' is-compact' : ''}${deleted ? ' is-deleted' : ''}`}
      onDoubleClick={() => !deleted && onReply(message)}
    >
      <div className="messenger-message__body">
        {compact ? <div className="messenger-message__avatar-spacer" /> : <Avatar user={user} size="small" />}
        <div className="messenger-message__content">
          {!compact ? <div className="messenger-message__author" style={{ color }}><strong>{user?.name}</strong><Verified verified={user?.verified} /></div> : null}
          {parent ? <MessageReplyQuote message={parent} labels={labels} /> : null}
          {translated && !deleted ? (
            <button type="button" className="messenger-translation-label" onClick={() => { setTranslated(false); setSourceLanguage(''); setTranslatedText('') }}>
              {sourceLanguage ? `${labels.showUntranslated} · ${sourceLanguage}` : labels.showUntranslated}
            </button>
          ) : null}
          {deleted ? (
            <p className="messenger-message__deleted">{labels.messageDeleted}</p>
          ) : (
            <div className="messenger-message__text" dangerouslySetInnerHTML={{ __html: mdInlineRenderer(content) }} />
          )}
          {!deleted ? renderMessageMedia(message, openImage) : null}
          {!deleted && message.relations?.link_snapshot ? (
            <a className="messenger-link-snapshot" href={message.relations.link_snapshot.url || '#'} target="_blank" rel="noreferrer">
              {message.relations.link_snapshot.image ? <img src={message.relations.link_snapshot.image} alt="" loading="lazy" /> : null}
              <span><strong>{message.relations.link_snapshot.title || message.relations.link_snapshot.url}</strong><small>{message.relations.link_snapshot.description}</small></span>
            </a>
          ) : null}
          {!deleted && <ReactionList reactions={message.relations?.reactions} onSelect={reaction => onReaction(message, reaction)} />}
        </div>
      </div>
      <div className="messenger-message__meta">
        <MessageActions
          message={message}
          labels={{ ...labels, more: labels.more || labels.messages }}
          onReply={() => onReply(message)}
          onCopy={() => onCopy(message)}
          onDelete={() => onDelete(message)}
          onReaction={reaction => onReaction(message, reaction)}
          onTranslate={() => void translate()}
          translated={translated}
          onCancelTranslation={() => { setTranslated(false); setSourceLanguage(''); setTranslatedText('') }}
        />
        {isSender ? <Icon name={isSeen ? 'checkDouble' : 'check'} size="small" className="messenger-message-seen" /> : null}
        <time>{message.date?.time_ago}</time>
      </div>
    </article>
  )
}

export function ChatListItemView({
  chat,
  selected,
  typing,
  labels,
  onOpen,
}: {
  chat: ChatListItem
  selected: boolean
  typing?: any
  labels: MessengerLabels
  onOpen: () => void
}) {
  const unread = chat.unread_messages_count?.raw || 0
  const isTyping = Boolean(typing?.is_typing)
  const typingName = typing?.user?.name
  return (
    <button type="button" className={`messenger-chat-list-item${selected ? ' is-selected' : ''}`} onClick={onOpen}>
      <Avatar user={chat.chat_info} size="normal" />
      <span className="messenger-chat-list-item__copy">
        <strong>{chat.chat_info?.name || labels.messages}<Verified verified={chat.chat_info?.verified} /></strong>
        <span>
          {isTyping ? <em>{chat.is_group && typingName ? `${typingName} ${labels.typing}` : labels.typing}</em> : chat.is_deleted ? labels.messageDeleted : chat.last_message ? <>{chat.last_message}<small> · {chat.last_activity?.time_ago}</small></> : <small>{chat.last_activity?.formatted}</small>}
        </span>
      </span>
      <CountBadge value={selected ? 0 : chat.unread_messages_count?.formatted} />
    </button>
  )
}

export function RequestItemView({ request, selected, labels, onOpen }: { request: ChatRequest; selected: boolean; labels: MessengerLabels; onOpen: () => void }) {
  const sender = request.relations.sender
  return (
    <button type="button" className={`messenger-chat-list-item messenger-request-item${selected ? ' is-selected' : ''}`} onClick={onOpen}>
      <Avatar user={sender} size="normal" />
      <span className="messenger-chat-list-item__copy">
        <strong>{sender?.name}<Verified verified={sender?.verified} /></strong>
        <span>{t('chat.invited_you_to_group', labels.invitedToGroup, { group_name: request.relations.group?.name || '' })}<small> · {request.date?.time_ago}</small></span>
      </span>
    </button>
  )
}

export function ParticipantRow({
  participant,
  selected,
  disabled,
  onSelect,
  labels,
  navigate,
}: {
  participant: Participant
  selected?: boolean
  disabled?: boolean
  onSelect?: () => void
  labels: MessengerLabels
  navigate: (destination: any) => void
}) {
  const user = participant.relations.user
  return (
    <div className={`messenger-participant${disabled ? ' is-disabled' : ''}`}>
      <button type="button" className="messenger-participant__link" onClick={() => navigate({ name: 'profile_index', params: { id: user.username || '' } })}>
        <Avatar user={user} size="normal" />
        <span>
          <strong>{user.name}<Verified verified={user.verified} /></strong>
          <small>{participant.meta?.is_admin ? `${labels.groupAdmin}${user.is_auth_user ? ` · ${labels.you}` : ''}` : user.is_auth_user ? labels.you : labels.onlineAt.replace('{time}', user.last_active?.time_ago || '')}</small>
        </span>
      </button>
      {onSelect && !disabled ? (
        <button type="button" className={`messenger-check-button${selected ? ' is-selected' : ''}`} onClick={onSelect} aria-label={selected ? labels.done : labels.edit}>
          <Icon name={selected ? 'check' : 'check'} size="small" />
        </button>
      ) : null}
    </div>
  )
}

export function GlassSegmentedTabs({
  value,
  onChange,
  options,
  label,
}: {
  value: string
  onChange: (value: string) => void
  options: { value: string; label: string }[]
  label: string
}) {
  return <GlassTabs aria-label={label} value={value} onValueChange={onChange} options={options} size="md" className="messenger-tabs" />
}

export function ErrorState({ message, onRetry, labels }: { message: string; onRetry?: () => void; labels: MessengerLabels }) {
  return (
    <div className="messenger-empty messenger-empty--error">
      <div className="messenger-empty-icon"><Icon name="info" /></div>
      <strong>{message || labels.error}</strong>
      {onRetry ? <GlassButton size="md" material="tinted" onClick={onRetry}>{labels.retry}</GlassButton> : null}
    </div>
  )
}

export function useGlobalReplyBridge(onReply: (message: MessageData) => void) {
  useEffect(() => {
    const handler = (event: any) => {
      if (event?.messageData) onReply(event.messageData)
    }
    colibriEventBus.on('messenger-message:reply', handler)
    return () => colibriEventBus.off('messenger-message:reply', handler)
  }, [onReply])
}

export function emitReport(type: string, reportableId: number | string) {
  colibriEventBus.emit('report:open', { type, reportableId })
}

export function formatCount(value?: { formatted?: string | number; raw?: number }) {
  return value?.formatted ?? value?.raw ?? 0
}

export function getProfileUser(user: MessengerUser | null | undefined) {
  return user?.username ? { name: user.name || user.username, username: user.username } : null
}

export function safeNotifyError(error: any, fallback: string) {
  const message = typeof error === 'string' ? error : error?.response?.data?.message || error?.message || fallback
  notifyError(message)
  return message
}

export function safeNotifySuccess(message: string) {
  notifySuccess(message)
}
