import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassInput } from '@glass/glass-input'
import { GlassPopover, GlassPopoverContent, GlassPopoverDescription, GlassPopoverTitle, GlassPopoverTrigger } from '@glass/glass-popover'
import { GlassSelect } from '@glass/glass-select'
import { Switch } from '@glass/controls/Switch'
import { useInboxStore } from '@D/store/chats/inbox.store.js'
import { useChatStore } from '@D/store/chats/chat.store.js'
import { useGroupStore } from '@D/store/chats/group.store.js'
import { useAuthStore } from '@D/store/auth/auth.store.js'
import { colibriEventBus } from '@/kernel/events/bus/index.js'
import { colibriSounds } from '@/kernel/services/sounds/index.js'
import { colibriTranslator } from '@/kernel/services/translator/index.js'
import { mdInlineRenderer } from '@/kernel/helpers/md/index.js'
import {
  ActionButton,
  Avatar,
  ChatListItemView,
  ConnectionAlert,
  CountBadge,
  EmptyState,
  ErrorState,
  GlassSegmentedTabs,
  Icon,
  LoadingRows,
  MessageBubble,
  MessageReplyQuote,
  ParticipantRow,
  ReactionPicker,
  RequestItemView,
  SearchField,
  SectionHeader,
  Verified,
  confirmViaEventBus,
  emitReport,
  safeNotifyError,
  safeNotifySuccess,
  useGlobalReplyBridge,
} from './components'
import { apiErrorMessage, messengerApi, t, usePiniaRevision } from './api'
import { useMessengerConnection, type MessengerConnection } from './realtime'
import { useMessageTyping, useTypingChannel } from './components'
import type {
  ChatData,
  ChatListItem,
  ChatRequest,
  EditGroupData,
  GroupData,
  MessageData,
  MessengerLabels,
  MessengerProps,
  Participant,
} from './types'
import './styles.css'

const fallbackLabels: MessengerLabels = {
  messages: '消息',
  chats: '聊天',
  groups: '群组',
  requests: '请求',
  archive: '归档',
  search: '搜索',
  noChatHistory: '暂无聊天记录',
  noChatsFound: '没有找到聊天',
  noChatRequests: '暂无聊天请求',
  noChatArchive: '暂无归档聊天',
  archivedChats: '归档聊天',
  archivedChatsDescription: '归档的聊天会从收件箱隐藏，但不会删除消息。',
  requestsDescription: '有人邀请你加入群组时，请求会出现在这里。',
  wsUnavailable: '实时连接未建立，部分功能可能无法及时更新。',
  createGroup: '创建群组',
  editGroup: '编辑群组',
  groupInfo: '群组信息',
  groupName: '群组名称',
  groupDescription: '群组简介',
  groupVisibility: '公开群组',
  groupVisibilityDescription: '公开群组可以被更多人发现。',
  save: '保存更改',
  continue: '继续',
  participants: '成员',
  recentJoins: '最近加入',
  noRecentJoins: '暂无最近加入成员',
  noParticipants: '暂无成员',
  edit: '编辑',
  done: '完成',
  inviteParticipants: '邀请成员',
  addParticipants: '添加成员',
  sendInvitations: '发送邀请',
  pendingInvitations: '待处理邀请',
  noResults: '没有结果',
  leaveGroup: '退出群组',
  deleteGroup: '删除群组',
  reportGroup: '举报群组',
  archiveChat: '归档聊天',
  unarchiveChat: '取消归档',
  clearConversation: '清空聊天记录',
  deleteChat: '删除聊天',
  reportUser: '举报用户',
  viewProfile: '查看主页',
  writeMessage: '输入消息',
  writeReply: '回复消息',
  blockedUser: '你无法向此用户发送消息。',
  noMessages: '暂无消息',
  typing: '正在输入',
  messageDeleted: '消息已删除',
  addReaction: '添加回应',
  translate: '翻译',
  showUntranslated: '显示原文',
  reply: '回复',
  copy: '复制文字',
  deleteMessage: '删除消息',
  deleteForAll: '为所有人删除',
  cancel: '取消',
  back: '返回',
  send: '发送',
  loading: '加载中',
  retry: '重试',
  error: '发生错误',
  selectAll: '选择',
  accept: '接受',
  decline: '拒绝',
  join: '加入',
  onlineAt: '最近活跃于 {time}',
  group: '群组',
  participantsCount: '{count} 位成员',
  createdAt: '创建于 {date}',
  invitedToGroup: '邀请你加入「{group_name}」',
  you: '你',
  groupAdmin: '群主',
  inviteForbidden: '无法邀请',
  invitationDescription: '邀请将在 {days} 天后过期。',
  imageMessage: '图片',
  audioMessage: '音频',
  videoMessage: '视频',
  backToChats: '返回聊天列表',
}

function labelsOf(input?: Partial<MessengerLabels>): MessengerLabels {
  return { ...fallbackLabels, ...(input || {}) }
}

function useStoreRefresh(store: any) {
  usePiniaRevision(store)
  return store
}

function navigateOrGate(props: MessengerProps, destination: any) {
  if (props.isGuest) {
    props.requestGate?.(typeof destination === 'string' ? destination : undefined)
    return
  }
  props.navigate(destination)
}

function formatLabel(value: string, replacement: string | number) {
  return value.replace('{time}', String(replacement)).replace('{count}', String(replacement))
}

function HistoryPane({
  props,
  labels,
  connection,
  archive = false,
}: {
  props: MessengerProps
  labels: MessengerLabels
  connection: MessengerConnection
  archive?: boolean
}) {
  const inbox = useStoreRefresh(useInboxStore())
  const chat = useStoreRefresh(useChatStore())
  const [tab, setTab] = useState<'chats' | 'groups' | 'requests'>('chats')
  const [query, setQuery] = useState('')
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const typing = useTypingChannel(
    archive ? [] : (inbox.chatsHistory || []).map((item: ChatListItem) => item.chat_id),
    connection,
  )
  const selectedChatId = String(props.routeParams?.chat_id || '')

  const load = useCallback(async () => {
    setLoading(true)
    setError('')
    try {
      if (archive) await inbox.fetchChatsArchive()
      else if (tab === 'requests') await inbox.fetchChatRequests()
      else if (!inbox.chatsHistory?.length) await inbox.fetchChatsHistory()
      if (!archive) await inbox.fetchChatRequestsCount()
    } catch (failure) {
      setError(apiErrorMessage(failure, labels.error))
    } finally {
      setLoading(false)
    }
  }, [archive, inbox, labels.error, tab])

  useEffect(() => { void load() }, [load])

  const chats = (archive ? inbox.chatsArchive : inbox.chatsHistory) || []
  const visibleChats = useMemo(() => {
    const base = tab === 'groups' ? chats.filter((item: ChatListItem) => item.type === 'group' || item.is_group) : chats
    const needle = query.trim().toLowerCase()
    return needle ? base.filter((item: ChatListItem) => String(item.chat_info?.name || '').toLowerCase().includes(needle)) : base
  }, [chats, query, tab])
  const requests = (inbox.chatRequests || []) as ChatRequest[]

  return (
    <section className="messenger-history-pane">
      <div className="messenger-history-head">
        <SectionHeader
          title={archive ? labels.archive : labels.messages}
          onBack={archive ? () => props.navigate({ name: 'messenger_inbox' }) : undefined}
          action={!archive ? (
            <div className="messenger-history-actions">
              <GlassButton
                size="sm"
                material="tinted"
                className="messenger-history-action"
                onClick={() => props.navigate({ name: 'messenger_group_create' })}
                icon={<Icon name="group" size="small" />}
                iconPosition="start"
                aria-label={labels.createGroup}
                title={labels.createGroup}
              >
                {labels.createGroup}
              </GlassButton>
              <GlassButton
                size="sm"
                material="tinted"
                className="messenger-history-action messenger-history-action--icon"
                onClick={() => props.navigate({ name: 'messenger_archive' })}
                icon={<Icon name="archive" size="small" />}
                aria-label={labels.archive}
                title={labels.archive}
              />
            </div>
          ) : undefined}
        />
        <ConnectionAlert labels={labels} connected={connection.connected} />
      </div>
      {!archive ? (
        <GlassSegmentedTabs
          value={tab}
          onChange={value => setTab(value as typeof tab)}
          label={labels.messages}
          options={[
            { value: 'chats', label: labels.chats },
            { value: 'groups', label: labels.groups },
            { value: 'requests', label: `${labels.requests}${inbox.chatRequestsCount ? ` (${inbox.chatRequestsCount})` : ''}` },
          ]}
        />
      ) : null}
      {archive ? (
        <div className="messenger-history-callout">
          <Icon name="archive" size="small" />
          <span><strong>{labels.archivedChats}</strong>{labels.archivedChatsDescription}</span>
        </div>
      ) : tab === 'requests' ? (
        <div className="messenger-history-callout">
          <Icon name="info" size="small" />
          <span><strong>{labels.requests}</strong>{labels.requestsDescription}</span>
        </div>
      ) : null}
      {tab !== 'requests' || archive ? (
        <SearchField value={query} onChange={setQuery} onClear={() => setQuery('')} placeholder={labels.search} />
      ) : null}
      <div className="messenger-history-scroll">
        {loading ? <LoadingRows /> : error ? <ErrorState message={error} onRetry={() => void load()} labels={labels} /> : archive || tab !== 'requests' ? (
          visibleChats.length ? visibleChats.map((item: ChatListItem) => (
            <ChatListItemView
              key={item.chat_id}
              chat={item}
              typing={typing[item.chat_id]}
              selected={selectedChatId === item.chat_id || chat.chatData?.chat_id === item.chat_id}
              labels={labels}
              onOpen={() => {
                item.unread_messages_count = { raw: 0, formatted: 0 }
                props.navigate({ name: 'messenger_chat', params: { chat_id: item.chat_id } })
              }}
            />
          )) : <EmptyState title={query ? labels.noChatsFound : archive ? labels.noChatArchive : labels.noChatHistory} />
        ) : requests.length ? requests.map(request => (
          <RequestItemView
            key={request.id}
            request={request}
            selected={selectedChatId === request.relations.chat.chat_id}
            labels={labels}
            onOpen={() => props.navigate({ name: 'messenger_group_show', params: { chat_id: request.relations.chat.chat_id } })}
          />
        )) : <EmptyState title={labels.noChatRequests} />
        }
      </div>
    </section>
  )
}

function InboxPane({ props, labels }: { props: MessengerProps; labels: MessengerLabels }) {
  const auth = useStoreRefresh(useAuthStore())
  const user = props.user || auth.userData
  return (
    <main className="messenger-blank-pane">
      <div className="messenger-blank-content">
        <Avatar user={user} size="medium" />
        <h2>{t('chat.inbox_state.title', `欢迎来到 ${props.appName || 'ColibriPlus'}`)}</h2>
        <p>{t('chat.inbox_state.desc', '选择一个聊天，或从左侧创建一个新的群组。')}</p>
      </div>
    </main>
  )
}

function DirectChatInfo({
  data,
  labels,
  navigate,
  onClose,
  onUpdated,
}: {
  data: ChatData
  labels: MessengerLabels
  navigate: MessengerProps['navigate']
  onClose: () => void
  onUpdated: () => void
}) {
  const chatStore = useStoreRefresh(useChatStore())
  const blocked = Boolean(data.chat_info?.meta?.relationship?.block?.blocking)
  const [isArchived, setIsArchived] = useState(Boolean(data.meta?.is_archived))
  const [participants, setParticipants] = useState<Participant[]>([])
  const [loading, setLoading] = useState(true)
  useEffect(() => {
    let alive = true
    void chatStore.fetchChatParticipants().then(() => {
      if (alive) {
        setParticipants([...(chatStore.chatParticipants || [])])
        setLoading(false)
      }
    }).catch(() => alive && setLoading(false))
    return () => { alive = false }
  }, [chatStore, data.chat_id])

  const mutate = async (action: () => Promise<void>, success: string) => {
    try {
      await action()
      safeNotifySuccess(success)
      onUpdated()
    } catch (failure) {
      safeNotifyError(failure, labels.error)
    }
  }

  const clearConversation = async () => {
    await confirmViaEventBus({
      title: t('prompt.clear_conversation.title', labels.clearConversation),
      description: t('prompt.clear_conversation.desc', '清空后，你将无法在当前会话中看到这些消息。'),
      confirmButtonText: t('prompt.clear_conversation.confirm', labels.clearConversation),
      onConfirm: () => mutate(() => chatStore.clearChatConversation(), labels.clearConversation),
    })
  }

  const deleteChat = async () => {
    await confirmViaEventBus({
      title: t('prompt.delete_chat.title', labels.deleteChat),
      description: t('prompt.delete_chat.desc', '删除后会从你的聊天列表中移除。'),
      onConfirm: async () => {
        await mutate(() => chatStore.deleteChat(), labels.deleteChat)
        navigate({ name: 'messenger_inbox' })
      },
    })
  }

  return (
    <aside className="messenger-detail-pane">
      <SectionHeader title={labels.messages} action={<button type="button" className="messenger-icon-button" onClick={onClose} aria-label={labels.close || labels.cancel}><Icon name="close" /></button>} />
      <div className="messenger-detail-scroll">
        <div className="messenger-detail-summary">
          <Avatar user={data.chat_info} size="large" />
          <h2>{data.chat_info?.name}<Verified verified={data.chat_info?.verified} /></h2>
          <p>{data.chat_info?.last_active?.formatted || 'N/A'}</p>
          {data.chat_info?.description ? <div className="messenger-markdown" dangerouslySetInnerHTML={{ __html: mdInlineRenderer(data.chat_info.description) }} /> : null}
          {data.chat_info?.followers_count ? <small>{data.chat_info.followers_count.formatted} followers</small> : null}
          {!blocked && data.chat_info?.username ? <GlassButton size="md" material="tinted" onClick={() => navigate({ name: 'profile_index', params: { id: data.chat_info.username || '' } })}>{labels.viewProfile}</GlassButton> : null}
        </div>
        <div className="messenger-detail-block">
          <h3>{labels.participants}</h3>
          {loading ? <LoadingRows count={3} /> : participants.length ? participants.map(participant => <ParticipantRow key={participant.participant_id} participant={participant} labels={labels} navigate={navigate} />) : <p className="messenger-muted">{labels.noParticipants}</p>}
        </div>
        <div className="messenger-detail-actions">
          <ActionButton
            icon={isArchived ? 'inbox' : 'archive'}
            label={isArchived ? labels.unarchiveChat : labels.archiveChat}
            onClick={() => void mutate(
              async () => {
                if (isArchived) await chatStore.unarchiveChat(data.chat_id)
                else await chatStore.archiveChat(data.chat_id)
                setIsArchived(!isArchived)
              },
              isArchived ? labels.unarchiveChat : labels.archiveChat,
            )}
          />
          <ActionButton icon="trash" label={labels.clearConversation} onClick={() => void clearConversation()} />
          {!blocked ? <ActionButton icon="info" label={labels.reportUser.replace('{user_name}', data.chat_info?.name || '')} tone="danger" onClick={() => { onClose(); emitReport('user', data.chat_info?.id || 0) }} /> : null}
          <ActionButton icon="trash" label={data.is_group ? labels.deleteGroup : labels.deleteChat} tone="danger" onClick={() => void deleteChat()} />
        </div>
        <p className="messenger-created-at">{formatLabel(labels.createdAt, data.date?.iso || '')}</p>
      </div>
    </aside>
  )
}

function ChatHeader({ data, typing, labels, navigate, onInfo, onBack }: { data: ChatData; typing: any; labels: MessengerLabels; navigate: MessengerProps['navigate']; onInfo: () => void; onBack: () => void }) {
  const isGroup = Boolean(data.is_group)
  return (
    <header className="messenger-chat-header">
      <button type="button" className="messenger-icon-button messenger-chat-header__back" onClick={onBack} aria-label={labels.backToChats}>
        <Icon name="back" />
      </button>
      <button type="button" className="messenger-chat-header__identity" onClick={onInfo}>
        <Avatar user={data.chat_info} size="small" />
        <span><strong>{data.chat_info?.name}<Verified verified={data.chat_info?.verified} /></strong><small>{isGroup ? formatLabel(labels.participantsCount, data.chat_info?.participants_count?.formatted || 0) : typing?.is_typing ? labels.typing : data.chat_info?.last_active?.formatted || 'N/A'}</small></span>
      </button>
      <button type="button" className="messenger-icon-button" onClick={onInfo} aria-label={labels.groupInfo}><Icon name={isGroup ? 'info' : 'more'} /></button>
    </header>
  )
}

function ChatComposer({
  chatId,
  labels,
  user,
  connection,
  blocked,
  onSent,
}: {
  chatId: string
  labels: MessengerLabels
  user: any
  connection: MessengerConnection
  blocked: boolean
  onSent: () => void
}) {
  const chatStore = useStoreRefresh(useChatStore())
  const [value, setValue] = useState('')
  const [reply, setReply] = useState<MessageData | null>(null)
  const [submitting, setSubmitting] = useState(false)
  const [emojiOpen, setEmojiOpen] = useState(false)
  const inputRef = useRef<HTMLTextAreaElement>(null)
  const imageRef = useRef<HTMLInputElement>(null)
  const sendTyping = useMessageTyping(chatId, user, connection)

  const setReplyAndFocus = useCallback((message: MessageData) => {
    setReply(message)
    window.setTimeout(() => inputRef.current?.focus(), 0)
  }, [])
  useGlobalReplyBridge(setReplyAndFocus)

  const submit = async (event?: React.FormEvent) => {
    event?.preventDefault()
    if (submitting || !value.trim()) return
    setSubmitting(true)
    try {
      await chatStore.sendMessage({ content: value.trim(), ...(reply ? { parent_id: reply.id } : {}) })
      setValue('')
      setReply(null)
      colibriSounds.chatMessageSent()
      onSent()
    } catch (failure) {
      safeNotifyError(failure, labels.error)
    } finally {
      setSubmitting(false)
    }
  }

  const sendImage = async (file?: File) => {
    if (!file || submitting) return
    setSubmitting(true)
    try {
      await chatStore.sendMediaMessage({ type: 'image', extension: file.name.split('.').pop(), file })
      colibriSounds.chatMessageSent()
      onSent()
    } catch (failure) {
      safeNotifyError(failure, labels.error)
    } finally {
      setSubmitting(false)
      if (imageRef.current) imageRef.current.value = ''
    }
  }

  if (blocked) return <div className="messenger-composer-lock">{labels.blockedUser}</div>

  return (
    <form className={`messenger-composer${reply ? ' has-reply' : ''}`} onSubmit={submit}>
      {reply ? <div className="messenger-composer-reply"><MessageReplyQuote message={reply} labels={labels} /><button type="button" onClick={() => setReply(null)} aria-label={labels.cancel}><Icon name="close" size="small" /></button></div> : null}
      <div className="messenger-composer__row">
        <div className="messenger-composer__emoji">
          <button type="button" onClick={() => setEmojiOpen(open => !open)} disabled={submitting} aria-label={labels.addReaction}><Icon name="smile" /></button>
          {emojiOpen ? <ReactionPicker labels={labels} emojiAssetBase={(globalThis as any).embedder?.('links.assets.emoji')} onSelect={emoji => { setValue(current => `${current}${String.fromCodePoint(...emoji.split('-').map(part => parseInt(part, 16)))}`); setEmojiOpen(false); inputRef.current?.focus() }} /> : null}
        </div>
        <textarea
          ref={inputRef}
          value={value}
          onChange={event => { setValue(event.target.value); sendTyping() }}
          onKeyDown={event => { if (event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); void submit() } }}
          placeholder={reply ? labels.writeReply : labels.writeMessage}
          rows={1}
          disabled={submitting}
        />
        <div className="messenger-composer__actions">
          {value.trim() ? <button type="submit" disabled={submitting} aria-label={labels.send}><Icon name="send" /></button> : <button type="button" disabled={submitting} onClick={() => imageRef.current?.click()} aria-label={labels.imageMessage}><Icon name="image" /></button>}
        </div>
      </div>
      <input ref={imageRef} type="file" accept="image/jpeg,image/png,image/webp,image/heic,image/heif" hidden onChange={event => void sendImage(event.target.files?.[0])} />
    </form>
  )
}

function ChatPage({ props, labels, connection }: { props: MessengerProps; labels: MessengerLabels; connection: MessengerConnection }) {
  const chatId = String(props.routeParams?.chat_id || '')
  const chatStore = useStoreRefresh(useChatStore())
  const auth = useStoreRefresh(useAuthStore())
  const user = props.user || auth.userData
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [infoOpen, setInfoOpen] = useState(false)
  const [typing, setTyping] = useState<any>({ is_typing: false, user: null })
  const [messages, setMessages] = useState<MessageData[]>([])
  const [revision, setRevision] = useState(0)
  const refreshMessages = useCallback(() => {
    setMessages([...(chatStore.chatMessages || [])])
    setRevision(value => value + 1)
  }, [chatStore])

  useEffect(() => {
    let alive = true
    setLoading(true)
    setError('')
    setMessages([])
    void (async () => {
      try {
        await chatStore.fetchChatData(chatId)
        await chatStore.fetchChatMessages()
        if (!alive) return
        if (chatStore.chatMessages?.length) chatStore.markMessagesAsRead()
        setMessages([...(chatStore.chatMessages || [])])
        setLoading(false)
      } catch (failure) {
        if (!alive) return
        setError(apiErrorMessage(failure, labels.error))
        setLoading(false)
      }
    })()
    return () => {
      alive = false
    }
  }, [chatId, chatStore, labels.error])

  useEffect(() => {
    setTyping({ is_typing: false, user: null })
    if (loading || !connection.connected || !connection.echo || !chatId) return undefined

    return subscribeMessengerChat(connection.echo, chatId, {
      received(event) {
        const message = event?.data as MessageData
        if (!message || String(message.chat_uuid) !== chatId) return
        chatStore.appendMessage(message)
        setMessages([...(chatStore.chatMessages || [])])
        setRevision(value => value + 1)
        if (String(message.user_id) !== String(user?.id)) {
          colibriSounds.activeChatMessageReceived()
          chatStore.markMessagesAsRead()
        }
      },
      deleted(event) {
        chatStore.markMessageAsDeleted(event?.data?.message_id)
        setMessages([...(chatStore.chatMessages || [])])
      },
      read(event) {
        chatStore.updateLastReadMessageForParticipant(event?.data || {})
        setRevision(value => value + 1)
      },
      typing(event) {
        setTyping(event?.data || { is_typing: false, user: null })
      },
    })
  }, [chatId, chatStore, connection.connected, connection.echo, connection.version, loading, user?.id])

  const data = chatStore.chatData as ChatData
  const isGroup = Boolean(data?.is_group)
  const messagesToRender = messages.length ? messages : (chatStore.chatMessages || []) as MessageData[]
  const scrollRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    if (!loading) {
      const node = scrollRef.current
      if (node) node.scrollTop = node.scrollHeight
    }
  }, [loading, messagesToRender.length, revision])

  const deleteMessage = async (message: MessageData) => {
    const sender = String(message.user_id) === String(user?.id)
    await confirmViaEventBus({
      title: t('prompt.delete_message.title', labels.deleteMessage),
      description: t(sender ? 'prompt.delete_message.description' : 'prompt.delete_message_for_me.description', labels.deleteMessage),
      confirmButtonText: t('prompt.delete_message.delete_for_me', '仅为我删除'),
      confirmSecondary: sender,
      confirmSecondaryText: labels.deleteForAll,
      onConfirm: async () => {
        await chatStore.deleteMessage(message.id, false)
        refreshMessages()
        safeNotifySuccess(labels.deleteMessage)
      },
      onConfirmSecondary: async () => {
        await chatStore.deleteMessage(message.id, true)
        const current = (chatStore.chatMessages || []).map((item: MessageData) => item.id === message.id ? { ...item, meta: { ...item.meta, is_deleted: true } } : item)
        chatStore.chatMessages = current
        refreshMessages()
      },
    })
  }

  const replyToMessage = (message: MessageData) => colibriEventBus.emit('messenger-message:reply', { messageData: message })
  const copyMessage = async (message: MessageData) => {
    try {
      await navigator.clipboard.writeText(message.content || '')
      safeNotifySuccess(labels.copy)
    } catch {
      safeNotifyError(labels.error, labels.error)
    }
  }
  const addReaction = async (message: MessageData, reactionId: string) => {
    if (!reactionId) return
    try {
      const response = await messengerApi().with({ unified_id: reactionId, message_id: message.id }).sendTo('chat/message/add-reaction')
      chatStore.chatMessages = (chatStore.chatMessages || []).map((item: MessageData) => item.id === message.id
        ? { ...item, relations: { ...item.relations, reactions: response.data.data || [] } }
        : item)
      refreshMessages()
    } catch (failure) {
      safeNotifyError(failure, labels.error)
    }
  }

  if (error) return <main className="messenger-chat-pane"><ErrorState message={error} labels={labels} onRetry={() => window.location.reload()} /></main>
  if (loading || !data?.chat_info) return <main className="messenger-chat-pane"><LoadingRows count={5} /></main>

  return (
    <main className="messenger-chat-pane">
      <ChatHeader
        data={data}
        typing={typing}
        labels={labels}
        navigate={props.navigate}
        onBack={() => props.navigate({ name: 'messenger_inbox' })}
        onInfo={() => setInfoOpen(open => !open)}
      />
      <div className="messenger-chat-scroll" ref={scrollRef}>
        <div className="messenger-chat-overview">
          <Avatar user={data.chat_info} size="medium" />
          <h2>{data.chat_info.name}<Verified verified={data.chat_info.verified} /></h2>
          <p>{isGroup ? `${labels.group} · ${formatLabel(labels.participantsCount, data.chat_info.participants_count?.formatted || 0)}` : data.chat_info.last_active?.formatted || 'N/A'}</p>
          {data.chat_info.description ? <div className="messenger-markdown" dangerouslySetInnerHTML={{ __html: mdInlineRenderer(data.chat_info.description) }} /> : null}
          {!isGroup && data.chat_info.followers_count ? <small>{data.chat_info.followers_count.formatted} followers</small> : null}
        </div>
        <div className="messenger-message-list">
          {messagesToRender.length ? messagesToRender.map((message, index) => {
            const previous = messagesToRender[index - 1]
            const compact = Boolean(previous && previous.user_id === message.user_id && previous.date?.generic === message.date?.generic)
            const dateBreak = Boolean(previous && previous.date?.generic !== message.date?.generic)
            const isSeen = Boolean((chatStore.otherParticipants || []).some((participant: any) => participant.last_read_message_id >= message.id))
            return (
              <div key={message.id}>
                {dateBreak ? <div className="messenger-date-break">{message.date?.date}</div> : null}
                <MessageBubble
                  message={message}
                  compact={compact}
                  isSender={String(message.user_id) === String(user?.id)}
                  isSeen={isSeen}
                  labels={labels}
                  emojiAssetBase={props.emojiAssetBase}
                  onReply={replyToMessage}
                  onCopy={copyMessage}
                  onDelete={messageToDelete => void deleteMessage(messageToDelete)}
                  onReaction={addReaction}
                />
              </div>
            )
          }) : <EmptyState title={labels.noMessages} />}
          {typing?.is_typing ? <div className="messenger-typing">{typing.user?.name ? `${typing.user.name} ${labels.typing}` : labels.typing}<span className="messenger-typing-dots"><i /><i /><i /></span></div> : null}
        </div>
      </div>
      <ChatComposer
        chatId={chatId}
        labels={labels}
        user={user}
        connection={connection}
        blocked={!isGroup && Boolean(data.chat_info?.meta?.relationship?.block?.blocking)}
        onSent={() => refreshMessages()}
      />
      {infoOpen ? (isGroup ? <GroupShowPanel data={null} groupId={chatId} props={props} labels={labels} onClose={() => setInfoOpen(false)} /> : <DirectChatInfo data={data} labels={labels} navigate={props.navigate} onClose={() => setInfoOpen(false)} onUpdated={refreshMessages} />) : null}
    </main>
  )
}

function GroupShowPanel({ data, groupId, props, labels, onClose }: { data: GroupData | null; groupId: string; props: MessengerProps; labels: MessengerLabels; onClose: () => void }) {
  if (data) return null
  return <GroupShowPage props={{ ...props, routeName: 'messenger_group_show', routeParams: { chat_id: groupId } }} labels={labels} embedded onClose={onClose} />
}

function GroupEditorPage({ props, labels }: { props: MessengerProps; labels: MessengerLabels }) {
  const group = useStoreRefresh(useGroupStore())
  const chatId = String(props.routeParams?.chat_id || '')
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [uploadProgress, setUploadProgress] = useState(0)
  const [data, setData] = useState<EditGroupData | null>(null)
  const [form, setForm] = useState({ chat_id: chatId, name: '', description: '', visibility: true })
  const avatarRef = useRef<HTMLInputElement>(null)

  useEffect(() => {
    let alive = true
    void group.fetchEditGroup(chatId).then(() => {
      if (!alive) return
      const next = group.editGroupData as EditGroupData | null
      if (!next) {
        props.navigate({ name: 'error_404' })
        return
      }
      setData(next)
      setForm({ chat_id: chatId, name: next.name || '', description: next.description || '', visibility: next.visibility === 'public' })
      setLoading(false)
    }).catch(() => alive && setLoading(false))
    return () => { alive = false }
  }, [chatId, group])

  const submit = async (event: React.FormEvent) => {
    event.preventDefault()
    if (!form.name.trim() || saving) return
    setSaving(true)
    try {
      await messengerApi().with({ ...form, name: form.name.trim(), description: form.description.trim() }).sendTo('groups/update')
      safeNotifySuccess(labels.save)
      props.navigate({ name: 'messenger_group_show', params: { chat_id: chatId } })
    } catch (failure) {
      safeNotifyError(failure, labels.error)
    } finally {
      setSaving(false)
    }
  }

  const updateAvatar = async (file?: File) => {
    if (!file || saving) return
    setSaving(true)
    const body = new FormData()
    body.append('avatar_file', file)
    body.append('chat_id', chatId)
    try {
      const response = await messengerApi().with(body).withHeaders({ 'Content-Type': 'multipart/form-data' }).uploadProgress((event: ProgressEvent) => {
        if (event.total) setUploadProgress(Math.round((event.loaded / event.total) * 100))
      }).sendTo('groups/avatar/update')
      setData(current => current ? { ...current, avatar_url: response.data.data.avatar_url } : current)
    } catch (failure) {
      safeNotifyError(failure, labels.error)
    } finally {
      setUploadProgress(0)
      setSaving(false)
    }
  }

  if (loading || !data) return <main className="messenger-content-pane"><LoadingRows count={5} /></main>
  return (
    <main className="messenger-content-pane">
      <SectionHeader title={data.is_draft ? labels.createGroup : labels.editGroup} onBack={() => props.navigate({ name: 'messenger_inbox' })} />
      {uploadProgress ? <div className="messenger-progress"><span style={{ width: `${uploadProgress}%` }} /></div> : null}
      <div className="messenger-editor-scroll">
        <form className="messenger-group-editor" onSubmit={submit}>
          <div className="messenger-group-editor__intro">
            <div className="messenger-avatar-editor">
              <Avatar user={{ avatar_url: data.avatar_url, name: data.name }} size="large" />
              <button type="button" onClick={() => avatarRef.current?.click()} disabled={saving} aria-label={labels.edit}><Icon name="edit" size="small" /></button>
              <input ref={avatarRef} type="file" accept="image/*" hidden onChange={event => void updateAvatar(event.target.files?.[0])} />
            </div>
            <h2>{data.is_draft ? labels.createGroup : labels.editGroup}</h2>
            <p>{data.is_draft ? '创建一个新的群组，与更多人保持联系。' : '更新群组名称、简介和可见性。'}</p>
          </div>
          <label className="messenger-form-field"><span>{labels.groupName}</span><input value={form.name} maxLength={100} onChange={event => setForm(current => ({ ...current, name: event.target.value }))} required /></label>
          {!data.is_draft ? <label className="messenger-form-field"><span>{labels.groupDescription}</span><textarea value={form.description} maxLength={240} rows={4} onChange={event => setForm(current => ({ ...current, description: event.target.value }))} /></label> : null}
          <div className="messenger-form-switch">
            <div><strong>{labels.groupVisibility}</strong><span>{labels.groupVisibilityDescription}</span></div>
            <Switch checked={form.visibility} onChange={checked => setForm(current => ({ ...current, visibility: checked }))} label={labels.groupVisibility} />
          </div>
          <div className="messenger-form-actions"><GlassButton type="submit" size="md" material="tinted" disabled={saving || !form.name.trim()}>{saving ? labels.loading : data.is_draft ? labels.continue : labels.save}</GlassButton></div>
        </form>
      </div>
    </main>
  )
}

function RecentJoins({ group, labels, navigate }: { group: GroupData; labels: MessengerLabels; navigate: MessengerProps['navigate'] }) {
  const store = useStoreRefresh(useGroupStore())
  const joins = store.groupRecentJoins || []
  const [loading, setLoading] = useState(true)
  useEffect(() => {
    void store.fetchGroupRecentJoins().finally(() => setLoading(false))
  }, [group.chat_id, store])
  return (
    <div className="messenger-recent-joins">
      <h3>{labels.recentJoins}</h3>
      {loading ? <LoadingRows count={2} /> : joins.length ? <div className="messenger-recent-joins__grid">{joins.map((item: Participant) => <button type="button" key={item.participant_id} onClick={() => navigate({ name: 'profile_index', params: { id: item.relations.user.username || '' } })}><Avatar user={item.relations.user} size="normal" /><small>{item.relations.user.name}</small></button>)}</div> : <p className="messenger-muted">{labels.noRecentJoins}</p>}
    </div>
  )
}

function GroupParticipantsPanel({ group, props, labels, onClose }: { group: GroupData; props: MessengerProps; labels: MessengerLabels; onClose: () => void }) {
  const store = useStoreRefresh(useGroupStore())
  const [query, setQuery] = useState('')
  const [selectMode, setSelectMode] = useState(false)
  const [selected, setSelected] = useState<(string | number)[]>([])
  const [loading, setLoading] = useState(true)
  const participants = (store.groupParticipants || []) as Participant[]
  useEffect(() => { void store.fetchGroupParticipants().finally(() => setLoading(false)) }, [group.chat_id, store])
  const list = participants.filter(item => !query || String(item.relations.user.name || '').toLowerCase().includes(query.toLowerCase()))
  const canDelete = Boolean(group.meta?.permissions?.can_delete_participant)
  const remove = async () => {
    try {
      await messengerApi().with({ chat_id: group.chat_id, ids: selected }).delete('groups/participant/delete')
      store.groupParticipants = participants.filter(item => !selected.includes(item.participant_id))
      setSelected([])
      setSelectMode(false)
      safeNotifySuccess(labels.deleteMessage)
    } catch (failure) {
      safeNotifyError(failure, labels.error)
    }
  }
  return (
    <aside className="messenger-detail-pane messenger-group-participants">
      <SectionHeader title={labels.participants} description={labels.noParticipants} action={<div className="messenger-inline-actions">{canDelete ? <button type="button" className="messenger-text-button" onClick={() => setSelectMode(open => !open)}>{selectMode ? labels.done : labels.edit}</button> : null}<button type="button" className="messenger-icon-button" onClick={onClose} aria-label={labels.cancel}><Icon name="close" /></button></div>} />
      <SearchField value={query} onChange={setQuery} onClear={() => setQuery('')} placeholder={labels.search} />
      <div className="messenger-detail-scroll">{loading ? <LoadingRows count={5} /> : list.length ? list.map(item => <ParticipantRow key={item.participant_id} participant={item} selected={selected.includes(item.participant_id)} disabled={Boolean(item.meta?.is_admin)} onSelect={selectMode && !item.meta?.is_admin ? () => setSelected(current => current.includes(item.participant_id) ? current.filter(id => id !== item.participant_id) : [...current, item.participant_id]) : undefined} labels={labels} navigate={props.navigate} />) : <EmptyState title={labels.noParticipants} />}</div>
      {selectMode ? <div className="messenger-panel-footer"><GlassButton size="md" material="tinted" disabled={!selected.length} onClick={() => void remove()}>{labels.deleteMessage} ({selected.length})</GlassButton></div> : null}
    </aside>
  )
}

function InviteParticipants({ group, props, labels, onClose }: { group: GroupData; props: MessengerProps; labels: MessengerLabels; onClose: () => void }) {
  const [query, setQuery] = useState('')
  const [invitees, setInvitees] = useState<any[]>([])
  const [pending, setPending] = useState<any[]>([])
  const [selected, setSelected] = useState<(string | number)[]>([])
  const [loading, setLoading] = useState(true)
  const [submitting, setSubmitting] = useState(false)
  const search = useCallback(async () => {
    setLoading(true)
    try {
      const [searchResponse, pendingResponse] = await Promise.all([
        messengerApi().with({ chat_id: group.chat_id, query }).sendTo('groups/invite/search'),
        messengerApi().getFrom(`groups/${group.chat_id}/invite/pending`),
      ])
      setInvitees(searchResponse.data.data || [])
      setPending(pendingResponse.data.data || [])
    } catch {
      setInvitees([])
    } finally {
      setLoading(false)
    }
  }, [group.chat_id, query])
  useEffect(() => {
    const timer = window.setTimeout(() => void search(), 180)
    return () => window.clearTimeout(timer)
  }, [search])
  const invite = async () => {
    setSubmitting(true)
    try {
      await messengerApi().with({ chat_id: group.chat_id, ids: selected }).sendTo('groups/invite/send')
      safeNotifySuccess(labels.sendInvitations)
      onClose()
    } catch (failure) {
      safeNotifyError(failure, labels.error)
    } finally {
      setSubmitting(false)
    }
  }
  return (
    <div className="messenger-modal-backdrop" role="presentation" onMouseDown={event => { if (event.target === event.currentTarget) onClose() }}>
      <section className="messenger-modal" role="dialog" aria-modal="true">
        <SectionHeader title={labels.inviteParticipants} description={labels.addParticipants} action={<button type="button" className="messenger-icon-button" onClick={onClose} aria-label={labels.cancel}><Icon name="close" /></button>} />
        <SearchField value={query} onChange={setQuery} onClear={() => setQuery('')} placeholder={labels.search} />
        {pending.length ? <div className="messenger-pending"><h3>{labels.pendingInvitations}</h3><div>{pending.map(item => <Avatar key={item.id} user={item.relations.user} size="small" />)}</div></div> : null}
        <div className="messenger-modal-scroll">{loading ? <LoadingRows count={5} /> : invitees.length ? invitees.map(item => <ParticipantRow key={item.id} participant={{ participant_id: item.id, meta: {}, relations: { user: item.relations.user } }} selected={selected.includes(item.id)} disabled={!item.meta?.can_invite} onSelect={item.meta?.can_invite ? () => setSelected(current => current.includes(item.id) ? current.filter(id => id !== item.id) : [...current, item.id]) : undefined} labels={labels} navigate={props.navigate} />) : <EmptyState title={labels.noResults} />}</div>
        <div className="messenger-modal-footer"><p>{labels.invitationDescription.replace('{days}', String((globalThis as any).config?.('chat.group.invite_expire_days', 7) || 7))}</p><GlassButton size="md" material="tinted" disabled={!selected.length || submitting} onClick={() => void invite()}>{labels.sendInvitations} ({selected.length})</GlassButton></div>
      </section>
    </div>
  )
}

function GroupShowPage({
  props,
  labels,
  embedded = false,
  onClose,
}: {
  props: MessengerProps
  labels: MessengerLabels
  embedded?: boolean
  onClose?: () => void
}) {
  const groupStore = useStoreRefresh(useGroupStore())
  const chatStore = useStoreRefresh(useChatStore())
  const inboxStore = useStoreRefresh(useInboxStore())
  const groupId = String(props.routeParams?.chat_id || '')
  const [loading, setLoading] = useState(true)
  const [group, setGroup] = useState<GroupData | null>(null)
  const [participantsOpen, setParticipantsOpen] = useState(false)
  const [inviteOpen, setInviteOpen] = useState(false)
  const [working, setWorking] = useState(false)

  useEffect(() => {
    let alive = true
    setLoading(true)
    void groupStore.fetchGroupData(groupId).then(() => {
      if (!alive) return
      if (!groupStore.groupData) {
        props.navigate({ name: 'error_404' })
        return
      }
      setGroup({ ...(groupStore.groupData as GroupData) })
      setLoading(false)
    }).catch(() => alive && setLoading(false))
    return () => { alive = false }
  }, [groupId, groupStore])

  if (loading || !group) return <main className="messenger-content-pane"><LoadingRows count={6} /></main>

  const mutate = async (action: () => Promise<any>, success: string) => {
    setWorking(true)
    try {
      await action()
      safeNotifySuccess(success)
      return true
    } catch (failure) {
      safeNotifyError(failure, labels.error)
      return false
    } finally {
      setWorking(false)
    }
  }

  const leave = async () => {
    await confirmViaEventBus({
      title: labels.leaveGroup,
      description: '退出后你将无法继续发送消息。',
      confirmButtonText: labels.leaveGroup,
      onConfirm: async () => {
        await mutate(() => messengerApi().with({ chat_id: groupId }).sendTo('groups/leave'), labels.leaveGroup)
        inboxStore.removeChatFromHistory(groupId)
        props.navigate({ name: 'messenger_inbox' })
      },
    })
  }
  const deleteGroup = async () => {
    await confirmViaEventBus({
      title: labels.deleteGroup,
      description: '删除群组后，群组和聊天记录将不可恢复。',
      confirmButtonText: labels.deleteGroup,
      onConfirm: async () => {
        await mutate(() => messengerApi().with({ chat_id: groupId }).delete('groups/delete'), labels.deleteGroup)
        inboxStore.removeChatFromHistory(groupId)
        props.navigate({ name: 'messenger_inbox' })
      },
    })
  }
  const accept = async () => {
    await mutate(async () => {
      await messengerApi().with({ chat_id: groupId }).sendTo('groups/invite/accept')
      inboxStore.removeRequestFromHistory(groupId)
      props.navigate({ name: 'messenger_chat', params: { chat_id: groupId } })
    }, labels.accept)
  }
  const decline = async () => {
    await confirmViaEventBus({
      title: labels.decline,
      description: '拒绝后，这条群组邀请将从请求中移除。',
      confirmButtonText: labels.decline,
      onConfirm: async () => {
        await mutate(async () => {
          await messengerApi().with({ chat_id: groupId }).sendTo('groups/invite/decline')
          inboxStore.removeRequestFromHistory(groupId)
          props.navigate({ name: 'messenger_inbox' })
        }, labels.decline)
      },
    })
  }

  const main = (
    <main className="messenger-content-pane">
      <SectionHeader title={labels.groupInfo} onBack={embedded ? onClose : () => props.navigate({ name: 'messenger_inbox' })} action={<button type="button" className="messenger-icon-button" onClick={() => setParticipantsOpen(open => !open)} aria-label={labels.participants}><Icon name="users" /></button>} />
      <div className="messenger-editor-scroll">
        <div className="messenger-group-show">
          <Avatar user={{ avatar_url: group.avatar_url, name: group.name }} size="large" />
          <h2>{group.name}<Verified verified={group.verified} /></h2>
          <p>{formatLabel(labels.participantsCount, group.participants_count?.formatted || 0)}</p>
          {group.description ? <div className="messenger-markdown" dangerouslySetInnerHTML={{ __html: mdInlineRenderer(group.description) }} /> : null}
          <RecentJoins group={group} labels={labels} navigate={props.navigate} />
          <div className="messenger-group-actions">
            <ActionButton
              icon={group.meta?.is_archived ? 'inbox' : 'archive'}
              label={group.meta?.is_archived ? labels.unarchiveChat : labels.archiveChat}
              onClick={() => {
                const wasArchived = Boolean(group.meta?.is_archived)
                void mutate(
                  wasArchived ? () => chatStore.unarchiveChat(groupId) : () => chatStore.archiveChat(groupId),
                  wasArchived ? labels.unarchiveChat : labels.archiveChat,
                ).then(success => {
                  if (success) setGroup(current => current ? {
                    ...current,
                    meta: { ...current.meta, is_archived: !wasArchived },
                  } : current)
                })
              }}
            />
            {group.meta?.permissions?.can_add_participant ? <ActionButton icon="userPlus" label={labels.inviteParticipants} onClick={() => setInviteOpen(true)} /> : null}
            {group.meta?.is_participant || group.is_owner ? (group.is_owner ? <><ActionButton icon="trash" label={labels.deleteGroup} tone="danger" onClick={() => void deleteGroup()} /><ActionButton icon="edit" label={labels.editGroup} onClick={() => props.navigate({ name: 'messenger_group_edit', params: { chat_id: groupId } })} /></> : <><ActionButton icon="info" label={labels.reportGroup} tone="danger" onClick={() => emitReport('group', group.id)} /><ActionButton icon="userMinus" label={labels.leaveGroup} tone="danger" onClick={() => void leave()} /></>) : null}
          </div>
          {group.meta?.is_invited ? <div className="messenger-invitation-actions"><GlassButton size="md" material="tinted" disabled={working} onClick={() => void accept()}>{labels.accept}</GlassButton><GlassButton size="md" material="tinted" disabled={working} onClick={() => void decline()}>{labels.decline}</GlassButton></div> : null}
          <p className="messenger-created-at">{formatLabel(labels.createdAt, group.date?.iso || '')}</p>
        </div>
      </div>
    </main>
  )

  return (
    <>
      {main}
      {participantsOpen ? <GroupParticipantsPanel group={group} props={props} labels={labels} onClose={() => setParticipantsOpen(false)} /> : null}
      {inviteOpen ? <InviteParticipants group={group} props={props} labels={labels} onClose={() => setInviteOpen(false)} /> : null}
    </>
  )
}

function CreateGroupPage({ props, labels }: { props: MessengerProps; labels: MessengerLabels }) {
  const [error, setError] = useState('')
  useEffect(() => {
    let alive = true
    void messengerApi().getFrom('groups/create').then(response => {
      if (alive) props.navigate({ name: 'messenger_group_edit', params: { chat_id: response.data.data.relations.chat.chat_id } })
    }).catch(failure => alive && setError(apiErrorMessage(failure, labels.error)))
    return () => { alive = false }
  }, [labels.error])
  return error ? <main className="messenger-content-pane"><ErrorState message={error} labels={labels} onRetry={() => window.location.reload()} /></main> : <main className="messenger-content-pane"><div className="messenger-creating"><span>{labels.loading}</span><span className="messenger-typing-dots"><i /><i /><i /></span></div></main>
}

export default function MessengerPage(inputProps: MessengerProps) {
  const props = { ...inputProps, labels: labelsOf(inputProps.labels) }
  const labels = props.labels as MessengerLabels
  const routeView = props.routeView
    || (props.routeName === 'messenger_archive' ? 'archive'
      : props.routeName === 'messenger_chat' ? 'chat'
        : props.routeName === 'messenger_group_show' ? 'group-show'
          : props.routeName === 'messenger_group_edit' ? 'group-edit'
            : props.routeName === 'messenger_group_create' ? 'group-create' : 'inbox')
  const isArchive = routeView === 'archive'
  const isChat = routeView === 'chat'
  const isGroupShow = routeView === 'group-show'
  const isGroupEdit = routeView === 'group-edit'
  const isGroupCreate = routeView === 'group-create'
  const content = isChat ? <ChatPage props={props} labels={labels} /> : isGroupEdit ? <GroupEditorPage props={props} labels={labels} /> : isGroupCreate ? <CreateGroupPage props={props} labels={labels} /> : isGroupShow ? <GroupShowPage props={props} labels={labels} /> : <InboxPane props={props} labels={labels} />

  return (
    <div className="messenger-react-app">
      <MessengerActionRail props={props} labels={labels} />
      {!isGroupEdit && !isGroupCreate ? <HistoryPane props={props} labels={labels} archive={isArchive} /> : <HistoryPane props={props} labels={labels} />}
      {content}
    </div>
  )
}
