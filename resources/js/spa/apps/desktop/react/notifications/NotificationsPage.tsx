import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassTabs } from '@glass/glass-tabs'
import { Switch } from '@/kernel/services/liquid-glass/controls'
import {
  GlassDropdownMenu,
  GlassDropdownMenuContent,
  GlassDropdownMenuItem,
  GlassDropdownMenuTrigger,
} from '@glass/glass-dropdown-menu'
import { colibriEventBus } from '@/kernel/events/bus/index.js'
import { colibriFollow } from '@/kernel/services/follows/index.js'

type NotificationItem = {
  id: string
  type: string
  message: string
  is_read: boolean
  actor?: {
    id?: number
    name?: string
    username?: string
    avatar_url?: string
    verified?: boolean
    type?: string
  }
  entity?: Record<string, any>
  metadata?: Record<string, any>
  date?: {
    time_ago?: string
    timestamp?: number
    is_today?: boolean
    is_yesterday?: boolean
    is_this_week?: boolean
    is_this_month?: boolean
  }
}

type NotificationGroup = NotificationItem & {
  count: number
  actor_count: number
  unread_count: number
  items: NotificationItem[]
}

type Source = 'all' | 'mentions'

type Props = {
  notifications: Record<Source, NotificationGroup[]>
  unreadCount: { formatted: string | number; raw: number }
  locale: string
  fetchNotifications: (type: Source) => Promise<boolean>
  fetchUnreadCount: () => Promise<void>
  markRead: (ids: string[]) => Promise<boolean>
  markAllRead: () => Promise<boolean>
  markingAllRead: boolean
  deleteNotification: (id: string) => Promise<boolean>
  navigate: (destination: { name: string; params?: Record<string, string> } | string) => void
  labels: Record<string, string>
}

type Tab = 'all' | 'mentions' | 'following' | 'system'

const tabs: Tab[] = ['all', 'mentions', 'following', 'system']
const dateKeys = ['today', 'yesterday', 'this_week', 'this_month', 'earlier'] as const
type DateKey = typeof dateKeys[number]

function Icon({ name, className = '' }: { name: 'back' | 'bell' | 'chevron' | 'more' | 'check' | 'volume'; className?: string }) {
  const paths = {
    back: <><path d="m14.5 5-7 7 7 7" /><path d="M8 12h12" /></>,
    bell: <><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" /></>,
    chevron: <path d="m8 10 4 4 4-4" />,
    more: <><circle cx="5" cy="12" r="1" /><circle cx="12" cy="12" r="1" /><circle cx="19" cy="12" r="1" /></>,
    check: <path d="m5 12 4 4L19 6" />,
    volume: <><path d="M11 5 6 9H3v6h3l5 4V5Z" /><path d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13" /></>,
  }
  return (
    <svg className={`react-notification-icon ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      {paths[name]}
    </svg>
  )
}

function routeFor(item: NotificationItem) {
  const entity = item.entity || {}
  if (item.type === 'contest_entry' && entity.slug) {
    return { name: 'contest_show', params: { slug: String(entity.slug) } }
  }
  if (['post.reacted', 'post.commented', 'post.mentioned', 'tag.post-published'].includes(item.type) && entity.hash_id) {
    return { name: 'publication_index', params: { hash_id: String(entity.hash_id) } }
  }
  if (['comment.mentioned', 'comment.reacted'].includes(item.type) && entity.post_hash_id) {
    return { name: 'publication_index', params: { hash_id: String(entity.post_hash_id) } }
  }
  if (item.type === 'story.mentioned' && entity.story_uuid) {
    return { name: 'stories_index', params: { story_uuid: String(entity.story_uuid) } }
  }
  if (['user.followed-requested', 'account-linked', 'important.account-linked', 'user.followed', 'user.follow-accepted'].includes(item.type) && entity.username) {
    return { name: 'profile_index', params: { id: String(entity.username) } }
  }
  if (item.type === 'important.wallet-deposit') return { name: 'wallet_index' }
  return null
}

function dateKey(item: NotificationItem): DateKey {
  return dateKeys.find(key => key !== 'earlier' && item.date?.[`is_${key}` as keyof NonNullable<NotificationItem['date']>]) || 'earlier'
}

function fill(template: string, values: Record<string, string | number>) {
  return Object.entries(values).reduce((text, [key, value]) => text.replaceAll(`{${key}}`, String(value)), template)
}

function NotificationSkeleton() {
  return (
    <div className="react-notification-skeletons" role="status" aria-busy="true">
      {Array.from({ length: 4 }, (_, index) => (
        <div className="react-notification-skeleton" key={index}>
          <span />
          <i />
          <i />
        </div>
      ))}
    </div>
  )
}

function NotificationRow({
  item,
  labels,
  onNavigate,
  onMarkRead,
  onDelete,
  onAccept,
  onDecline,
}: {
  item: NotificationItem
  labels: Record<string, string>
  onNavigate: (item: NotificationItem, destination?: ReturnType<typeof routeFor>) => void
  onMarkRead: (ids: string[]) => void
  onDelete: (id: string) => void
  onAccept: (item: NotificationItem) => void
  onDecline: (item: NotificationItem) => void
}) {
  const metadata = item.metadata || {}
  const entity = item.entity || {}
  const route = routeFor(item)
  const isMarketing = item.type === 'marketing.platform'
  const isFollowRequest = item.type === 'user.followed-requested'
  const marketingPosts = Array.isArray(metadata.posts) ? metadata.posts : []
  const actorName = item.actor?.name || item.actor?.username || ''

  return (
    <article className={`react-notification-row${item.is_read ? '' : ' is-unread'}`}>
      <div className="react-notification-avatar-wrap">
        {!item.is_read && <span className="react-notification-unread-dot" role="img" aria-label={labels.unread} />}
        {isMarketing && item.actor?.avatar_url ? (
          <img className="react-notification-avatar" src={item.actor.avatar_url} alt="" />
        ) : item.actor?.avatar_url ? (
          <img className="react-notification-avatar" src={item.actor.avatar_url} alt="" />
        ) : (
          <span className="react-notification-avatar react-notification-avatar--empty" aria-hidden="true" />
        )}
      </div>

      <div className="react-notification-copy">
        {isMarketing ? (
          <>
            {metadata.image_url && <img className="react-notification-banner" src={metadata.image_url} alt="" />}
            <h3 className="react-notification-marketing-title">{entity.title}</h3>
            <p>{item.message}</p>
            {entity.content && <p className="react-notification-secondary">{entity.content}</p>}
            {marketingPosts.length > 0 && (
              <div className="react-notification-marketing-posts">
                {marketingPosts.map((post: any) => (
                  <button
                    key={post.hash_id}
                    type="button"
                    className="react-notification-marketing-post"
                    onClick={() => onNavigate(item, post.hash_id ? { name: 'publication_index', params: { hash_id: String(post.hash_id) } } : undefined)}
                  >
                    {post.cover_url && <img src={post.cover_url} alt="" />}
                    <span>
                      <strong>{post.excerpt}</strong>
                      <small>{post.author_name} · {post.reactions_count} {labels.reactions} · {post.comments_count} {labels.comments}</small>
                    </span>
                  </button>
                ))}
              </div>
            )}
            {metadata.destination_url && (
              <a className="react-notification-view-details" href={metadata.destination_url} target="_blank" rel="noopener noreferrer">
                {labels.viewDetails}
              </a>
            )}
          </>
        ) : (
          <p className="react-notification-message">
            {actorName && <strong>{actorName}{item.actor?.verified ? <span className="react-notification-verified" aria-label={labels.verified}> ✓</span> : null}</strong>}
            {' '}
            {route ? (
              <button type="button" onClick={() => onNavigate(item, route)}>
                {item.message}{entity.content ? <>: “{entity.content}”</> : null}
              </button>
            ) : (
              <span>{item.message}{entity.content ? <>: “{entity.content}”</> : null}</span>
            )}
          </p>
        )}

        {entity.preview_lqip_base64 && route && (
          <button type="button" className="react-notification-preview" aria-label={labels.view} onClick={() => onNavigate(item, route)}>
            <img src={entity.preview_lqip_base64} alt="" />
          </button>
        )}
        {item.date?.time_ago && <time className="react-notification-time">{item.date.time_ago}</time>}
      </div>

      {metadata.reaction_image_url && ['post.reacted', 'comment.reacted'].includes(item.type) && (
        <img className="react-notification-reaction" src={metadata.reaction_image_url} alt="" />
      )}
      {metadata.is_viewable && route && (
        <GlassButton material="tinted" size="md" className="react-notification-view" onClick={() => onNavigate(item, route)}>
          {labels.view}
        </GlassButton>
      )}
      {isFollowRequest && (
        <div className="react-notification-follow-actions">
          {!metadata.is_approved && (
            <GlassButton material="tinted" size="sm" className="react-notification-follow-secondary" onClick={() => onDecline(item)}>
              {labels.followDecline}
            </GlassButton>
          )}
          <GlassButton material="tinted" size="sm" className="react-notification-follow-primary" onClick={() => onAccept(item)}>
            {metadata.is_approved ? labels.followAccepted : labels.followAccept}
          </GlassButton>
        </div>
      )}

      <GlassDropdownMenu>
        <GlassDropdownMenuTrigger asChild>
          <GlassButton material="tinted" size="md" className="react-notification-more" aria-label={labels.showActions}>
            <Icon name="more" />
          </GlassButton>
        </GlassDropdownMenuTrigger>
        <GlassDropdownMenuContent className="react-notification-menu">
          {!item.is_read && (
            <GlassDropdownMenuItem onSelect={() => onMarkRead([item.id])}>
              <Icon name="check" />
              {labels.markRead}
            </GlassDropdownMenuItem>
          )}
          <GlassDropdownMenuItem destructive onSelect={() => onDelete(item.id)}>
            {labels.delete}
          </GlassDropdownMenuItem>
        </GlassDropdownMenuContent>
      </GlassDropdownMenu>
    </article>
  )
}

export default function NotificationsPage(props: Props) {
  const [tab, setTab] = useState<Tab>('all')
  const source = tab === 'mentions' ? 'mentions' : 'all'
  const sourceRef = useRef<Source>(source)
  const listRequest = useRef(0)
  const [loading, setLoading] = useState(true)
  const [failed, setFailed] = useState(false)
  const [actionFailed, setActionFailed] = useState(false)
  const [working, setWorking] = useState(false)
  const actionInFlight = useRef(false)
  const [markAllResult, setMarkAllResult] = useState<'success' | 'error' | null>(null)
  const [soundEnabled, setSoundEnabled] = useState(false)

  const load = useCallback(async (source: Source) => {
    const request = ++listRequest.current
    setLoading(true)
    setFailed(false)
    const ok = await props.fetchNotifications(source)
    if (request !== listRequest.current) return
    setFailed(!ok)
    setLoading(false)
  }, [props.fetchNotifications])

  useEffect(() => {
    void props.fetchUnreadCount()
    void load(sourceRef.current)
    const refresh = () => { void load(sourceRef.current) }
    colibriEventBus.on('notifications:received', refresh)
    return () => {
      listRequest.current++
      colibriEventBus.off('notifications:received', refresh)
    }
  }, [load, props.fetchUnreadCount])

  useEffect(() => {
    try {
      setSoundEnabled(Boolean(window.localStorage.getItem('notificationsSound')))
    } catch {
      setSoundEnabled(false)
    }
  }, [])

  const sourceGroups = props.notifications[source]
  const groups = useMemo(() => sourceGroups.filter(group => {
    if (tab === 'following') return group.type.startsWith('user.follow') || group.type === 'collection.followed'
    if (tab === 'system') return group.type.startsWith('important.') || group.type === 'marketing.platform' || group.actor?.type === 'system'
    return true
  }), [sourceGroups, tab])

  const sections = useMemo(() => {
    const buckets = new Map<DateKey, NotificationGroup[]>(dateKeys.map(key => [key, []]))
    for (const group of groups) buckets.get(dateKey(group))?.push(group)
    return dateKeys.map(key => [key, buckets.get(key) || []] as const).filter(([, items]) => items.length > 0)
  }, [groups])

  const runAction = useCallback(async (action: () => Promise<boolean>) => {
    if (actionInFlight.current || props.markingAllRead) return
    actionInFlight.current = true
    setWorking(true)
    setActionFailed(false)
    setMarkAllResult(null)
    try {
      setActionFailed(!await action())
    } finally {
      actionInFlight.current = false
      setWorking(false)
    }
  }, [props.markingAllRead])

  const handleTabChange = (value: string) => {
    const next = value as Tab
    if (!tabs.includes(next) || next === tab) return
    setTab(next)
    const nextSource = next === 'mentions' ? 'mentions' : 'all'
    if (nextSource !== sourceRef.current) {
      sourceRef.current = nextSource
      void load(nextSource)
    }
  }

  const onNavigate = async (item: NotificationItem, destination = routeFor(item)) => {
    if (!destination) return
    if (!item.is_read) await props.markRead([item.id])
    props.navigate(destination)
  }

  const onMarkAll = async () => {
    if (actionInFlight.current || props.markingAllRead) return
    actionInFlight.current = true
    setWorking(true)
    setActionFailed(false)
    setMarkAllResult(null)
    try {
      const ok = await props.markAllRead()
      setMarkAllResult(ok ? 'success' : 'error')
      if (!ok) void props.fetchNotifications(sourceRef.current)
    } finally {
      actionInFlight.current = false
      setWorking(false)
    }
  }
  const onDelete = (id: string) => runAction(() => props.deleteNotification(id))
  const onMarkRead = (ids: string[]) => { void runAction(() => props.markRead(ids)) }

  const onFollowAction = (item: NotificationItem, accept: boolean) => {
    const followableId = Number(item.entity?.id)
    if (!followableId) return
    if (accept) colibriFollow().user(followableId).accept()
    else colibriFollow().user(followableId).decline()
    window.setTimeout(() => { void props.deleteNotification(item.id) }, 2500)
  }

  const onSoundChange = (enabled: boolean) => {
    setSoundEnabled(enabled)
    try {
      if (enabled) window.localStorage.setItem('notificationsSound', '1')
      else window.localStorage.removeItem('notificationsSound')
    } catch {
      // The switch remains usable if browser storage is disabled.
    }
  }

  return (
    <main className="react-notifications-page">
      <div className="react-notifications-layout">
        <header className="react-notifications-header">
          <div className="react-notifications-heading">
            <div>
              <p className="react-notifications-eyebrow">{props.locale.startsWith('zh') ? '你的动态' : 'YOUR ACTIVITY'}</p>
              <h1>{props.labels.title}</h1>
            </div>
            {props.unreadCount.raw > 0 && (
              <span className="react-notifications-count">
                {fill(props.labels.unreadCount, { count: props.unreadCount.formatted })}
              </span>
            )}
            <GlassButton
              material="tinted"
              size="md"
              className="react-notifications-back"
              aria-label={props.labels.back}
              onClick={() => props.navigate({ name: 'home_index' })}
            >
              <Icon name="back" />
            </GlassButton>
          </div>

          <div className="react-notifications-toolbar">
            <GlassTabs
              aria-label={props.labels.title}
              highlightClassName="bg-white"
              size="sm"
              value={tab}
              onValueChange={handleTabChange}
              className="react-notifications-tabs"
              options={tabs.map(value => ({ value, label: props.labels[value] }))}
            />
            <GlassButton
              material="tinted"
              size="sm"
              className="react-notifications-mark-all"
              aria-disabled={working || props.markingAllRead}
              onClick={() => { void onMarkAll() }}
              icon={<Icon name="check" />}
              iconPosition="start"
              pull={false}
            >
              {props.labels.markAllRead}
            </GlassButton>
          </div>
          <p className="react-notifications-mark-status" role="status">
            {props.markingAllRead ? props.labels.markingAllRead : markAllResult === 'success' ? props.labels.markAllReadSuccess : null}
          </p>
          {markAllResult === 'error' && <p className="react-notifications-mark-status is-error" role="alert">{props.labels.markAllReadFailed}</p>}
        </header>

        <section className="react-notifications-content" aria-label={props.labels.title} aria-busy={loading}>
          {actionFailed && <p className="react-notifications-error" role="alert">{props.labels.error}</p>}
          {loading ? (
            <NotificationSkeleton />
          ) : failed ? (
            <div className="react-notifications-empty">
              <p role="alert">{props.labels.error}</p>
              <GlassButton material="tinted" size="md" onClick={() => { void load(source) }}>
                {props.labels.retry}
              </GlassButton>
            </div>
          ) : sections.length === 0 ? (
            <div className="react-notifications-empty" role="status">
              <span className="react-notifications-empty-icon"><Icon name="bell" /></span>
              <h2>{props.labels.noNotifications}</h2>
            </div>
          ) : sections.map(([date, dateGroups]) => (
            <section className="react-notifications-date-section" key={date}>
              <h2>{props.labels[date === 'this_week' ? 'thisWeek' : date === 'this_month' ? 'thisMonth' : date]}</h2>
              <div className="react-notifications-groups">
                {dateGroups.map(group => (
                  <NotificationGroupCard
                    key={group.id}
                    group={group}
                    props={props}
                    working={working || props.markingAllRead}
                    labels={props.labels}
                    onNavigate={onNavigate}
                    onMarkRead={onMarkRead}
                    onDelete={onDelete}
                    onAccept={item => onFollowAction(item, true)}
                    onDecline={item => onFollowAction(item, false)}
                  />
                ))}
              </div>
            </section>
          ))}
        </section>

        <footer className="react-notifications-sound">
          <span className="react-notifications-sound-icon"><Icon name="volume" /></span>
          <span className="react-notifications-sound-label">{props.labels.sound}</span>
          <Switch checked={soundEnabled} onChange={onSoundChange} label={props.labels.sound} size="md" />
        </footer>
      </div>
    </main>
  )
}

function NotificationGroupCard({
  group,
  props,
  working,
  labels,
  onNavigate,
  onMarkRead,
  onDelete,
  onAccept,
  onDecline,
}: {
  group: NotificationGroup
  props: Props
  working: boolean
  labels: Record<string, string>
  onNavigate: (item: NotificationItem, destination?: ReturnType<typeof routeFor>) => void
  onMarkRead: (ids: string[]) => void
  onDelete: (id: string) => void
  onAccept: (item: NotificationItem) => void
  onDecline: (item: NotificationItem) => void
}) {
  const [expanded, setExpanded] = useState(false)
  const summary = group.type === 'post.reacted' && group.actor_count > 1
    ? fill(labels.reactedGroup, { count: group.actor_count })
    : fill(labels.activityGroup, { message: group.message, count: group.count })

  return (
    <article className={`react-notification-group${group.is_read ? '' : ' is-unread'}`}>
      {group.count > 1 && (
        <button type="button" className="react-notification-group-summary" aria-expanded={expanded} onClick={() => setExpanded(value => !value)}>
          {!group.is_read && <span className="react-notification-unread-dot" aria-hidden="true" />}
          <span>{summary}</span>
          <Icon name="chevron" className={expanded ? 'is-expanded' : ''} />
        </button>
      )}
      {(group.count === 1 || expanded) && (
        <div className="react-notification-group-items">
          {group.items.map(item => (
            <NotificationRow
              item={item}
              key={item.id}
              labels={labels}
              onNavigate={onNavigate}
              onMarkRead={onMarkRead}
              onDelete={onDelete}
              onAccept={onAccept}
              onDecline={onDecline}
            />
          ))}
        </div>
      )}
      {(!group.is_read || group.count === 1) && (
        <div className="react-notification-group-actions">
          {!group.is_read && (
            <button type="button" disabled={working} onClick={() => onMarkRead(group.items.filter(item => !item.is_read).map(item => item.id))}>
              {labels.markRead}
            </button>
          )}
          {group.count === 1 && (
            <button type="button" className="is-destructive" disabled={working} onClick={() => onDelete(group.items[0].id)}>
              {labels.delete}
            </button>
          )}
        </div>
      )}
    </article>
  )
}
