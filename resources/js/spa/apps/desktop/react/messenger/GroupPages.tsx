import { useCallback, useEffect, useId, useLayoutEffect, useMemo, useRef, useState, type FormEvent, type ReactNode, type RefObject } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassDialog, GlassDialogClose, GlassDialogContent, GlassDialogDescription, GlassDialogTitle, GlassDialogTrigger } from '@glass/glass-dialog'
import { Switch } from '@/kernel/services/liquid-glass/controls'
import { colibriEventBus } from '@/kernel/events/bus/index.js'
import { mdInlineRenderer } from '@/kernel/helpers/md/index.js'
import { confirmAction } from '../confirmation/confirm-action'
import { apiErrorMessage, chatPath, decodeChatText, messengerApi, t } from './api'
import { Avatar, EmptyState, ErrorState, Icon, LoadingRows, SearchField, SectionHeader, Verified, emitReport, safeNotifyError, safeNotifySuccess } from './components'
import type { EditGroupData, GroupData, MessengerLabels, MessengerProps, MessengerUser, Participant } from './types'
import './group-pages.css'

type PageProps = { props: MessengerProps; labels: MessengerLabels }
type ShowPageProps = PageProps & { embedded?: boolean; onClose?: () => void; onUpdated?: () => void }
type TranslateValues = Record<string, string | number>
type State<T> = { status: 'loading' } | { status: 'ready'; value: T } | { status: 'error'; message: string }
type Invitee = { id: number | string; meta: { can_invite: boolean }; relations: { user: MessengerUser } }
type PendingInvitation = { id: number | string; meta?: { time_ago?: string }; relations: { user: MessengerUser } }
type RowUser = Participant['relations']['user']

function text(props: MessengerProps, key: string, fallback: string, values?: TranslateValues) {
  const translated = props.translate?.(key, values) || t(key, fallback, values)
  const template = translated && translated !== key ? translated : fallback
  return Object.entries(values ?? {}).reduce((result, [name, value]) => result.replaceAll(`{${name}}`, String(value)), template)
}

function groupIdOf(props: MessengerProps) {
  return String(props.routeParams?.chat_id || '')
}

function groupScope(props: MessengerProps) {
  return `${props.user?.id ?? ''}:${groupIdOf(props)}`
}

function groupPath(chatId: string, suffix: string) {
  return `groups/${encodeURIComponent(chatId)}/${suffix}`
}

function groupMemberCount(group: GroupData) {
  return group.participants_count?.formatted ?? group.participants_count?.raw ?? 0
}

function refreshInbox() {
  colibriEventBus.emit('messenger:refresh-inbox')
}

// Every query belongs to a view and version, not the mutable group store.
// Even A → B → A search transitions cannot publish a previous response.
function useGroupQuery<T>(key: string, request: () => Promise<T>, fallback: string, delay = 0) {
  const [attempt, setAttempt] = useState(0)
  const version = useMemo(() => ({ key, attempt, delay }), [key, attempt, delay])
  const [result, setResult] = useState<{ version: typeof version; state: State<T> }>({ version, state: { status: 'loading' } })
  const requestRef = useRef(request)
  const fallbackRef = useRef(fallback)
  useLayoutEffect(() => {
    requestRef.current = request
    fallbackRef.current = fallback
  })
  useEffect(() => {
    let active = true
    const load = requestRef.current
    const run = async () => {
      try {
        const value = await load()
        if (active) setResult({ version, state: { status: 'ready', value } })
      } catch (failure) {
        if (active) setResult({ version, state: { status: 'error', message: apiErrorMessage(failure, fallbackRef.current) } })
      }
    }
    const timer = version.delay ? window.setTimeout(() => void run(), version.delay) : null
    if (timer === null) void run()
    return () => {
      active = false
      if (timer !== null) window.clearTimeout(timer)
    }
  }, [version])
  const state: State<T> = result.version === version ? result.state : { status: 'loading' }
  const retry = useCallback(() => setAttempt(value => value + 1), [])
  const update = (transform: (value: T) => T) => setResult(current => {
    if (current.version !== version || current.state.status !== 'ready') return current
    return { ...current, state: { status: 'ready', value: transform(current.state.value) } }
  })
  return { state, retry, update }
}

// The synchronous ref guards repeated clicks before React renders a disabled
// button. Feedback and navigation belong only to the still-mounted view.
function useGroupAction(labels: MessengerLabels, sharedLock?: { current: boolean }) {
  const active = useRef(false)
  const ownLock = useRef(false)
  const locked = sharedLock || ownLock
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  useLayoutEffect(() => {
    active.current = true
    return () => { active.current = false }
  }, [])
  const run = async (action: () => Promise<void>) => {
    if (!active.current || locked.current) return
    locked.current = true
    setBusy(true)
    setError('')
    try {
      await action()
    } catch (failure) {
      if (active.current) setError(safeNotifyError(failure, labels.error))
    } finally {
      locked.current = false
      if (active.current) setBusy(false)
    }
  }
  return { active, busy, error, run }
}

function GroupPane({ children, embedded = false, editor = false }: { children: ReactNode; embedded?: boolean; editor?: boolean }) {
  const Tag = embedded ? 'aside' : 'main'
  return <Tag className={`${embedded ? 'messenger-detail-pane is-embedded' : 'messenger-content-pane'} messenger-group-page${editor ? ' is-editor' : ''}`}>{children}</Tag>
}

function GroupError({ message }: { message: string }) {
  return message ? <p className="messenger-group-error" role="alert"><Icon name="info" size="small" />{message}</p> : null
}

function QueryBody<T>({ state, retry, labels, count = 4, children }: { state: State<T>; retry: () => void; labels: MessengerLabels; count?: number; children: (value: T) => ReactNode }) {
  if (state.status === 'loading') return <LoadingRows count={count} />
  if (state.status === 'error') return <ErrorState message={state.message} labels={labels} onRetry={retry} />
  return <>{children(state.value)}</>
}

function PrimaryButton({ children, icon, onClick, disabled, type = 'button', danger = false }: { children: ReactNode; icon?: string; onClick?: () => void; disabled?: boolean; type?: 'button' | 'submit'; danger?: boolean }) {
  return <GlassButton type={type} size="md" material="tinted" icon={icon ? <Icon name={icon} /> : undefined} iconPosition="start" className={`messenger-group-primary${danger ? ' is-danger' : ''}`} aria-label={typeof children === 'string' ? children : undefined} onClick={onClick} disabled={disabled}>{children}</GlassButton>
}

function backToInbox(props: MessengerProps) {
  return props.navigate({ name: 'messenger_inbox' })
}

function GuestPanel({ props, title, embedded, onClose }: { props: MessengerProps; title: string; embedded?: boolean; onClose?: () => void }) {
  return <GroupPane embedded={embedded}><SectionHeader title={title} onBack={onClose || (() => backToInbox(props))} /><div className="messenger-group-empty"><PrimaryButton onClick={() => props.requestGate?.()}>{text(props, 'buttons.login', '登录')}</PrimaryButton></div></GroupPane>
}

export function CreateGroupPage({ props, labels }: PageProps) {
  if (props.isGuest) return <GuestPanel props={props} title={labels.createGroup} />
  return <CreateGroupView key={groupScope(props)} props={props} labels={labels} />
}

function CreateGroupView({ props, labels }: PageProps) {
  const request = useGroupQuery('groups/create', async () => {
    const response = await messengerApi().getFrom('groups/create')
    const id = response.data.data?.relations?.chat?.chat_id
    if (typeof id !== 'string' || !id) throw new Error(labels.error)
    return id
  }, labels.error)
  const id = request.state.status === 'ready' ? request.state.value : null
  const navigate = useRef(props.navigate)
  useLayoutEffect(() => { navigate.current = props.navigate }, [props.navigate])
  useEffect(() => {
    if (id) navigate.current({ name: 'messenger_group_edit', params: { chat_id: id }, replace: true })
  }, [id])
  return <GroupPane editor>
    <SectionHeader title={labels.createGroup} onBack={() => backToInbox(props)} />
    {request.state.status === 'error' ? <ErrorState message={request.state.message} labels={labels} onRetry={request.retry} /> : <div className="messenger-creating messenger-group-empty" role="status"><span className="messenger-typing-dots" aria-hidden="true"><i /><i /><i /></span><p>{text(props, 'chat.creating_group', labels.loading)}</p></div>}
  </GroupPane>
}

export function GroupEditorPage({ props, labels }: PageProps) {
  if (props.isGuest) return <GuestPanel props={props} title={labels.editGroup} />
  return <GroupEditorView key={groupScope(props)} props={props} labels={labels} />
}

function GroupEditorView({ props, labels }: PageProps) {
  const chatId = groupIdOf(props)
  const request = useGroupQuery(groupPath(chatId, 'edit'), async () => {
    const response = await messengerApi().getFrom(groupPath(chatId, 'edit'))
    const data = response.data.data as EditGroupData | null
    if (!data || data.relations?.chat?.chat_id !== chatId) throw new Error(labels.error)
    return data
  }, labels.error)
  if (request.state.status !== 'ready') return <GroupPane editor>
    <SectionHeader title={labels.editGroup} onBack={() => backToInbox(props)} />
    <QueryBody state={request.state} retry={request.retry} labels={labels}>{() => null}</QueryBody>
  </GroupPane>
  return <GroupEditorForm props={props} labels={labels} initial={request.state.value} chatId={chatId} />
}

function GroupEditorForm({ props, labels, initial, chatId }: PageProps & { initial: EditGroupData; chatId: string }) {
  const [form, setForm] = useState({ name: decodeChatText(initial.name), description: initial.description || '', visibility: initial.visibility === 'public' })
  const [avatar, setAvatar] = useState(initial.avatar_url)
  const [progress, setProgress] = useState<number | null>(null)
  const avatarInput = useRef<HTMLInputElement>(null)
  const action = useGroupAction(labels)
  const fieldId = useId()
  const title = initial.is_draft ? labels.createGroup : labels.editGroup
  const avatarLabel = text(props, 'labels.upload_avatar', '上传头像')
  const back = () => initial.is_draft ? backToInbox(props) : props.navigate({ name: 'messenger_group_show', params: { chat_id: chatId } })

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const name = form.name.trim()
    if (!name) return
    void action.run(async () => {
      await messengerApi().with({ chat_id: chatId, name, description: form.description.trim(), visibility: form.visibility }).sendTo('groups/update')
      refreshInbox()
      if (!action.active.current) return
      safeNotifySuccess(text(props, 'toast.forms.changes_saved', labels.save))
      await props.navigate({ name: 'messenger_group_show', params: { chat_id: chatId } })
    })
  }

  const upload = (file: File) => void action.run(async () => {
    if (file.type && !['image/jpeg', 'image/png', 'image/webp', 'image/gif'].includes(file.type)) throw new Error(labels.invalidImage)
    setProgress(0)
    const body = new FormData()
    body.append('avatar_file', file)
    body.append('chat_id', chatId)
    try {
      const response = await messengerApi().with(body).withHeaders({ 'Content-Type': 'multipart/form-data' }).uploadProgress((event: { loaded: number; total?: number }) => {
        if (action.active.current && event.total) setProgress(Math.min(100, Math.round((event.loaded / event.total) * 100)))
      }).sendTo('groups/avatar/update')
      const avatarUrl = response.data.data?.avatar_url
      if (typeof avatarUrl !== 'string' || !avatarUrl) throw new Error(labels.error)
      refreshInbox()
      if (action.active.current) {
        setAvatar(avatarUrl)
        safeNotifySuccess(text(props, 'toast.forms.changes_saved', labels.save))
      }
    } finally {
      if (action.active.current) setProgress(null)
    }
  })

  return <GroupPane editor>
    <SectionHeader title={title} onBack={back} />
    <div className="messenger-editor-scroll" aria-busy={action.busy}>
      <form className="messenger-group-editor" onSubmit={submit}>
        <header className="messenger-group-editor__intro">
          <div className="messenger-avatar-editor">
            <Avatar user={{ avatar_url: avatar, name: form.name }} size="large" />
            <button type="button" className="messenger-icon-button" disabled={action.busy} onClick={() => avatarInput.current?.click()} aria-label={avatarLabel} title={avatarLabel}><Icon name="edit" size="small" /></button>
            <input ref={avatarInput} type="file" accept="image/jpeg,image/png,image/webp,image/gif" hidden onChange={event => {
              const file = event.currentTarget.files?.[0]
              event.currentTarget.value = ''
              if (file) upload(file)
            }} disabled={action.busy} />
          </div>
          <div className="messenger-group-intro-copy">
            <span className="messenger-group-kicker">{labels.groups}</span>
            <h2>{text(props, initial.is_draft ? 'chat.group_creator.title' : 'chat.group_editor.title', title)}</h2>
            <p>{text(props, initial.is_draft ? 'chat.group_creator.description' : 'chat.group_editor.description', labels.groupVisibilityDescription)}</p>
          </div>
        </header>
        {progress !== null && <div className="messenger-group-upload"><progress value={progress} max={100} aria-label={avatarLabel} /><span>{progress}%</span></div>}
        <GroupError message={action.error} />
        <div className="messenger-group-editor__fields">
          <div className="messenger-form-field">
            <label htmlFor={`${fieldId}-name`} className="messenger-group-field-title">{labels.groupName}<small aria-hidden="true">{form.name.length}/100</small></label>
            <input id={`${fieldId}-name`} name="name" autoComplete="off" value={form.name} maxLength={100} onChange={event => setForm(current => ({ ...current, name: event.target.value }))} required disabled={action.busy} aria-describedby={`${fieldId}-name-help`} />
            <span id={`${fieldId}-name-help`} className="messenger-group-field-help">{text(props, 'chat.forms.group_editor.name_helper', labels.groupName)}</span>
          </div>
          <div className="messenger-form-field">
            <label htmlFor={`${fieldId}-description`} className="messenger-group-field-title">{labels.groupDescription}<small aria-hidden="true">{form.description.length}/240</small></label>
            <textarea id={`${fieldId}-description`} name="description" value={form.description} maxLength={240} rows={4} onChange={event => setForm(current => ({ ...current, description: event.target.value }))} disabled={action.busy} aria-describedby={`${fieldId}-description-help`} />
            <span id={`${fieldId}-description-help`} className="messenger-group-field-help">{text(props, 'chat.forms.group_editor.description_helper', labels.groupDescription)}</span>
          </div>
          <div className="messenger-form-switch">
            <Switch label={labels.groupVisibility} description={labels.groupVisibilityDescription} labelSide="left" checked={form.visibility} onChange={visibility => setForm(current => ({ ...current, visibility }))} disabled={action.busy} />
          </div>
        </div>
        <div className="messenger-form-actions">
          <button type="button" className="messenger-text-button" onClick={back} disabled={action.busy}>{labels.cancel}</button>
          <PrimaryButton type="submit" disabled={action.busy || !form.name.trim()}>{action.busy ? labels.loading : initial.is_draft ? labels.continue : labels.save}</PrimaryButton>
        </div>
      </form>
    </div>
  </GroupPane>
}

function ProfileButton({ user, props, children, className }: { user: MessengerUser; props: MessengerProps; children: ReactNode; className?: string }) {
  const username = user.username
  return username ? <button type="button" className={className} onClick={() => props.navigate({ name: 'profile_index', params: { id: username } })}>{children}</button> : <div className={className}>{children}</div>
}

function PeoplePreview({ people, props }: { people: { id: number | string; user: MessengerUser; subtitle?: string }[]; props: MessengerProps }) {
  return <div className="messenger-recent-joins__grid">{people.map(({ id, user, subtitle }) => <ProfileButton key={id} user={user} props={props} className="messenger-group-person-preview"><Avatar user={user} size="normal" /><strong title={user.name}>{user.name || user.username}</strong>{subtitle && <small>{subtitle}</small>}</ProfileButton>)}</div>
}

function RecentJoins({ group, props, labels }: PageProps & { group: GroupData }) {
  const request = useGroupQuery(groupPath(group.chat_id, 'recent-joins'), async () => {
    const response = await messengerApi().getFrom(groupPath(group.chat_id, 'recent-joins'))
    if (!Array.isArray(response.data.data)) throw new Error(labels.error)
    return response.data.data as Participant[]
  }, labels.error)
  return <section className="messenger-recent-joins messenger-group-block">
    <h3>{labels.recentJoins}</h3>
    <QueryBody state={request.state} retry={request.retry} labels={labels} count={2}>{joins => joins.length ? <PeoplePreview props={props} people={joins.map(item => ({ id: item.participant_id, user: item.relations.user }))} /> : <p className="messenger-group-muted">{labels.noRecentJoins}</p>}</QueryBody>
  </section>
}

function personCaption(user: RowUser, labels: MessengerLabels, admin?: boolean) {
  if (admin) return `${labels.groupAdmin}${user.is_auth_user ? ` · ${labels.you}` : ''}`
  if (user.is_auth_user) return labels.you
  if (user.last_active?.time_ago) return labels.onlineAt.replace('{time}', user.last_active.time_ago)
  return user.username ? `@${user.username}` : ''
}

function GroupPersonRow({ user, props, caption, checked, onCheck, disabled, attention = false }: { user: MessengerUser; props: MessengerProps; caption?: string; checked?: boolean; onCheck?: (value: boolean) => void; disabled?: boolean; attention?: boolean }) {
  const checkboxId = useId()
  return <div className={`messenger-participant messenger-group-person-row${checked ? ' is-selected' : ''}`}>
    <ProfileButton user={user} props={props} className="messenger-participant__link"><Avatar user={user} size="normal" /><span><strong>{user.name || user.username}<Verified verified={user.verified} /></strong>{caption && <small id={checkboxId} className={attention ? 'needs-attention' : ''}>{caption}</small>}</span></ProfileButton>
    {onCheck && <input type="checkbox" checked={Boolean(checked)} onChange={event => onCheck(event.target.checked)} disabled={disabled} aria-label={user.name || user.username || String(user.id)} aria-describedby={caption ? checkboxId : undefined} />}
  </div>
}

function GroupParticipantsPanel({ group, props, labels, onBack, onUpdated }: PageProps & { group: GroupData; onBack: () => void; onUpdated: () => void }) {
  const [query, setQuery] = useState('')
  const [selectMode, setSelectMode] = useState(false)
  const [selected, setSelected] = useState<(number | string)[]>([])
  const action = useGroupAction(labels)
  const request = useGroupQuery(groupPath(group.chat_id, 'participants'), async () => {
    const response = await messengerApi().getFrom(groupPath(group.chat_id, 'participants'))
    if (!Array.isArray(response.data.data)) throw new Error(labels.error)
    return response.data.data as Participant[]
  }, labels.error)
  const canRemove = group.meta?.permissions?.can_delete_participant === true
  const isProtected = (participant: Participant) => participant.meta?.is_admin || participant.relations.user.is_auth_user || String(participant.relations.user.id) === String(props.user?.id)
  const removeLabel = text(props, 'dd.chat_participant.delete_participants', '移除成员')
  const participants = request.state.status === 'ready' ? request.state.value : []
  const ids = participants.filter(item => !isProtected(item) && selected.includes(item.participant_id)).map(item => item.participant_id)
  const needle = query.trim().toLowerCase()
  const matches = participants.filter(({ relations: { user } }) => !needle || `${user.name || ''} ${user.username || ''}`.toLowerCase().includes(needle))
  const remove = () => void action.run(async () => {
    if (!canRemove || !ids.length) return
    const answer = await confirmAction({
      title: text(props, 'prompt.remove_group_participants.title', '移除成员？'),
      description: text(props, 'prompt.remove_group_participants.description', '确定从群组中移除这 {count} 位成员？', { count: ids.length }),
      confirmLabel: removeLabel,
      cancelLabel: labels.cancel,
    })
    if (answer !== 'confirm' || !action.active.current) return
    await messengerApi().with({ chat_id: group.chat_id, ids }).delete('groups/participant/delete')
    refreshInbox()
    if (action.active.current) {
      setSelected([])
      setSelectMode(false)
      safeNotifySuccess(text(props, 'toast.chat.participants_removed', '已移除所选成员。'))
    }
    // The member panel may have been closed, but its parent group info can
    // still be mounted and must refresh the count/preview after this write.
    onUpdated()
  })
  return <>
    <SectionHeader title={labels.participants} description={labels.participantsCount.replace('{count}', String(groupMemberCount(group)))} onBack={onBack} action={canRemove ? <button type="button" className="messenger-text-button" disabled={action.busy || request.state.status !== 'ready'} onClick={() => { setSelectMode(current => !current); setSelected([]) }}>{selectMode ? labels.done : labels.edit}</button> : undefined} />
    <div className="messenger-group-search"><SearchField value={query} onChange={setQuery} onClear={() => setQuery('')} placeholder={text(props, 'chat.search_participants', labels.search)} /></div>
    {selectMode && <p className="messenger-group-list-hint">{text(props, 'chat.participant_remove_rights', labels.participants)}</p>}
    <GroupError message={action.error} />
    <div className="messenger-detail-scroll messenger-group-members" aria-busy={action.busy}>
      <QueryBody state={request.state} retry={request.retry} labels={labels}>{() => matches.length ? matches.map(participant => <GroupPersonRow key={participant.participant_id} user={participant.relations.user} props={props} caption={personCaption(participant.relations.user, labels, participant.meta?.is_admin)} checked={selected.includes(participant.participant_id)} disabled={action.busy} onCheck={selectMode && canRemove && !isProtected(participant) ? checked => setSelected(current => checked ? [...current, participant.participant_id] : current.filter(id => id !== participant.participant_id)) : undefined} />) : <EmptyState title={needle ? labels.noResults : labels.noParticipants} />}</QueryBody>
    </div>
    {canRemove && selectMode && <div className="messenger-panel-footer messenger-group-panel-footer"><PrimaryButton danger disabled={!ids.length || action.busy || request.state.status !== 'ready'} onClick={remove}>{action.busy ? labels.loading : `${removeLabel} (${ids.length})`}</PrimaryButton></div>}
  </>
}

function InviteParticipants({ group, props, labels, disabled }: PageProps & { group: GroupData; disabled?: boolean }) {
  const [open, setOpen] = useState(false)
  const lock = useRef(false)
  const searchInput = useRef<HTMLInputElement>(null)
  return <GlassDialog open={open} onOpenChange={(next, details) => {
    if (!next && lock.current) details.cancel()
    else setOpen(next)
  }}>
    <GlassDialogTrigger asChild disabled={disabled}>
      <button type="button" className="messenger-group-action-row"><GroupActionContents icon="userPlus" label={labels.inviteParticipants} /></button>
    </GlassDialogTrigger>
    <GlassDialogContent className="messenger-group-invite-dialog" tint={0.94} dim={0.38} initialFocus={() => searchInput.current}>
      <InviteParticipantsContent group={group} props={props} labels={labels} lock={lock} searchInput={searchInput} />
    </GlassDialogContent>
  </GlassDialog>
}

function InviteParticipantsContent({ group, props, labels, lock, searchInput }: PageProps & { group: GroupData; lock: { current: boolean }; searchInput: RefObject<HTMLInputElement | null> }) {
  const [query, setQuery] = useState('')
  const [selected, setSelected] = useState<Invitee[]>([])
  const action = useGroupAction(labels, lock)
  const normalizedQuery = query.trim()
  const search = useGroupQuery(`${group.chat_id}:invite:${normalizedQuery}`, async () => {
    const response = await messengerApi().with({ chat_id: group.chat_id, query: normalizedQuery || null }).sendTo('groups/invite/search')
    if (!Array.isArray(response.data.data)) throw new Error(labels.error)
    return response.data.data as Invitee[]
  }, labels.error, 180)
  const pending = useGroupQuery(groupPath(group.chat_id, 'invite/pending'), async () => {
    const response = await messengerApi().getFrom(groupPath(group.chat_id, 'invite/pending'))
    if (!Array.isArray(response.data.data)) throw new Error(labels.error)
    return response.data.data as PendingInvitation[]
  }, labels.error)

  // Preserve multi-selection across different search terms. Drop people if
  // a later response shows them as newly forbidden or already invited.
  const currentInvitees = search.state.status === 'ready' ? search.state.value : null
  const pendingInvites = pending.state.status === 'ready' ? pending.state.value : null
  const blocked = useMemo(() => new Set([
    ...(currentInvitees || []).filter(item => !item.meta?.can_invite).map(item => String(item.id)),
    ...(pendingInvites || []).map(item => String(item.relations.user.id)),
  ]), [currentInvitees, pendingInvites])
  const sendable = selected.filter(item => !blocked.has(String(item.id)))
  useEffect(() => {
    if (blocked.size) setSelected(current => current.some(item => blocked.has(String(item.id))) ? current.filter(item => !blocked.has(String(item.id))) : current)
  }, [blocked])

  const toggle = (item: Invitee, checked: boolean) => setSelected(current => checked ? (current.some(value => value.id === item.id) ? current : [...current, item]) : current.filter(value => value.id !== item.id))
  const send = () => void action.run(async () => {
    if (!sendable.length || !group.meta?.permissions?.can_add_participant) return
    try {
      await messengerApi().with({ chat_id: group.chat_id, ids: sendable.map(item => item.id) }).sendTo('groups/invite/send')
    } catch (failure) {
      // Invitations/permissions may have changed since the selection was made,
      // or the response may have failed after a subset was sent. Refresh both.
      if (action.active.current) {
        search.retry()
        pending.retry()
      }
      throw failure
    }
    refreshInbox()
    if (!action.active.current) return
    setSelected([])
    search.retry()
    pending.retry()
    safeNotifySuccess(text(props, 'toast.chat.invite_participants_sent', labels.sendInvitations))
  })

  return <>
      <div className="messenger-group-dialog-heading"><div><GlassDialogTitle>{labels.inviteParticipants}</GlassDialogTitle><GlassDialogDescription>{labels.addParticipants}</GlassDialogDescription></div><GlassDialogClose className="w-12 !px-0" aria-label={labels.close || labels.cancel} disabled={action.busy}><Icon name="close" /></GlassDialogClose></div>
      <div className="messenger-group-search"><SearchField inputRef={searchInput} value={query} onChange={setQuery} onClear={() => setQuery('')} maxLength={255} disabled={action.busy} placeholder={text(props, 'chat.search_by_name', labels.search)} /></div>
      {sendable.length > 0 && <div className="messenger-group-selected" aria-label={`${labels.selectAll} (${sendable.length})`}>{sendable.map(item => <button type="button" key={item.id} disabled={action.busy} onClick={() => toggle(item, false)} title={`${labels.cancel}: ${item.relations.user.name || item.relations.user.username || item.id}`}><Avatar user={item.relations.user} size="small" /><span>{item.relations.user.name || item.relations.user.username}</span><Icon name="close" size="small" /></button>)}</div>}
      <GroupError message={action.error} />
      <div className="messenger-modal-scroll messenger-group-invite-scroll" aria-busy={action.busy}>
        <section className="messenger-group-pending"><h3>{labels.pendingInvitations}</h3><QueryBody state={pending.state} retry={pending.retry} labels={labels} count={2}>{items => items.length ? <PeoplePreview props={props} people={items.map(item => ({ id: item.id, user: item.relations.user, subtitle: item.meta?.time_ago }))} /> : <p className="messenger-group-muted">{text(props, 'chat.no_pending_invitations', '暂无待处理的邀请。')}</p>}</QueryBody></section>
        <QueryBody state={search.state} retry={search.retry} labels={labels}>{items => items.length ? items.map(item => <GroupPersonRow key={item.id} user={item.relations.user} props={props} caption={item.meta?.can_invite ? personCaption(item.relations.user, labels) : labels.inviteForbidden} attention={!item.meta?.can_invite} checked={sendable.some(value => value.id === item.id)} disabled={action.busy || blocked.has(String(item.id)) || !item.meta?.can_invite} onCheck={checked => toggle(item, checked)} />) : <EmptyState title={labels.noResults} />}</QueryBody>
      </div>
      <footer className="messenger-modal-footer messenger-group-invite-footer"><p>{labels.invitationDescription}</p><PrimaryButton disabled={!sendable.length || action.busy || search.state.status !== 'ready'} onClick={send}>{action.busy ? labels.loading : `${labels.sendInvitations} (${sendable.length})`}</PrimaryButton></footer>
  </>
}

function GroupActionContents({ label, icon }: { label: string; icon: string }) {
  return <><Icon name={icon} /><span>{label}</span><svg className="messenger-group-chevron" viewBox="0 0 12 12" fill="none" stroke="currentColor" strokeWidth="1.4" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="m4 2 4 4-4 4" /></svg></>
}

function GroupActionRow({ label, icon, onClick, disabled, danger = false }: { label: string; icon: string; onClick: () => void; disabled?: boolean; danger?: boolean }) {
  return <button type="button" className={`messenger-group-action-row${danger ? ' is-danger' : ''}`} disabled={disabled} onClick={onClick}><GroupActionContents icon={icon} label={label} /></button>
}

export function GroupShowPage({ props, labels, embedded, onClose, onUpdated }: ShowPageProps) {
  if (props.isGuest) return <GuestPanel props={props} title={labels.groupInfo} embedded={embedded} onClose={onClose} />
  return <GroupShowView key={groupScope(props)} props={props} labels={labels} embedded={embedded} onClose={onClose} onUpdated={onUpdated} />
}

function GroupShowView({ props, labels, embedded = false, onClose, onUpdated }: ShowPageProps) {
  const chatId = groupIdOf(props)
  const [participantsOpen, setParticipantsOpen] = useState(false)
  const action = useGroupAction(labels)
  const request = useGroupQuery(groupPath(chatId, 'show'), async () => {
    const response = await messengerApi().getFrom(groupPath(chatId, 'show'))
    const group = response.data.data as GroupData | null
    if (!group || group.chat_id !== chatId) throw new Error(labels.error)
    return group
  }, labels.error)
  const back = embedded && onClose ? onClose : () => backToInbox(props)

  if (request.state.status !== 'ready') return <GroupPane embedded={embedded}><SectionHeader title={participantsOpen ? labels.participants : labels.groupInfo} onBack={participantsOpen ? () => setParticipantsOpen(false) : back} />
    <QueryBody state={request.state} retry={request.retry} labels={labels}>{() => null}</QueryBody></GroupPane>

  const group = request.state.value
  const name = decodeChatText(group.name)
  const count = groupMemberCount(group)
  const isMember = group.meta?.is_participant === true
  const isInvited = !isMember && group.meta?.is_invited === true
  const permissions = group.meta?.permissions
  const canInvite = permissions?.can_add_participant === true
  const archived = group.meta?.is_archived === true
  const visibility = group.visibility === 'public' ? labels.groupVisibility : group.visibility === 'hidden' ? text(props, 'chat.group_visibility_hidden', '隐藏群组') : ''
  const finish = (message: string) => {
    refreshInbox()
    if (!action.active.current) return false
    safeNotifySuccess(message)
    return true
  }
  const archive = () => void action.run(async () => {
    if (!isMember) return
    await messengerApi().delete(chatPath(chatId, archived ? 'unarchive' : 'archive'))
    if (!finish(text(props, archived ? 'toast.chat.chat_unarchived' : 'toast.chat.chat_archived', archived ? labels.unarchiveChat : labels.archiveChat))) return
    request.update(current => ({ ...current, meta: { ...current.meta, is_archived: !archived } }))
    onUpdated?.()
  })
  const accept = () => void action.run(async () => {
    if (!isInvited) return
    await messengerApi().with({ chat_id: chatId }).sendTo('groups/invite/accept')
    if (!finish(text(props, 'toast.chat.joined_group', labels.accept, { name }))) return
    request.retry()
    await props.navigate({ name: 'messenger_chat', params: { chat_id: chatId } })
  })
  const destructive = (kind: 'leave_group' | 'delete_group' | 'decline_invitation') => void action.run(async () => {
    if (kind === 'leave_group' && (!isMember || !permissions?.can_leave)) return
    if (kind === 'delete_group' && !permissions?.can_delete) return
    if (kind === 'decline_invitation' && !isInvited) return
    const label = kind === 'leave_group' ? labels.leaveGroup : kind === 'delete_group' ? labels.deleteGroup : labels.decline
    const explanation = kind === 'leave_group' ? '退出后，你和你的消息将从群组中移除。' : kind === 'delete_group' ? '所有成员都将失去该群组和聊天记录。' : '拒绝后，这条邀请将从请求中移除。'
    const answer = await confirmAction({ title: text(props, `prompt.${kind}.title`, label), description: text(props, `prompt.${kind}.description`, explanation), confirmLabel: text(props, `prompt.${kind}.confirm`, label), cancelLabel: labels.cancel })
    if (answer !== 'confirm' || !action.active.current) return
    const body = messengerApi().with({ chat_id: chatId })
    if (kind === 'delete_group') await body.delete('groups/delete')
    else await body.sendTo(kind === 'leave_group' ? 'groups/leave' : 'groups/invite/decline')
    const success = kind === 'leave_group' ? 'left_group' : kind === 'delete_group' ? 'delete_group' : 'declined_invitation'
    if (!finish(text(props, `toast.chat.${success}`, label, { name }))) return
    request.retry()
    await backToInbox(props)
  })

  if (participantsOpen) return <GroupPane embedded={embedded}><GroupParticipantsPanel group={group} props={props} labels={labels} onBack={() => setParticipantsOpen(false)} onUpdated={() => { if (action.active.current) { request.retry(); onUpdated?.() } }} /></GroupPane>

  return <GroupPane embedded={embedded}>
    <SectionHeader title={labels.groupInfo} onBack={back} />
    <div className="messenger-editor-scroll" aria-busy={action.busy}>
      <div className="messenger-group-show">
        <header className="messenger-group-identity">
          <Avatar user={{ avatar_url: group.avatar_url, name }} size="large" />
          <div className="messenger-group-intro-copy">
            <span className="messenger-group-kicker">{visibility || labels.group}</span>
            <h2>{name}<Verified verified={group.verified} /></h2>
            <button type="button" className="messenger-group-member-count" onClick={() => setParticipantsOpen(true)} disabled={action.busy}><Icon name="users" size="small" />{labels.participantsCount.replace('{count}', String(count))}</button>
          </div>
        </header>
        <GroupError message={action.error} />
        {isInvited ? <section className="messenger-group-invitation">
          <h3>{text(props, 'chat.group_invitation_title', '群组邀请')}</h3>
          <p>{text(props, 'chat.group_invitation_description', '接受邀请，即可加入该群组并参与聊天。')}</p>
          <div className="messenger-invitation-actions"><button type="button" className="messenger-text-button" disabled={action.busy} onClick={() => destructive('decline_invitation')}>{labels.decline}</button><PrimaryButton disabled={action.busy} onClick={accept}>{action.busy ? labels.loading : labels.accept}</PrimaryButton></div>
        </section> : isMember ? !embedded && <div className="messenger-group-conversation-link"><PrimaryButton icon="chat" onClick={() => props.navigate({ name: 'messenger_chat', params: { chat_id: chatId } })} disabled={action.busy}>{labels.chats}</PrimaryButton></div> : <p className="messenger-group-visitor"><Icon name="info" />{text(props, 'chat.group_visitor_description', '你尚未加入该群组，收到邀请后方可参与聊天。')}</p>}
        {group.description && <section className="messenger-group-block"><h3>{text(props, 'chat.about_group', labels.groupDescription)}</h3><div className="messenger-markdown" dangerouslySetInnerHTML={{ __html: mdInlineRenderer(decodeChatText(group.description), { allowImages: false }) }} /></section>}
        <RecentJoins group={group} props={props} labels={labels} />
        <div className="messenger-group-actions">
          <GroupActionRow icon="users" label={text(props, 'chat.show_all_participants', labels.participants)} onClick={() => setParticipantsOpen(true)} disabled={action.busy} />
          {canInvite && <InviteParticipants group={group} props={props} labels={labels} disabled={action.busy} />}
          {isMember && <GroupActionRow icon={archived ? 'inbox' : 'archive'} label={archived ? labels.unarchiveChat : labels.archiveChat} onClick={archive} disabled={action.busy} />}
          {permissions?.can_edit && <GroupActionRow icon="edit" label={labels.editGroup} onClick={() => props.navigate({ name: 'messenger_group_edit', params: { chat_id: chatId } })} disabled={action.busy} />}
        </div>
        {(permissions?.can_delete || (isMember && (permissions?.can_report || permissions?.can_leave))) && <div className="messenger-group-actions messenger-group-actions--danger">
          {isMember && permissions?.can_report && <GroupActionRow icon="info" label={labels.reportGroup} onClick={() => emitReport('group', group.id)} disabled={action.busy} danger />}
          {isMember && permissions?.can_leave && <GroupActionRow icon="userMinus" label={labels.leaveGroup} onClick={() => destructive('leave_group')} disabled={action.busy} danger />}
          {permissions?.can_delete && <GroupActionRow icon="trash" label={labels.deleteGroup} onClick={() => destructive('delete_group')} disabled={action.busy} danger />}
        </div>}
        {group.date?.iso && <p className="messenger-created-at">{labels.createdAt.replace('{date}', group.date.iso)}</p>}
      </div>
    </div>
  </GroupPane>
}
