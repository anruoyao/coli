import { useCallback, useEffect, useRef, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassDialog, GlassDialogClose, GlassDialogContent, GlassDialogDescription, GlassDialogTitle } from '@glass/glass-dialog'
import { colibriEventBus } from '@/kernel/events/bus/index.js'
import { apiErrorMessage, decodeChatText, messengerApi, t, useRefreshingResource, useVisibleRefresh } from './api'
import { Avatar, ChatListItemView, EmptyState, ErrorState, GlassSegmentedTabs, Icon, LoadingRows, RequestItemView, SearchField, Verified } from './components'
import ChatPage from './ChatPage'
import { CreateGroupPage, GroupEditorPage, GroupShowPage } from './GroupPages'
import { useMessengerConnection, type MessengerConnection } from './realtime'
import type { ChatListItem, ChatRequest, MessengerProps, Recipient } from './types'
import './styles.css'

type PaneProps = { props: MessengerProps }

function RecipientDialog({ props, onClose, onStarted, returnFocus }: PaneProps & {
  onClose: () => void
  onStarted: (chatId: string) => void
  returnFocus: HTMLElement | null
}) {
  const { labels } = props
  const [query, setQuery] = useState('')
  const keyword = query.trim().replace(/^@+/, '').trim()
  const [result, setResult] = useState<{ query: string; users: Recipient[]; error?: string } | null>(null)
  const [attempt, setAttempt] = useState(0)
  const [starting, setStarting] = useState<Recipient['id'] | null>(null)
  const [startError, setStartError] = useState('')
  const busy = useRef(false)
  const alive = useRef(true)
  const searchRef = useRef<HTMLInputElement>(null)

  useEffect(() => {
    alive.current = true
    return () => { alive.current = false }
  }, [])

  useEffect(() => {
    let active = true
    if (!keyword) return
    const timer = window.setTimeout(async () => {
      try {
        const response = await messengerApi().params({ q: keyword }).getFrom('chats/recipients')
        if (active) setResult({ query: keyword, users: response.data.data || [] })
      } catch (failure) {
        if (active) setResult({ query: keyword, users: [], error: apiErrorMessage(failure, labels.error) })
      }
    }, 220)
    return () => { active = false; window.clearTimeout(timer) }
  }, [keyword, attempt, labels.error])

  const select = async (user: Recipient) => {
    if (busy.current || user.meta?.can_message === false) return
    busy.current = true
    setStarting(user.id)
    setStartError('')
    try {
      const response = await messengerApi().with({ user_id: user.id }).sendTo('chats/create')
      const chatId = response.data.data?.chat_id
      if (!chatId) throw new Error(labels.error)
      if (alive.current) onStarted(chatId)
    } catch (failure) {
      if (alive.current) setStartError(apiErrorMessage(failure, labels.error))
    } finally {
      busy.current = false
      if (alive.current) setStarting(null)
    }
  }
  const close = () => { if (!busy.current) onClose() }
  const pending = !!keyword && result?.query !== keyword

  return <GlassDialog open onOpenChange={open => { if (!open) close() }}>
    <GlassDialogContent className="messenger-recipient-dialog" finalFocus={returnFocus} initialFocus={() => searchRef.current}>
      <div className="messenger-dialog-heading">
        <div><GlassDialogTitle>{labels.newMessage}</GlassDialogTitle><GlassDialogDescription>{labels.findRecipient}</GlassDialogDescription></div>
        <GlassDialogClose className="w-12 !px-0" aria-label={labels.close || labels.cancel} disabled={starting !== null}><Icon name="close" /></GlassDialogClose>
      </div>
      <SearchField value={query} maxLength={100} inputRef={searchRef} disabled={starting !== null} onChange={value => { if (value.trim().replace(/^@+/, '').trim() !== keyword) setResult(null); setQuery(value); setStartError('') }} onClear={() => { setQuery(''); setResult(null); setStartError('') }} placeholder={labels.findRecipient} />
      {startError ? <p className="messenger-inline-error" role="alert">{startError}</p> : null}
      <div className="messenger-recipient-results" aria-busy={pending || undefined}>
        {!keyword ? <EmptyState title={labels.startSearch} /> : pending ? <LoadingRows count={4} /> : result?.error ? <ErrorState message={result.error} labels={labels} onRetry={() => { setResult(null); setAttempt(value => value + 1) }} /> : result?.users.length ? result.users.map(user => (
          <button key={user.id} type="button" className="messenger-recipient-row" disabled={starting !== null || user.meta?.can_message === false} onClick={() => void select(user)}>
            <Avatar user={user} />
            <span><strong>{user.name || user.username}<Verified verified={user.verified} /></strong><small>{user.meta?.can_message === false ? labels.blockedUser : `@${user.username || ''}`}</small></span>
            <Icon name={starting === user.id ? 'more' : 'chat'} />
          </button>
        )) : <EmptyState title={labels.noResults} />}
      </div>
    </GlassDialogContent>
  </GlassDialog>
}

function HistoryPane({ props, archive, connection, onCompose, onOpenChat }: PaneProps & {
  archive: boolean
  connection: MessengerConnection
  onCompose: (trigger: HTMLElement) => void
  onOpenChat: (chatId: string) => void
}) {
  const { labels } = props
  const [tab, setTab] = useState<'chats' | 'groups' | 'requests'>('chats')
  const [query, setQuery] = useState('')
  const history = useRefreshingResource<ChatListItem[]>(async () => {
    const response = await messengerApi().getFrom(archive ? 'archive' : 'chats')
    return response.data.data || []
  }, labels.error)
  const requests = useRefreshingResource<ChatRequest[]>(async () => {
    const response = await messengerApi().getFrom('chats/requests')
    return response.data.data || []
  }, labels.error)
  const { refresh: reloadHistory } = history
  const { refresh: reloadRequests } = requests
  const refresh = useCallback(() => {
    void reloadHistory()
    if (!archive) void reloadRequests()
  }, [archive, reloadHistory, reloadRequests])

  useVisibleRefresh(refresh, connection.connected ? 30000 : 12000, connection.version)
  useEffect(() => {
    colibriEventBus.on('messenger:refresh-inbox', refresh)
    colibriEventBus.on('relations:block-changed', refresh)
    return () => {
      colibriEventBus.off('messenger:refresh-inbox', refresh)
      colibriEventBus.off('relations:block-changed', refresh)
    }
  }, [refresh])

  const activeRequests = !archive && tab === 'requests'
  const source = activeRequests ? requests : history
  const needle = query.trim().toLocaleLowerCase()
  const visibleChats = (history.data || []).filter(item => {
    if (!archive && tab === 'groups' && !item.is_group && item.type !== 'group') return false
    return !needle || [decodeChatText(item.chat_info?.name), item.chat_info?.username, decodeChatText(item.last_message)].some(text => text?.toLocaleLowerCase().includes(needle))
  })
  const selectedChatId = String(props.routeParams?.chat_id || '')
  const totalUnread = (history.data || []).reduce((count, item) => count + (item.unread_messages_count?.raw || 0), 0)

  return <section className="messenger-history-pane" aria-label={archive ? labels.archivedChats : labels.messages}>
    <header className="messenger-history-head">
      <div className="messenger-history-title">
        {archive ? <button type="button" className="messenger-icon-button" onClick={() => props.navigate({ name: 'messenger_inbox' })} aria-label={labels.backToChats}><Icon name="back" /></button> : null}
        <div><h1>{archive ? labels.archive : labels.messages}</h1>{!archive && <span className="messenger-mailbox-status"><i className={connection.connected ? 'is-live' : ''} />{connection.connected ? labels.live : labels.wsUnavailable}</span>}</div>
        {!archive ? <GlassButton size="md" material="tinted" className="messenger-new-button w-10 !px-0" icon={<Icon name="edit" />} aria-label={labels.newMessage} title={labels.newMessage} onClick={event => onCompose(event.currentTarget)} /> : null}
      </div>
      {!archive ? <GlassSegmentedTabs label={labels.messages} value={tab} onChange={value => { setTab(value as typeof tab); setQuery('') }} options={[
        { value: 'chats', label: labels.chats },
        { value: 'groups', label: labels.groups },
        { value: 'requests', label: `${labels.requests}${requests.data?.length ? ` · ${requests.data.length}` : ''}` },
      ]} /> : <p className="messenger-history-note">{labels.archivedChatsDescription}</p>}
      {!activeRequests && <SearchField value={query} onChange={setQuery} onClear={() => setQuery('')} placeholder={labels.searchConversations} />}
      {activeRequests && <p className="messenger-history-note">{labels.requestsDescription}</p>}
    </header>
    <div className="messenger-history-scroll" aria-busy={!source.data && source.pending || undefined}>
      {source.error && source.data ? <div className="messenger-refresh-notice" role="status"><span>{source.error}</span><button onClick={refresh}>{labels.retry}</button></div> : null}
      {!source.data && source.pending ? <LoadingRows /> : !source.data && source.error ? <ErrorState message={source.error} labels={labels} onRetry={refresh} /> : activeRequests ? (
        requests.data?.length ? requests.data.map(request => <RequestItemView key={request.id} request={request} selected={selectedChatId === request.relations.chat.chat_id} labels={labels} onOpen={() => props.navigate({ name: 'messenger_group_show', params: { chat_id: request.relations.chat.chat_id } })} />) : <EmptyState title={labels.noChatRequests} />
      ) : visibleChats.length ? visibleChats.map(item => <ChatListItemView key={item.chat_id} chat={item} selected={selectedChatId === item.chat_id} labels={labels} onOpen={() => onOpenChat(item.chat_id)} />) : <EmptyState title={needle ? labels.noChatsFound : archive ? labels.noChatArchive : labels.noChatHistory} />}
    </div>
    <footer className="messenger-history-footer">
      {!archive && <>
        <button type="button" className="messenger-footer-link" onClick={() => props.navigate({ name: 'messenger_group_create' })}><Icon name="group" />{labels.createGroup}</button>
        <button type="button" className="messenger-icon-button" onClick={() => props.navigate({ name: 'messenger_archive' })} aria-label={labels.archive} title={labels.archive}><Icon name="archive" /></button>
      </>}
      {archive && <span className="messenger-footer-count">{history.data?.length || 0}</span>}
      {!archive && totalUnread > 0 && <span className="messenger-footer-unread" title={labels.newMessages} aria-label={`${totalUnread} ${labels.newMessages}`}>{totalUnread}</span>}
      <button type="button" className="messenger-icon-button messenger-refresh-button" onClick={refresh} aria-label={labels.refresh} title={labels.refresh} disabled={source.pending}><Icon name="refresh" /></button>
    </footer>
  </section>
}

function InboxPane({ props, archive, onCompose }: PaneProps & { archive: boolean; onCompose: (trigger: HTMLElement) => void }) {
  const { labels } = props
  return <main className="messenger-blank-pane">
    <div className="messenger-blank-content">
      <div className="messenger-correspondence-mark" aria-hidden="true">
        <div className="messenger-mark-orbit" />
        <span className="messenger-mark-note"><Icon name={archive ? 'archive' : 'chat'} /></span>
        {!archive && <span className="messenger-mark-avatar"><Avatar user={props.user} /></span>}
      </div>
      <h2>{archive ? labels.archiveEmptyTitle : labels.emptyTitle}</h2>
      <p>{archive ? labels.archiveEmptyDescription : labels.emptyDescription}</p>
      {archive ? <GlassButton material="tinted" size="lg" onClick={() => props.navigate({ name: 'messenger_inbox' })}>{labels.backToChats}</GlassButton> : <div className="messenger-blank-actions">
        <GlassButton size="lg" material="tinted" className="messenger-primary" icon={<Icon name="edit" />} onClick={event => onCompose(event.currentTarget)}>{labels.newMessage}</GlassButton>
        <GlassButton size="lg" material="tinted" className="messenger-secondary" onClick={() => props.navigate({ name: 'messenger_group_create' })}>{labels.createGroup}</GlassButton>
      </div>}
    </div>
  </main>
}

function AuthenticatedMessenger({ props }: PaneProps) {
  const { labels } = props
  const connection = useMessengerConnection()
  const [compose, setCompose] = useState(false)
  const returnFocus = useRef<HTMLElement | null>(null)
  const [archiveContext, setArchiveContext] = useState(false)
  const view = props.routeView || 'inbox'
  const archive = view === 'archive' || (view === 'chat' && archiveContext)
  const chatId = String(props.routeParams?.chat_id || '')
  const drafts = useRef(new Map<string, string>())
  const pendingSends = useRef(new Set<string>())
  const onCompose = (trigger: HTMLElement) => { returnFocus.current = trigger; setCompose(true) }
  const startChat = (id: string) => {
    setCompose(false)
    setArchiveContext(false)
    props.navigate({ name: 'messenger_chat', params: { chat_id: id } })
  }
  const openChat = (id: string) => {
    setArchiveContext(archive)
    props.navigate({ name: 'messenger_chat', params: { chat_id: id } })
  }

  const content = view === 'chat'
    ? <ChatPage key={chatId} chatId={chatId} props={props} connection={connection} drafts={drafts.current} pendingSends={pendingSends.current} onBack={() => props.navigate({ name: archive ? 'messenger_archive' : 'messenger_inbox' })} />
    : view === 'group-create' ? <CreateGroupPage props={props} labels={labels} />
    : view === 'group-edit' ? <GroupEditorPage key={chatId} props={props} labels={labels} />
    : view === 'group-show' ? <GroupShowPage key={chatId} props={props} labels={labels} />
    : <InboxPane props={props} archive={archive} onCompose={onCompose} />

  return <div className="messenger-react-app" data-view={view}>
    <HistoryPane key={archive ? 'archive' : 'inbox'} props={props} connection={connection} archive={archive} onCompose={onCompose} onOpenChat={openChat} />
    {content}
    {compose && <RecipientDialog props={props} onClose={() => setCompose(false)} onStarted={startChat} returnFocus={returnFocus.current} />}
  </div>
}

export default function MessengerPage(props: MessengerProps) {
  if (props.isGuest || !props.user?.id) {
    return <div className="messenger-react-app messenger-guest"><main className="messenger-blank-pane"><EmptyState title={props.labels.messages} /><GlassButton size="lg" material="tinted" onClick={() => props.requestGate?.('/messenger/inbox')}>{t('buttons.login', 'Sign in')}</GlassButton></main></div>
  }
  return <AuthenticatedMessenger props={props} />
}
