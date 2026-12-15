import { useMemo, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassTabs } from '@glass/glass-tabs'
import { AxiosAuth } from '@/kernel/services/axios/index.js'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { commonLabel, dateLabel } from './utility-labels'
import { requestError, useCsvExport, useUtilityAction, useUtilityResource } from './utility-requests'
import type { Analytics, CalendarItem, Earnings, UtilityProps } from './utility-types'
import { UtilityHeader } from './UtilityPages'

function formatNumber(value: number | null | undefined) {
  return new Intl.NumberFormat().format(value || 0)
}

function formatMoney(cents: number, currency: string) {
  return new Intl.NumberFormat(undefined, { style: 'currency', currency }).format((cents || 0) / 100)
}

function UtilityState({ loading, error, retry, children }: {
  loading: boolean
  error: string
  retry: () => void
  children: React.ReactNode
}) {
  if (loading) {
    return <div className="ru-state ru-state--loading" role="status" aria-busy="true">
      <span className="ru-spinner" aria-hidden="true" />
      <span>{commonLabel('loading')}</span>
    </div>
  }
  if (error) {
    return <div className="ru-state ru-state--error" role="alert">
      <p>{error}</p>
      <GlassButton size="md" material="tinted" onClick={retry}>{commonLabel('retry')}</GlassButton>
    </div>
  }
  return <>{children}</>
}

function CreatorAnalytics({ navigate }: { navigate: UtilityProps['navigate'] }) {
  const [days, setDays] = useState(7)
  const resource = useUtilityResource<Analytics>(
    `/v1/creator/analytics?days=${days}`,
    'Analytics could not be loaded.',
  )
  const exporter = useCsvExport(
    `/v1/creator/analytics/export?days=${days}`,
    'creator-analytics.csv',
  )
  const data = resource.data
  const line = useMemo(() => {
    const points = data?.follower_growth || []
    if (!points.length) return ''
    const values = points.map(point => point.net_followers)
    const min = Math.min(...values)
    const span = Math.max(...values) - min || 1
    return values.map((value, index) => {
      const x = points.length === 1 ? 350 : index * 700 / (points.length - 1)
      const y = 180 - ((value - min) / span) * 160
      return `${x},${y}`
    }).join(' ')
  }, [data?.follower_growth])
  const maximumHeat = Math.max(1, ...(data?.heatmap || []).flat())
  const hasData = Boolean(data && (
    data.totals.views
    + data.totals.profile_views
    + data.totals.posts_count
    + Math.abs(data.totals.followers_delta) > 0
  ))

  return (
    <main className="ru-page ru-creator">
      <UtilityHeader title="Creator analytics" eyebrow="CREATOR STUDIO" back={() => navigate({ name: 'home_index' })} />
      <div className="ru-toolbar">
        <GlassTabs
          aria-label="Analytics range"
          value={String(days)}
          onValueChange={value => setDays(Number(value))}
          options={[{ value: '7', label: '7 days' }, { value: '30', label: '30 days' }]}
          size="md"
        />
        <GlassButton
          size="md"
          material="tinted"
          disabled={exporter.busy || resource.loading}
          onClick={() => void exporter.download()}
        >
          {exporter.busy ? 'Preparing…' : 'Export CSV'}
        </GlassButton>
      </div>
      {exporter.message && <p className="ru-feedback ru-feedback--success" role="status">{exporter.message}</p>}
      {exporter.error && <p className="ru-feedback ru-feedback--error" role="alert">{exporter.error}</p>}

      <UtilityState loading={resource.loading} error={resource.error} retry={() => void resource.load()}>
        {!hasData || !data
          ? <section className="ru-state">
              <h2>Your analytics are getting started</h2>
              <p>Post views, interactions, and follower changes will appear here after daily aggregation.</p>
            </section>
          : <>
              <section className="ru-funnel" aria-label="Performance funnel">
                {data.funnel.map((step, index) => {
                  const views = data.funnel[0]?.value || 0
                  const width = index === 0 ? 100 : views
                    ? Math.max(3, Math.min(100, step.value / views * 100))
                    : 0
                  return <div className="ru-funnel__step" key={step.label}>
                    <div><span>{step.label}</span><strong>{formatNumber(step.value)}</strong></div>
                    <span className="ru-funnel__track"><i style={{ width: `${width}%` }} /></span>
                  </div>
                })}
              </section>
              <div className="ru-grid">
                <article className="ru-card">
                  <header><h2>Follower growth</h2><span>Net followers · {days} days</span></header>
                  <svg viewBox="0 0 700 200" role="img" aria-label="Cumulative net follower growth">
                    <line x1="0" y1="190" x2="700" y2="190" />
                    {line && <polyline points={line} />}
                  </svg>
                  <footer><span>{data.from}</span><span>{data.to}</span></footer>
                </article>
                <article className="ru-card">
                  <header><h2>Best posting times</h2><span>Views by publish time</span></header>
                  <div className="ru-heatmap">
                    {data.heatmap.map((row, day) => <div key={day}>
                      <small>{['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'][day]}</small>
                      {row.map((value, hour) => <i
                        key={hour}
                        title={`${hour}:00 · ${formatNumber(value)} views`}
                        style={{ opacity: value ? .18 + value / maximumHeat * .82 : .06 }}
                      />)}
                    </div>)}
                  </div>
                </article>
                <article className="ru-card ru-card--flush">
                  <h2>Top posts</h2>
                  {!data.top_posts.length
                    ? <p className="ru-card__empty">No post activity in this period.</p>
                    : data.top_posts.map((post, index) => <div className="ru-row" key={post.id}>
                        <span>{index + 1}. {post.title}<small>{formatNumber(post.engagement)} engagements</small></span>
                        <strong>{formatNumber(post.views)} views</strong>
                      </div>)}
                </article>
                <article className="ru-card ru-card--flush">
                  <h2>Daily performance</h2>
                  <div className="ru-table-wrap"><table>
                    <thead><tr><th>Date</th><th>Views</th><th>Profile</th><th>Engagement</th><th>Followers</th></tr></thead>
                    <tbody>{[...data.daily].reverse().map(row => <tr key={row.date}>
                      <td>{row.date}</td>
                      <td>{formatNumber(row.views)}</td>
                      <td>{formatNumber(row.profile_views)}</td>
                      <td>{formatNumber(row.likes + row.comments + row.shares)}</td>
                      <td>{row.followers_delta > 0 ? '+' : ''}{row.followers_delta}</td>
                    </tr>)}</tbody>
                  </table></div>
                </article>
              </div>
            </>}
      </UtilityState>
    </main>
  )
}

function CreatorEarnings({ navigate }: { navigate: UtilityProps['navigate'] }) {
  const resource = useUtilityResource<Earnings>('/v1/creator/earnings', 'Earnings could not be loaded.')
  const exporter = useCsvExport('/v1/creator/earnings/export', 'creator-earnings.csv')
  const data = resource.data
  const currency = data?.currency || 'USD'

  return (
    <main className="ru-page ru-creator">
      <UtilityHeader title="Creator earnings" eyebrow="CREATOR STUDIO" back={() => navigate({ name: 'home_index' })} />
      <div className="ru-toolbar">
        <GlassButton size="md" material="tinted" onClick={() => navigate({ name: 'creator_analytics' })}>Analytics</GlassButton>
        <GlassButton size="md" material="tinted" disabled={exporter.busy} onClick={() => void exporter.download()}>
          {exporter.busy ? 'Preparing…' : 'Export CSV'}
        </GlassButton>
      </div>
      {exporter.message && <p className="ru-feedback ru-feedback--success" role="status">{exporter.message}</p>}
      {exporter.error && <p className="ru-feedback ru-feedback--error" role="alert">{exporter.error}</p>}
      <UtilityState loading={resource.loading} error={resource.error} retry={() => void resource.load()}>
        {data && <>
          <section className="ru-earnings-summary" aria-label="Creator earnings overview">
            <div><small>This month</small><strong>{formatMoney(data.month.income_cents, currency)}</strong></div>
            <div><small>Total earnings</small><strong>{formatMoney(data.total.income_cents, currency)}</strong></div>
            <div><small>Pending settlement</small><strong>{formatMoney(data.pending_cents, currency)}</strong></div>
            <div><small>Revenue share</small><strong>{Math.round(data.revenue_share * 100)}%</strong></div>
          </section>
          <div className="ru-grid">
            <article className="ru-card">
              <h2>Subscription income</h2>
              <div className="ru-row"><span>This month</span><strong>{formatMoney(data.month.subscription_cents, currency)}</strong></div>
              <div className="ru-row"><span>All time</span><strong>{formatMoney(data.total.subscription_cents, currency)}</strong></div>
            </article>
            <article className="ru-card">
              <h2>Gift income</h2>
              <div className="ru-row"><span>This month</span><strong>{formatMoney(data.month.gift_cents, currency)}</strong></div>
              <div className="ru-row"><span>All time</span><strong>{formatMoney(data.total.gift_cents, currency)}</strong></div>
            </article>
            <article className="ru-card ru-card--flush">
              <h2>Recent transactions</h2>
              {!data.recent_transactions.length && <p className="ru-card__empty">No transactions yet.</p>}
              {data.recent_transactions.map(item => <div className="ru-row" key={item.uuid}>
                <span>{item.supporter || 'Supporter'} · {item.label}<small>{item.type} · {dateLabel(item.created_at, navigator.language)}</small></span>
                <strong>+{formatMoney(item.creator_amount_cents, item.currency)}</strong>
              </div>)}
            </article>
            <article className="ru-card ru-card--flush">
              <h2>Top supporters</h2>
              {!data.top_supporters.length && <p className="ru-card__empty">Your supporters will appear here.</p>}
              {data.top_supporters.map((supporter, index) => <div className="ru-row" key={supporter.user?.id || index}>
                <span>{index + 1}. @{supporter.user?.username}</span>
                <strong>{formatMoney(supporter.amount_cents, currency)}</strong>
              </div>)}
            </article>
          </div>
        </>}
      </UtilityState>
    </main>
  )
}

function CalendarItemCard({ item, pending, onAction }: {
  item: CalendarItem
  pending: boolean
  onAction: (action: 'edit' | 'cancel' | 'publish', item: CalendarItem) => void
}) {
  return <article className="ru-calendar-item">
    <div className="ru-calendar-item__meta">
      <span>{item.kind}</span>
      <time>{item.scheduled_at || item.published_at || ''}</time>
    </div>
    <p>{item.content || 'Untitled draft'}</p>
    <footer>
      {item.can_edit && <button type="button" disabled={pending} onClick={() => onAction('edit', item)}>Edit</button>}
      {item.can_cancel && <button type="button" disabled={pending} onClick={() => onAction('cancel', item)}>Cancel</button>}
      {item.can_publish && <button type="button" disabled={pending} onClick={() => onAction('publish', item)}>Publish now</button>}
      {pending && <span role="status">Saving…</span>}
    </footer>
  </article>
}

function CreatorCalendar({ navigate }: { navigate: UtilityProps['navigate'] }) {
  const [month, setMonth] = useState(() => new Date(new Date().getFullYear(), new Date().getMonth(), 1))
  const [view, setView] = useState<'month' | 'list'>('month')
  const path = `/v1/creator/calendar?month=${month.getFullYear()}-${String(month.getMonth() + 1).padStart(2, '0')}`
  const resource = useUtilityResource<CalendarItem[]>(path, 'Unable to load calendar.')
  const action = useUtilityAction('Action failed.')
  const [message, setMessage] = useState('')
  const items = resource.data || []
  const days = useMemo(() => {
    const grouped = new Map<string, CalendarItem[]>()
    for (const item of items) grouped.set(item.date, [...(grouped.get(item.date) || []), item])
    const count = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate()
    return Array.from({ length: count }, (_, index) => {
      const date = `${month.getFullYear()}-${String(month.getMonth() + 1).padStart(2, '0')}-${String(index + 1).padStart(2, '0')}`
      return {
        date,
        label: new Date(`${date}T12:00:00`).toLocaleDateString(undefined, { weekday: 'short', day: 'numeric' }),
        items: grouped.get(date) || [],
      }
    })
  }, [items, month])

  const update = async (kind: 'edit' | 'cancel' | 'publish', item: CalendarItem) => {
    setMessage('')
    if (kind === 'edit') {
      const content = window.prompt('Edit content', item.content || '')
      if (content === null) return
      const result = await action.run(async signal => {
        if (item.draft_key) {
          await colibriAPI().contentTools().with({ payload: { content } }).putTo(`post/drafts/${encodeURIComponent(item.draft_key)}`)
        } else {
          await colibriAPI().postEditor().with({ content }).patchTo(item.id)
        }
        if (!signal.aborted) await resource.load()
      })
      if (result.ok) setMessage('Changes saved.')
      return
    }

    const result = await action.run(async signal => {
      await colibriAPI().contentTools().sendTo(`creator/posts/${item.id}/${kind === 'cancel' ? 'cancel-schedule' : 'publish-now'}`)
      if (!signal.aborted) await resource.load()
    })
    if (result.ok) setMessage(kind === 'cancel' ? 'Scheduled post canceled.' : 'Post published.')
  }

  const moveMonth = (offset: number) => setMonth(current => new Date(current.getFullYear(), current.getMonth() + offset, 1))

  return (
    <main className="ru-page ru-creator">
      <UtilityHeader title="Content calendar" eyebrow="CREATOR STUDIO" back={() => navigate({ name: 'home_index' })} />
      <div className="ru-toolbar ru-calendar-toolbar">
        <GlassButton size="md" material="tinted" aria-label="Previous month" disabled={action.busy} onClick={() => moveMonth(-1)}>‹</GlassButton>
        <strong>{month.toLocaleDateString(undefined, { month: 'long', year: 'numeric' })}</strong>
        <GlassButton size="md" material="tinted" aria-label="Next month" disabled={action.busy} onClick={() => moveMonth(1)}>›</GlassButton>
        <GlassTabs
          aria-label="Calendar view"
          value={view}
          onValueChange={value => setView(value as 'month' | 'list')}
          options={[{ value: 'month', label: 'Month' }, { value: 'list', label: 'List' }]}
          size="md"
        />
      </div>
      {resource.refreshing && <p className="ru-feedback" role="status">{commonLabel('loading')}</p>}
      {resource.error && <p className="ru-feedback ru-feedback--error" role="alert">{resource.error}</p>}
      {action.error && <p className="ru-feedback ru-feedback--error" role="alert">{action.error}</p>}
      {message && <p className="ru-feedback ru-feedback--success" role="status">{message}</p>}
      <UtilityState
        loading={resource.loading}
        error={resource.error && !resource.data ? resource.error : ''}
        retry={() => void resource.load()}
      >
        {view === 'month'
          ? <div className="ru-calendar-grid">{days.map(day => <section key={day.date}>
              <h2>{day.label}</h2>
              {day.items.map(item => <CalendarItemCard key={item.id} item={item} pending={action.busy} onAction={update} />)}
              {!day.items.length && <span>—</span>}
            </section>)}</div>
          : items.length
            ? <div className="ru-calendar-list">{items.map(item => <CalendarItemCard key={item.id} item={item} pending={action.busy} onAction={update} />)}</div>
            : <div className="ru-state"><p>No content this month.</p></div>}
      </UtilityState>
    </main>
  )
}

export { CreatorAnalytics, CreatorCalendar, CreatorEarnings, requestError }
