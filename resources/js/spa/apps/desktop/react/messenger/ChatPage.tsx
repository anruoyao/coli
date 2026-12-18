import { useCallback, useEffect, useLayoutEffect, useRef, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { colibriEventBus } from '@/kernel/events/bus/index.js'
import { colibriSounds } from '@/kernel/services/sounds/index.js'
import { mdInlineRenderer } from '@/kernel/helpers/md/index.js'
import { confirmAction } from '../confirmation/confirm-action'
import { apiErrorMessage, chatPath, decodeChatText, messengerApi, t, useRefreshingResource, useVisibleRefresh } from './api'
import { ActionButton, Avatar, EmptyState, ErrorState, Icon, LoadingRows, MessageBubble, SectionHeader, Verified, emitReport, safeNotifyError, safeNotifySuccess } from './components'
import ChatComposer from './ChatComposer'
import { GroupShowPage } from './GroupPages'
import { subscribeMessengerChat, type MessengerConnection } from './realtime'
import { removeMessageFromHistory, useChatTimeline, type Operation } from './useChatTimeline'
import type { ChatData, MessageData, MessengerProps } from './types'

type ChatProps = {
  chatId: string
  props: MessengerProps
  connection: MessengerConnection
  drafts: Map<string, string>
  pendingSends: Set<string>
  onBack: () => void
}

function refreshInbox() {
  colibriEventBus.emit('messenger:refresh-inbox')
  colibriEventBus.emit('messenger:unread-changed')
}

function DirectChatInfo({ data, props, onClose, onUpdated, onClear, onDeleted }: { data: ChatData; props: MessengerProps; onClose: () => void; onUpdated: () => void; onClear: () => void; onDeleted: () => void }) {
  const { labels } = props
  const name = decodeChatText(data.chat_info.name)
  const [archived, setArchived] = useState(Boolean(data.meta?.is_archived))
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const active = useRef(true)
  const locked = useRef(false)
  const blocked = Boolean(data.chat_info.meta?.relationship?.block?.blocking)

  useEffect(() => { active.current = true; return () => { active.current = false } }, [])
  useEffect(() => { setArchived(Boolean(data.meta?.is_archived)) }, [data.meta?.is_archived])

  async function mutate(action: string, success: string, after: () => void) {
    if (locked.current || !active.current) return
    locked.current = true
    setBusy(true)
    setError('')
    try {
      await messengerApi().delete(chatPath(data.chat_id, action))
      refreshInbox()
      if (active.current) { safeNotifySuccess(success); after() }
    } catch (failure) {
      if (active.current) setError(apiErrorMessage(failure, labels.error))
    } finally { locked.current = false; if (active.current) setBusy(false) }
  }

  async function erase(deleteChat: boolean) {
    const key = deleteChat ? 'delete_chat' : 'clear_conversation'
    const label = deleteChat ? labels.deleteChat : labels.clearConversation
    if (busy) return
    const choice = await confirmAction({ title: t(`prompt.${key}.title`, label), description: t(`prompt.${key}.desc`, label), cancelLabel: labels.cancel, confirmLabel: label, returnFocus: document.activeElement as HTMLElement | null })
    if (choice !== 'confirm' || !active.current) return
    await mutate(deleteChat ? 'delete' : 'clear', t(`toast.chat.${deleteChat ? 'chat_deleted' : 'chat_cleared'}`, label), deleteChat ? onDeleted : onClear)
  }

  return <aside className="messenger-detail-pane" aria-label={labels.chatInfo}>
    <SectionHeader title={labels.chatInfo} action={<button type="button" className="messenger-icon-button" aria-label={labels.close || labels.cancel} onClick={onClose}><Icon name="close"/></button>}/>
    <div className="messenger-detail-scroll">
      <div className="messenger-detail-summary"><Avatar user={data.chat_info} size="large"/><h2>{name}<Verified verified={data.chat_info.verified}/></h2>{data.chat_info.username && <p>@{data.chat_info.username}</p>}{data.chat_info.description && <div className="messenger-profile-bio" dangerouslySetInnerHTML={{ __html: mdInlineRenderer(decodeChatText(data.chat_info.description), { allowImages: false }) }}/>}<small>{data.chat_info.last_active?.formatted || ''}</small>{!blocked && data.chat_info.username && <GlassButton size="md" material="tinted" icon={<Icon name="external"/>} onClick={() => props.navigate({ name: 'profile_index', params: { id: data.chat_info.username! } })}>{labels.viewProfile}</GlassButton>}</div>
      {error && <p className="messenger-inline-error messenger-detail-error" role="alert">{error}</p>}
      <div className="messenger-detail-actions">
        <ActionButton icon={archived ? 'inbox' : 'archive'} label={archived ? labels.unarchiveChat : labels.archiveChat} disabled={busy} onClick={() => {
          const previous = archived
          void mutate(previous ? 'unarchive' : 'archive', t(`toast.chat.${previous ? 'chat_unarchived' : 'chat_archived'}`, previous ? labels.unarchiveChat : labels.archiveChat), () => { setArchived(!previous); onUpdated() })
        }}/>
        <ActionButton icon="trash" label={labels.clearConversation} disabled={busy} onClick={() => void erase(false)}/>
        {!blocked && !!data.chat_info.id && <ActionButton icon="info" label={labels.reportUser.replace('{user_name}', name)} disabled={busy} onClick={() => { onClose(); emitReport('user', data.chat_info.id!) }}/>}
        <ActionButton icon="trash" tone="danger" label={labels.deleteChat} disabled={busy} onClick={() => void erase(true)}/>
      </div>
      {data.date?.iso && <small className="messenger-created-at">{t('chat.chat_created_date', '{date}', { date: data.date.iso })}</small>}
    </div>
  </aside>
}

function ActiveChat({ chatId, props, connection, drafts, pendingSends, onBack, data, refreshDetails }: ChatProps & { data: ChatData; refreshDetails: () => void }) {
  const { labels } = props
  const [reply, setReply] = useState<MessageData | null>(null)
  const [showDetails, setShowDetails] = useState(false)
  const [typing, setTyping] = useState<{ is_typing?: boolean; user?: { name?: string } } | null>(null)
  const [atBottom, setAtBottom] = useState(true)
  const [hasNewMessages, setHasNewMessages] = useState(false)
  const scrollRef = useRef<HTMLDivElement>(null)
  const listRef = useRef<HTMLDivElement>(null)
  const detailButton = useRef<HTMLButtonElement>(null)
  const active = useRef(true)
  const forceBottom = useRef(true)
  const anchor = useRef<{ bottom: boolean; id?: string; offset?: number } | null>(null)
  const nearBottom = useRef(true)
  const markingRead = useRef(false)
  const markedRead = useRef(0)
  const reconciledAt = useRef(0)
  const reconciledConnection = useRef(-1)
  const mutations = useRef(new Set<number>())
  const priorLastId = useRef(0)
  const isGroup = Boolean(data.is_group)
  const canSend = data.meta?.permissions?.can_send_message !== false && data.meta?.is_participant !== false && !data.chat_info?.meta?.relationship?.block?.blocking

  const beforeCommit = (operation: Operation) => {
    const node = scrollRef.current
    if (!node) { anchor.current = { bottom: true }; return }
    const bounds = node.getBoundingClientRect()
    if (operation !== 'older' && (forceBottom.current || nearBottom.current)) { anchor.current = { bottom: true }; return }
    const firstVisible = Array.from(node.querySelectorAll<HTMLElement>('[data-message-id]')).find(row => row.getBoundingClientRect().bottom > bounds.top)
    anchor.current = { bottom: false, id: firstVisible?.dataset.messageId, offset: firstVisible ? firstVisible.getBoundingClientRect().top - bounds.top : undefined }
  }
  const timeline = useChatTimeline(chatId, labels.error, beforeCommit)
  const { refresh, change, reload } = timeline
  const messages = timeline.page?.messages || []
  const lastId = messages.at(-1)?.id || 0
  const permissionError = !timeline.page && !!timeline.error

  useEffect(() => { active.current = true; return () => { active.current = false } }, [])

  function checkScroll() {
    const node = scrollRef.current
    if (!node) return
    const bottom = node.scrollHeight - node.clientHeight - node.scrollTop < 72
    nearBottom.current = bottom
    setAtBottom(bottom)
    if (bottom) setHasNewMessages(false)
  }

  function jumpToLatest() {
    if (scrollRef.current) scrollRef.current.scrollTop = scrollRef.current.scrollHeight
    forceBottom.current = true
    checkScroll()
  }

  useLayoutEffect(() => {
    const node = scrollRef.current
    if (!node || !timeline.page) return
    if (forceBottom.current || anchor.current?.bottom) {
      node.scrollTop = node.scrollHeight
    } else if (anchor.current?.id) {
      const row = node.querySelector<HTMLElement>(`[data-message-id="${anchor.current.id}"]`)
      if (row && anchor.current.offset !== undefined) node.scrollTop += row.getBoundingClientRect().top - node.getBoundingClientRect().top - anchor.current.offset
    }
    if (priorLastId.current && lastId > priorLastId.current && !nearBottom.current && !forceBottom.current) setHasNewMessages(true)
    priorLastId.current = lastId
    anchor.current = null
    forceBottom.current = false
    checkScroll()
  }, [timeline.page])

  useEffect(() => {
    const node = listRef.current
    if (!node || typeof ResizeObserver === 'undefined') return
    const observer = new ResizeObserver(() => { if (nearBottom.current && scrollRef.current) scrollRef.current.scrollTop = scrollRef.current.scrollHeight })
    observer.observe(node)
    return () => observer.disconnect()
  }, [])

  const markRead = useCallback(async (id: number) => {
    if (!id || id <= markedRead.current || !nearBottom.current || document.visibilityState !== 'visible' || markingRead.current || !active.current) return
    markingRead.current = true
    try {
      const response = await messengerApi().params({ through_id: id }).getFrom(chatPath(chatId, 'read'))
      if (!active.current) return
      markedRead.current = Math.max(markedRead.current, id)
      if (response.data.data?.status_updated) refreshInbox()
    } catch { /* Next visible refresh retries rather than pretending it's read. */ }
    finally { markingRead.current = false }
  }, [chatId])

  useEffect(() => { if (atBottom && !permissionError) void markRead(lastId) }, [lastId, atBottom, timeline.page, permissionError, markRead])
  useVisibleRefresh(() => {
    const full = Date.now() - reconciledAt.current >= 60000 || reconciledConnection.current !== connection.version
    if (full) { reconciledAt.current = Date.now(); reconciledConnection.current = connection.version }
    void refresh(full ? 'reconcile' : 'latest').then(() => { if (document.visibilityState === 'visible') void markRead(lastId) })
  }, connection.connected ? 30000 : 10000, connection.version)

  useEffect(() => {
    const settled = (event: { chatId: string; sent: boolean }) => {
      if (event.chatId === chatId && event.sent) { forceBottom.current = true; void refresh(); refreshDetails() }
    }
    colibriEventBus.on('messenger:send-settled', settled)
    return () => colibriEventBus.off('messenger:send-settled', settled)
  }, [chatId, refresh, refreshDetails])

  useEffect(() => {
    setTyping(null)
    if (!connection.connected || !connection.echo) return
    let timer: ReturnType<typeof setTimeout> | undefined
    let cleanup: (() => void) | undefined
    try {
      cleanup = subscribeMessengerChat(connection.echo, chatId, {
        subscribed: () => { void refresh('reconcile'); refreshDetails() },
        received: event => {
          if (String(event?.data?.chat_uuid) !== chatId) return
          if (String(event.data.user_id) !== String(props.user?.id) && document.visibilityState === 'visible') {
            try { if (localStorage.getItem('notificationsSound')) colibriSounds.activeChatMessageReceived() } catch { /* optional */ }
          }
          void refresh()
          refreshInbox()
        },
        deleted: event => {
          const id = Number(event?.data?.message_id)
          if (id) void change(current => removeMessageFromHistory(current, id, true))
          refreshInbox()
        },
        read: () => refreshDetails(),
        typing: event => {
          if (timer) clearTimeout(timer)
          setTyping(event?.data?.is_typing ? event.data : null)
          if (event?.data?.is_typing) timer = setTimeout(() => setTyping(null), 4000)
        },
      })
    } catch { /* HTTP refresh remains available when Echo is not configured. */ }
    return () => { if (timer) clearTimeout(timer); cleanup?.() }
  }, [chatId, connection.connected, connection.echo, connection.version, refresh, change, refreshDetails, props.user?.id])

  useEffect(() => {
    if (!reply) return
    const updated = messages.find(message => message.id === reply.id)
    const stillInWindow = !timeline.page?.nextBeforeId || (messages[0]?.id ?? 0) <= reply.id
    if (!canSend || updated?.meta?.is_deleted || (timeline.page && !updated && stillInWindow)) setReply(null)
  }, [timeline.page, canSend, reply?.id])

  const replyTo = (message: MessageData) => { if (canSend && !message.meta.is_deleted) setReply(message) }
  const copy = async (message: MessageData) => {
    try { await navigator.clipboard.writeText(decodeChatText(message.content)); safeNotifySuccess(t('toast.chat.message_text_copied', labels.copy)) }
    catch (failure) { safeNotifyError(failure, labels.error) }
  }
  const react = async (message: MessageData, unifiedId: string) => {
    if (!canSend || mutations.current.has(message.id)) return
    mutations.current.add(message.id)
    try {
      const response = await messengerApi().with({ message_id: message.id, unified_id: unifiedId }).sendTo('chat/message/add-reaction')
      if (active.current) void change(current => current.map(row => row.id === message.id ? { ...row, relations: { ...row.relations, reactions: response.data.data || [] } } : row))
    } catch (failure) { if (active.current) safeNotifyError(failure, labels.error) }
    finally { mutations.current.delete(message.id) }
  }
  const erase = async (message: MessageData) => {
    if (mutations.current.has(message.id)) return
    const own = String(message.user_id) === String(props.user?.id) && !message.meta.is_deleted
    const choice = await confirmAction({
      title: t('prompt.delete_message.title', labels.deleteMessage),
      description: t(own ? 'prompt.delete_message.description' : 'prompt.delete_message_for_me.description', labels.deleteMessage),
      cancelLabel: labels.cancel,
      confirmLabel: t('prompt.delete_message.delete_for_me', labels.deleteMessage),
      secondaryLabel: own ? labels.deleteForAll : undefined,
      returnFocus: document.activeElement as HTMLElement | null,
    })
    if (choice === 'cancel' || !active.current || mutations.current.has(message.id)) return
    const globally = own && choice === 'secondary'
    mutations.current.add(message.id)
    try {
      const response = await messengerApi().with({ message_id: message.id, payload: { delete_for_all: globally } }).delete('chat/message/delete')
      if (active.current) {
        void change(current => removeMessageFromHistory(current, message.id, Boolean(response.data.data?.is_global_delete)))
        safeNotifySuccess(t('toast.chat.message_deleted', labels.deleteMessage))
      }
      refreshInbox()
    } catch (failure) { if (active.current) safeNotifyError(failure, labels.error) }
    finally { mutations.current.delete(message.id) }
  }

  const name = decodeChatText(data.chat_info.name)
  const subtitle = typing?.is_typing
    ? (isGroup && typing.user?.name ? `${decodeChatText(typing.user.name)} · ${labels.typing}` : labels.typing)
    : isGroup ? labels.participantsCount.replace('{count}', String(data.chat_info.participants_count?.formatted ?? 0)) : data.chat_info.last_active?.formatted || (data.chat_info.username ? `@${data.chat_info.username}` : '')
  const closeDetails = () => { setShowDetails(false); requestAnimationFrame(() => detailButton.current?.focus()) }
  const onCleared = () => { setReply(null); void change(() => [], true) }
  const recipients = data.relations.participants || []

  return <div className={`messenger-conversation${showDetails ? ' has-details' : ''}`}>
    <main className="messenger-chat-pane" aria-label={name}>
      <header className="messenger-chat-header">
        <button type="button" className="messenger-icon-button messenger-chat-back" onClick={onBack} aria-label={labels.backToChats}><Icon name="back"/></button>
        <button type="button" className="messenger-chat-header__identity" onClick={() => setShowDetails(value => !value)}><Avatar user={data.chat_info}/><span><strong>{name}<Verified verified={data.chat_info.verified}/></strong><small className={typing?.is_typing ? 'is-typing' : ''}>{subtitle}</small></span></button>
        <div className="messenger-chat-header__tools">
          <button type="button" className="messenger-icon-button" onClick={() => { void reload(); refreshDetails() }} aria-label={labels.refresh} title={labels.refresh} disabled={timeline.operation !== null}><Icon name="refresh"/></button>
          <button type="button" ref={detailButton} className={`messenger-icon-button${showDetails ? ' is-active' : ''}`} aria-expanded={showDetails} aria-label={isGroup ? labels.groupInfo : labels.chatInfo} title={isGroup ? labels.groupInfo : labels.chatInfo} onClick={() => setShowDetails(value => !value)}><Icon name="info"/></button>
        </div>
      </header>
      {data.meta?.is_archived && <div className="messenger-archive-strip"><Icon name="archive" size="small"/>{labels.archivedChats}</div>}
      <div className="messenger-chat-scroll" ref={scrollRef} onScroll={checkScroll}>
        <div className="messenger-message-list" ref={listRef}>
          {!timeline.page && timeline.operation ? <LoadingRows count={5}/> : permissionError ? <ErrorState message={timeline.error} labels={labels} onRetry={() => { void refresh(); refreshDetails() }}/> : <>
            {timeline.page?.nextBeforeId && <div className="messenger-older"><button type="button" className="messenger-text-button" disabled={timeline.operation !== null} onClick={() => void refresh('older')}>{timeline.operation === 'older' ? labels.loading : labels.olderMessages}</button></div>}
            {timeline.error && <div className="messenger-refresh-notice" role="status"><span>{timeline.error}</span><button type="button" onClick={() => void refresh()}>{labels.retry}</button></div>}
            {messages.length ? messages.map((message, index) => {
              const previous = messages[index - 1]
              const dateBreak = !previous || previous.date.generic !== message.date.generic
              const compact = !dateBreak && previous.user_id === message.user_id && !previous.meta.is_deleted && !message.meta.is_deleted
              const own = String(message.user_id) === String(props.user?.id)
              const seen = !isGroup && recipients.some(participant => Number(participant.last_read_message_id) >= message.id)
              return <div key={message.id} className="messenger-message-row">
                {dateBreak && <div className="messenger-date-break"><span>{message.date.date || message.date.generic}</span></div>}
                <MessageBubble message={message} compact={compact} isSender={own} isSeen={seen} canSend={canSend} labels={labels} emojiAssetBase={props.emojiAssetBase} onReply={replyTo} onCopy={copy} onDelete={message => void erase(message)} onReaction={react}/>
              </div>
            }) : <div className="messenger-chat-welcome"><Avatar size="large" user={data.chat_info}/><h2>{name}</h2><p>{labels.noMessages}</p></div>}
          </>}
        </div>
      </div>
      {hasNewMessages && !atBottom && <button type="button" className="messenger-jump-latest" onClick={jumpToLatest}><Icon name="down"/>{labels.newMessages}</button>}
      {!permissionError && timeline.page && <ChatComposer chatId={chatId} props={props} connection={connection} drafts={drafts} pendingSends={pendingSends} canSend={canSend} reply={reply} onCancelReply={() => setReply(null)} onSent={() => { forceBottom.current = true; void refresh() }}/>}
    </main>
    {showDetails && <>
      <button type="button" className="messenger-detail-scrim" aria-label={labels.close || labels.cancel} onClick={closeDetails}/>
      {isGroup ? <GroupShowPage props={props} labels={labels} embedded onClose={closeDetails} onUpdated={() => { refreshDetails(); void reload() }}/> : <DirectChatInfo data={data} props={props} onClose={closeDetails} onUpdated={refreshDetails} onClear={onCleared} onDeleted={() => { drafts.delete(chatId); props.navigate({ name: 'messenger_inbox' }) }}/>}
    </>}
  </div>
}

export default function ChatPage(input: ChatProps) {
  const { props, chatId, connection, onBack } = input
  const resource = useRefreshingResource<ChatData>(async () => {
    const response = await messengerApi().getFrom(chatPath(chatId))
    return response.data.data
  }, props.labels.error)
  const refresh = resource.refresh
  const refreshDetails = useCallback(() => { void refresh() }, [refresh])
  useVisibleRefresh(refreshDetails, connection.connected ? 45000 : 20000, connection.version)
  useEffect(() => {
    colibriEventBus.on('relations:block-changed', refreshDetails)
    return () => colibriEventBus.off('relations:block-changed', refreshDetails)
  }, [refreshDetails])
  if (!resource.data) return <main className="messenger-content-pane"><SectionHeader title={props.labels.messages} onBack={onBack}/>{resource.error ? <ErrorState message={resource.error} labels={props.labels} onRetry={refreshDetails}/> : <LoadingRows count={6}/>}</main>
  return <ActiveChat {...input} data={resource.data} refreshDetails={refreshDetails}/>
}
