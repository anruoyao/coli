import { useEffect, useState, type ReactNode, type RefObject } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassTabs } from '@glass/glass-tabs'
import { GlassDialog, GlassDialogContent, GlassDialogTitle, GlassDialogClose } from '@glass/glass-dialog'
import { GlassDropdownMenu, GlassDropdownMenuContent, GlassDropdownMenuItem, GlassDropdownMenuSeparator, GlassDropdownMenuTrigger } from '@glass/glass-dropdown-menu'
import { colibriEventBus } from '@/kernel/events/bus/index.js'
import { mdInlineRenderer } from '@/kernel/helpers/md/index.js'
import { colibriTranslator } from '@/kernel/services/translator/index.js'
import { useLightboxStore } from '@D/store/lightbox/lightbox.store.js'
import { smileysAndEmotionEmojis } from '@/assets/emojis/apple/categories/smileys-and-emotions.js'
import { decodeChatText, notifyError, notifySuccess, safeWebUrl, t } from './api'
import type { ChatListItem, ChatRequest, MessageData, MessengerLabels, MessengerUser, Reaction } from './types'

// One icon vocabulary throughout the messaging desk. All controls supply their
// own accessible text, so the inline SVGs are always decorative.
const paths: Record<string, ReactNode> = {
  back: <><path d="m14 5-7 7 7 7"/><path d="M7 12h13"/></>,
  close: <path d="m6 6 12 12M18 6 6 18"/>,
  search: <><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></>,
  plus: <path d="M12 5v14M5 12h14"/>,
  archive: <><rect x="3" y="4" width="18" height="4" rx="1"/><path d="M5 8v12h14V8M9 12h6"/></>,
  inbox: <><path d="M4 5h16v14H4z"/><path d="M4 14h4l2 2h4l2-2h4"/></>,
  chat: <><path d="M20.5 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-3.5-.7L3.5 21l1.6-4.8A8.5 8.5 0 1 1 20.5 11.5Z"/><path d="M8 11.5h.01M12 11.5h.01M16 11.5h.01"/></>,
  group: <><circle cx="9" cy="8" r="3"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3 3 0 0 1 0 6M17 14a6 6 0 0 1 4.5 6"/></>,
  more: <><circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/></>,
  info: <><circle cx="12" cy="12" r="9"/><path d="M12 10v6M12 7h.01"/></>,
  send: <path d="m21 3-7.4 18-3.7-7.9L2 9.5 21 3Zm0 0L10 13.5"/>,
  image: <><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.4"/><path d="m4 17 5-5 3 3 2-2 6 5"/></>,
  smile: <><circle cx="12" cy="12" r="9"/><path d="M8 14s1.3 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/></>,
  reply: <><path d="m10 7-5 5 5 5"/><path d="M6 12h8a5 5 0 0 1 5 5v1"/></>,
  heart: <path d="M20.8 8.6c0 5.4-8.8 10.2-8.8 10.2S3.2 14 3.2 8.6A4.4 4.4 0 0 1 12 6.4a4.4 4.4 0 0 1 8.8 2.2Z"/>,
  copy: <><rect x="8" y="8" width="11" height="11" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></>,
  trash: <path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>,
  translate: <><path d="M4 5h8M8 5v2a9 9 0 0 1-4 7M6 10c1.5 1.5 2 2 5 3M14 14h6M17 11l-4 9M15.5 17h4"/></>,
  check: <path d="m5 12 4 4L19 6"/>,
  checkDouble: <path d="m3 12 4 4 7-8m-4 8 2 2 9-10"/>,
  edit: <path d="m4 20 4.5-1 10-10a2.1 2.1 0 0 0-3-3l-10 10L4 20Zm10-13 3 3"/>,
  userPlus: <><circle cx="9" cy="8" r="3"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M19 8v6M16 11h6"/></>,
  userMinus: <><circle cx="9" cy="8" r="3"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 11h6"/></>,
  eye: <><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.5"/></>,
  external: <path d="M14 4h6v6M20 4l-9 9M18 13v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h6"/>,
  refresh: <><path d="M20 8V3m0 5h-5M4 16v5m0-5h5M20 8A8.5 8.5 0 0 0 5 6M4 16a8.5 8.5 0 0 0 15 2"/></>,
  checkCircle: <><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></>,
  down: <path d="M12 4v16m-6-6 6 6 6-6"/>,
  lock: <><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></>,
}
paths.users = paths.group

export function Icon({ name, className = '', size = 'normal' }: { name: string; className?: string; size?: 'small' | 'normal' | 'large' }) {
  return <svg className={`messenger-icon messenger-icon--${size}${className ? ` ${className}` : ''}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">{paths[name] || paths.info}</svg>
}

export function Avatar({ user, size = 'normal', alt = '' }: { user?: Pick<MessengerUser, 'name' | 'avatar_url' | 'avatarUrl'> | null; size?: 'small' | 'normal' | 'medium' | 'large'; alt?: string }) {
  const source = user?.avatar_url || user?.avatarUrl
  const [failed, setFailed] = useState(false)
  useEffect(() => { setFailed(false) }, [source])
  return source && !failed
    ? <img className={`messenger-avatar messenger-avatar--${size}`} src={source} alt={alt} loading="lazy" onError={() => setFailed(true)} />
    : <span className={`messenger-avatar messenger-avatar--${size} messenger-avatar--empty`} aria-hidden="true">{Array.from(decodeChatText(user?.name))[0]?.toUpperCase() || <Icon name="users" />}</span>
}

export function Verified({ verified }: { verified?: boolean }) {
  return verified ? <span className="messenger-verified" title={t('labels.verified', 'Verified')}><Icon name="check" size="small" /></span> : null
}

export function LoadingRows({ count = 6 }: { count?: number }) {
  return <div className="messenger-loading-list" aria-busy="true" aria-label={t('pages.loading', 'Loading')}>{Array.from({ length: count }, (_, index) => <div className="messenger-skeleton-row" key={index}><span className="messenger-skeleton messenger-skeleton-avatar" /><span className="messenger-skeleton-copy"><i className="messenger-skeleton"/><i className="messenger-skeleton"/></span></div>)}</div>
}

export function EmptyState({ title, description }: { title: string; description?: string }) {
  return <div className="messenger-empty"><div className="messenger-empty-icon"><Icon name="chat" /></div><strong>{title}</strong>{description && <p>{description}</p>}</div>
}

export function ErrorState({ message, onRetry, labels }: { message: string; onRetry?: () => void; labels: MessengerLabels }) {
  return <div className="messenger-empty messenger-empty--error" role="alert"><div className="messenger-empty-icon"><Icon name="info" /></div><strong>{message || labels.error}</strong>{onRetry && <GlassButton size="md" material="tinted" onClick={onRetry}>{labels.retry}</GlassButton>}</div>
}

export function SearchField({ value, onChange, placeholder, onClear, maxLength, inputRef, disabled }: { value: string; onChange: (value: string) => void; placeholder: string; onClear?: () => void; maxLength?: number; inputRef?: RefObject<HTMLInputElement | null>; disabled?: boolean }) {
  return <div className="messenger-search"><Icon name="search" size="small"/><input ref={inputRef} type="search" aria-label={placeholder} value={value} maxLength={maxLength} disabled={disabled} placeholder={placeholder} onChange={event => onChange(event.target.value)} />{value && onClear && <button type="button" disabled={disabled} onClick={() => { onClear(); inputRef?.current?.focus() }} aria-label={t('pages.clear', 'Clear')}><Icon name="close" size="small"/></button>}</div>
}

export function SectionHeader({ title, description, action, onBack }: { title: string; description?: string; action?: ReactNode; onBack?: () => void }) {
  return <header className="messenger-section-header"><div className="messenger-section-header__copy">{onBack && <button type="button" className="messenger-icon-button" onClick={onBack} aria-label={t('pages.back', 'Back')}><Icon name="back" /></button>}<div><h1>{title}</h1>{description && <p>{description}</p>}</div></div>{action}</header>
}

export function ActionButton({ icon, label, onClick, disabled, tone = 'normal' }: { icon: string; label: string; onClick: () => void; disabled?: boolean; tone?: 'normal' | 'danger' }) {
  return <button type="button" className={`messenger-action-button messenger-action-button--${tone}`} disabled={disabled} onClick={onClick}><Icon name={icon}/><span>{label}</span></button>
}

export function GlassSegmentedTabs({ value, onChange, options, label }: { value: string; onChange: (value: string) => void; options: { value: string; label: string }[]; label: string }) {
  return <GlassTabs aria-label={label} value={value} onValueChange={onChange} options={options} size="md" className="messenger-tabs" />
}

export function messageSummary(message: { type?: string | null; content?: string | null; meta?: { is_deleted?: boolean } }, labels: MessengerLabels) {
  if (message.meta?.is_deleted) return labels.messageDeleted
  const content = decodeChatText(message.content).trim()
  if (content) return content
  if (message.type === 'image') return labels.imageMessage
  if (message.type === 'audio') return labels.audioMessage
  if (message.type === 'video_circle' || message.type === 'video') return labels.videoMessage
  return ''
}

export function ChatListItemView({ chat, selected, labels, onOpen }: { chat: ChatListItem; selected: boolean; labels: MessengerLabels; onOpen: () => void }) {
  const unread = chat.unread_messages_count?.raw || 0
  const preview = messageSummary({ type: chat.last_message_type, content: chat.last_message, meta: { is_deleted: chat.is_deleted } }, labels)
  return <button type="button" className={`messenger-chat-list-item${selected ? ' is-selected' : ''}${unread ? ' has-unread' : ''}`} aria-current={selected ? 'page' : undefined} onClick={onOpen}>
    <span className="messenger-list-avatar"><Avatar user={chat.chat_info}/>{chat.is_group && <span className="messenger-group-badge"><Icon name="group" size="small"/></span>}</span>
    <span className="messenger-chat-list-item__copy"><span className="messenger-chat-list-item__top"><strong>{decodeChatText(chat.chat_info?.name) || labels.messages}<Verified verified={chat.chat_info?.verified}/></strong><time>{chat.last_activity?.time_ago || chat.last_activity?.formatted}</time></span>
      <span className="messenger-chat-list-item__bottom"><span>{preview || (chat.chat_info.username ? `@${chat.chat_info.username}` : labels.noMessages)}</span>{unread > 0 && <span className="messenger-count" aria-label={`${unread} ${labels.newMessages}`}>{chat.unread_messages_count?.formatted || unread}</span>}</span>
    </span>
  </button>
}

export function RequestItemView({ request, selected, labels, onOpen }: { request: ChatRequest; selected: boolean; labels: MessengerLabels; onOpen: () => void }) {
  const sender = request.relations.sender
  return <button type="button" className={`messenger-chat-list-item messenger-request-item${selected ? ' is-selected' : ''}`} aria-current={selected ? 'page' : undefined} onClick={onOpen}><Avatar user={sender}/><span className="messenger-chat-list-item__copy"><span className="messenger-chat-list-item__top"><strong>{decodeChatText(sender?.name)}<Verified verified={sender?.verified}/></strong><time>{request.date?.time_ago}</time></span><span className="messenger-chat-list-item__bottom"><span>{labels.invitedToGroup.replace('{group_name}', decodeChatText(request.relations.group?.name))}</span><Icon name="group" size="small"/></span></span></button>
}

export function EmojiPicker({ label, onSelect, emojiAssetBase }: { label: string; onSelect: (unifiedId: string) => void; emojiAssetBase?: string }) {
  return <div className="messenger-emoji-grid" aria-label={label}>{smileysAndEmotionEmojis.emojis.map(emoji => <button key={emoji.unified} type="button" onClick={() => onSelect(emoji.unified)} title={emoji.short_name} aria-label={emoji.short_name}>{emojiAssetBase ? <img src={`${emojiAssetBase.replace(/\/$/, '')}/${emoji.image}`} alt="" loading="lazy" /> : String.fromCodePoint(...emoji.unified.split('-').map(part => parseInt(part, 16)))}</button>)}</div>
}

export function MessageReplyQuote({ message, labels }: { message: { content?: string | null; type?: string; user?: MessengerUser; relations?: { user?: MessengerUser }; meta?: { is_deleted?: boolean } }; labels: MessengerLabels }) {
  return <div className="messenger-reply-quote"><strong>{decodeChatText(message.user?.name || message.relations?.user?.name) || labels.reply}</strong><span>{messageSummary(message, labels) || labels.reply}</span></div>
}

function ReactionList({ reactions, canAct, onSelect }: { reactions: Reaction[]; canAct: boolean; onSelect: (id: string) => void }) {
  return reactions.length ? <div className="messenger-reaction-list">{reactions.map(reaction => <button type="button" key={reaction.unified_id} aria-pressed={Boolean(reaction.has_reacted)} aria-label={`${t('dd.add_reaction', 'React')} ${reaction.unified_id}: ${reaction.total || 0}`} disabled={!canAct} onClick={() => reaction.unified_id && onSelect(reaction.unified_id)}>{reaction.image_url ? <img src={reaction.image_url} alt=""/> : '☺'}<span>{reaction.total || 0}</span></button>)}</div> : null
}

function MessageMediaView({ message, labels }: { message: MessageData; labels: MessengerLabels }) {
  const lightboxStore = useLightboxStore()
  const media = message.relations.media
  const source = safeWebUrl(media?.source_url)
  if (!source) return null
  if (message.type === 'image') return <button type="button" className="messenger-message-image" aria-label={labels.imageMessage} onClick={() => lightboxStore.add({ albumName: decodeChatText(message.relations.user?.name), date: message.date?.iso || '', images: [source] })}><img src={source} alt={labels.imageMessage} loading="lazy" /></button>
  // Historical audio/video messages remain playable; the compose UI only
  // offers image upload, which is what the current server accepts.
  if (message.type === 'audio') return <audio className="messenger-message-audio" controls preload="none" src={source} />
  if (message.type === 'video_circle' || message.type === 'video') return <video className="messenger-message-video" controls preload="metadata" poster={safeWebUrl(media?.thumbnail_url)} src={source} />
  return null
}

function MessageActions({ message, labels, canSend, emojiAssetBase, translated, translating, onReply, onDelete, onCopy, onReaction, onTranslate }: { message: MessageData; labels: MessengerLabels; canSend: boolean; emojiAssetBase?: string; translated: boolean; translating: boolean; onReply: () => void; onDelete: () => void; onCopy: () => void; onReaction: (id: string) => void; onTranslate: () => void }) {
  const [reactionOpen, setReactionOpen] = useState(false)
  if (message.meta?.is_deleted && message.meta?.permissions?.can_delete === false) return null
  const available = !message.meta?.is_deleted
  return <div className="messenger-message-actions">
    {available && canSend && <button type="button" className="messenger-message-tool" onClick={onReply} aria-label={labels.reply} title={labels.reply}><Icon name="reply" size="small"/></button>}
    <GlassDropdownMenu>
      <GlassDropdownMenuTrigger asChild><button type="button" className="messenger-message-tool" aria-label={labels.more || 'More'} title={labels.more}><Icon name="more" size="small"/></button></GlassDropdownMenuTrigger>
      <GlassDropdownMenuContent className="messenger-dropdown">
        {available && canSend && <><GlassDropdownMenuItem onSelect={() => setReactionOpen(true)}><Icon name="heart" size="small"/>{labels.addReaction}</GlassDropdownMenuItem><GlassDropdownMenuItem onSelect={onReply}><Icon name="reply" size="small"/>{labels.reply}</GlassDropdownMenuItem></>}
        {available && message.content && <><GlassDropdownMenuItem onSelect={onCopy}><Icon name="copy" size="small"/>{labels.copy}</GlassDropdownMenuItem>{message.meta?.is_translatable && <GlassDropdownMenuItem disabled={translating} onSelect={onTranslate}><Icon name="translate" size="small"/>{translated ? labels.showUntranslated : labels.translate}</GlassDropdownMenuItem>}</>}
        {message.meta?.permissions?.can_delete !== false && <>{available && <GlassDropdownMenuSeparator/>}<GlassDropdownMenuItem destructive onSelect={onDelete}><Icon name="trash" size="small"/>{labels.deleteMessage}</GlassDropdownMenuItem></>}
      </GlassDropdownMenuContent>
    </GlassDropdownMenu>
    {reactionOpen && <GlassDialog open onOpenChange={open => { if (!open) setReactionOpen(false) }}><GlassDialogContent className="messenger-emoji-dialog"><div className="messenger-dialog-heading"><GlassDialogTitle>{labels.addReaction}</GlassDialogTitle><GlassDialogClose className="w-12 !px-0" aria-label={labels.cancel}><Icon name="close"/></GlassDialogClose></div><EmojiPicker label={labels.addReaction} emojiAssetBase={emojiAssetBase} onSelect={id => { setReactionOpen(false); onReaction(id) }}/></GlassDialogContent></GlassDialog>}
  </div>
}

export function MessageBubble({ message, compact, isSender, isSeen, canSend, labels, emojiAssetBase, onReply, onCopy, onDelete, onReaction }: { message: MessageData; compact: boolean; isSender: boolean; isSeen: boolean | null; canSend: boolean; labels: MessengerLabels; emojiAssetBase?: string; onReply: (message: MessageData) => void; onCopy: (message: MessageData) => void; onDelete: (message: MessageData) => void; onReaction: (message: MessageData, unifiedId: string) => void }) {
  const [translation, setTranslation] = useState<{ text: string; language: string } | null>(null)
  const [translating, setTranslating] = useState(false)
  const deleted = Boolean(message.meta?.is_deleted)
  const content = decodeChatText(message.content)
  const userName = decodeChatText(message.relations.user?.name)
  const snapshot = message.relations.link_snapshot
  const snapshotUrl = safeWebUrl(snapshot?.url)
  const canAct = canSend && !deleted
  const translate = async () => {
    if (translation) { setTranslation(null); return }
    if (translating || !content || deleted) return
    setTranslating(true)
    try {
      const result = await colibriTranslator().translate(content)
      if (result) setTranslation({ text: result.text || '', language: result.sourceLanguage || '' })
    } catch (failure) {
      safeNotifyError(failure, labels.error)
    } finally { setTranslating(false) }
  }
  return <article data-message-id={message.id} className={`messenger-message${isSender ? ' is-own' : ''}${compact ? ' is-compact' : ''}${deleted ? ' is-deleted' : ''}`} onDoubleClick={() => canAct && onReply(message)}>
    {!isSender && <div className="messenger-message__avatar">{!compact && <Avatar user={message.relations.user} size="small"/>}</div>}
    <div className="messenger-message__column">
      {!compact && !isSender && <strong className="messenger-message__author">{userName}</strong>}
      <div className="messenger-message__body">
        {!deleted && message.relations.parent && <MessageReplyQuote message={message.relations.parent} labels={labels}/>}
        {deleted ? <p className="messenger-message__deleted">{labels.messageDeleted}</p> : <>
          {translation && <button type="button" className="messenger-translation-label" onClick={() => setTranslation(null)}>{labels.showUntranslated}{translation.language ? ` · ${translation.language}` : ''}</button>}
          {(content || translation) && <div className="messenger-message__text" dangerouslySetInnerHTML={{ __html: mdInlineRenderer(translation?.text || content, { allowImages: false }) }}/>}
          <MessageMediaView message={message} labels={labels}/>
          {snapshot && snapshotUrl && <a className="messenger-link-snapshot" href={snapshotUrl} target="_blank" rel="noopener noreferrer"><Icon name="external"/><span><strong>{decodeChatText(snapshot.title) || snapshotUrl}</strong><small>{decodeChatText(snapshot.description)}</small></span></a>}
        </>}
        <div className="messenger-message__meta"><time title={message.date.iso}>{message.date.time || message.date.time_ago}</time>{isSender && !deleted && <span className={`messenger-receipt${isSeen ? ' is-read' : ''}`} title={isSeen ? labels.read : labels.sent} aria-label={isSeen ? labels.read : labels.sent}><Icon name={isSeen ? 'checkDouble' : 'check'} size="small"/></span>}</div>
        <MessageActions message={message} labels={labels} canSend={canAct} emojiAssetBase={emojiAssetBase} translated={!!translation} translating={translating} onReply={() => onReply(message)} onDelete={() => onDelete(message)} onCopy={() => onCopy(message)} onReaction={id => onReaction(message, id)} onTranslate={() => void translate()}/>
      </div>
      {!deleted && <ReactionList reactions={message.relations.reactions || []} canAct={canAct} onSelect={id => onReaction(message, id)}/>}
    </div>
  </article>
}

export function emitReport(type: string, reportableId: number | string) {
  colibriEventBus.emit('report:open', { type, reportableId })
}

export function safeNotifyError(error: any, fallback: string) {
  const message = typeof error === 'string' ? error : error?.response?.data?.message || fallback
  notifyError(message)
  return message
}

export function safeNotifySuccess(message: string) { notifySuccess(message) }
