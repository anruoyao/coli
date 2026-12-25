import { useEffect, useMemo, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassInput } from '@glass/glass-input'
import { GlassSelect } from '@glass/glass-select'
import { GlassTabs } from '@glass/glass-tabs'
import { AxiosAuth } from '@/kernel/services/axios/index.js'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { confirmAction } from '../confirmation/confirm-action'
import { translate } from './utility-labels'
import './features.css'

type UtilityProps = {
  routeName: string
  params: Record<string, string>
  query: Record<string, string>
  locale: string
  navigate: (location: any) => void
  replace: (location: any) => void
  back: () => void
}

const eventFallbacks: Record<string, string> = {
  heading: 'Events',
  list: 'List',
  calendar: 'Calendar',
  type: 'Type',
  all: 'All',
  online: 'Online',
  offline: 'Offline',
  hybrid: 'Hybrid',
  featured: 'Featured',
  empty_events: 'No events yet',
  empty_contests: 'No contests yet',
  empty_entries: 'No entries yet',
  empty_posts: 'No eligible posts',
  load_error: 'Unable to load this page.',
  retry: 'Retry',
  more: 'Load more',
  start: 'Starts',
  end: 'Ends',
  deadline: 'Deadline',
  location: 'Location',
  contests: 'Contests',
  register: 'Register',
  rules: 'Rules',
  entries: 'Entries',
  ranking: 'Ranking',
  judge: 'Judge',
  live: 'Live',
  locked: 'Locked',
  judge_weight: 'Judge weight',
  rank: 'Rank',
  title: 'Title',
  judge_score: 'Judge score',
  votes: 'Votes',
  combined: 'Combined',
  no_cover: 'No cover',
  action_error: 'Action failed.',
  sign_in: 'Sign in',
  own_entries: 'My entries',
  submit: 'Submit entry',
  withdraw: 'Withdraw',
  withdraw_confirm: 'Withdraw this entry?',
  choose_post: 'Choose a post',
  post: 'Post',
  score: 'Score',
  comment: 'Comment',
  save: 'Save score',
  saved_score: 'Score saved',
  scores_closed: 'Scoring is closed.',
  vote: 'Vote',
  unvote: 'Remove vote',
}

function eventLabels() {
  return { ...eventFallbacks, ...(window.BackendEmbeds?.events || {}) }
}

function dateLabel(value: string | undefined, locale: string) {
  if (!value) return ''
  try {
    return new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short', timeZone: window.BackendEmbeds?.events_timezone || 'UTC' }).format(new Date(value))
  } catch { return value }
}

function errorText(error: any, fallback: string) {
  return error?.response?.data?.message || fallback
}

function UtilityHeader({ title, eyebrow, back }: { title: string; eyebrow?: string; back: () => void }) {
  return (
    <header className="react-utility-heading">
      <button type="button" className="react-utility-back" aria-label="Back" onClick={back}>‹</button>
      <div><p>{eyebrow || 'COLIBRIPLUS'}</p><h1>{title}</h1></div>
    </header>
  )
}

function CreatorAnalytics({ navigate }: { navigate: UtilityProps['navigate'] }) {
  const [days, setDays] = useState(7)
  const [data, setData] = useState<any>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [exporting, setExporting] = useState(false)
  const load = async (range = days) => {
    setLoading(true); setError('')
    try { setData((await AxiosAuth.get('v1/creator/analytics', { params: { days: range } })).data.data) }
    catch (requestError) { setError(errorText(requestError, 'Analytics could not be loaded.')) }
    finally { setLoading(false) }
  }
  useEffect(() => { void load() }, [])
  const download = async () => {
    setExporting(true)
    try {
      const response = await AxiosAuth.get('v1/creator/analytics/export', { params: { days }, responseType: 'blob' })
      const url = URL.createObjectURL(response.data); const link = document.createElement('a'); link.href = url; link.download = 'creator-analytics.csv'; link.click(); URL.revokeObjectURL(url)
    } catch {} finally { setExporting(false) }
  }
  const number = (value: number) => new Intl.NumberFormat().format(value || 0)
  const line = (data?.follower_growth || []).map((point: any, index: number, all: any[]) => {
    const values = all.map(item => item.net_followers); const min = Math.min(...values); const span = Math.max(...values) - min || 1
    return `${all.length === 1 ? 350 : index * 700 / (all.length - 1)},${180 - ((point.net_followers - min) / span) * 160}`
  }).join(' ')
  const maximumHeat = Math.max(1, ...(data?.heatmap || []).flat())
  return (
    <main className="react-utility-page react-creator-page">
      <UtilityHeader title="Creator analytics" eyebrow="CREATOR STUDIO" back={() => navigate({ name: 'home_index' })} />
      <div className="react-utility-actions">
        <GlassTabs aria-label="Analytics range" value={String(days)} onValueChange={value => { const range = Number(value); setDays(range); void load(range) }} options={[{ value: '7', label: '7 days' }, { value: '30', label: '30 days' }]} size="md" />
        <GlassButton size="md" material="tinted" disabled={exporting || loading} onClick={() => void download()}>{exporting ? 'Preparing…' : 'Export CSV'}</GlassButton>
      </div>
      {loading ? <div className="react-utility-loading">Loading analytics…</div> : error ? <div className="react-utility-state is-error"><p>{error}</p><GlassButton size="md" material="tinted" onClick={() => void load()}>{eventFallbacks.retry}</GlassButton></div> : !data ? <div className="react-utility-state">No analytics data yet.</div> : (
        <>
          <section className="react-creator-metrics">{(data.funnel || []).map((step: any, index: number) => <div key={step.label}><span><small>{step.label}</small><strong>{number(step.value)}</strong></span><i style={{ width: `${index === 0 ? 100 : Math.max(3, Math.min(100, step.value / (data.funnel[0]?.value || 1) * 100))}%` }} /></div>)}</section>
          <div className="react-creator-grid">
            <article className="react-utility-card"><header><h2>Follower growth</h2><small>{days} days</small></header><svg viewBox="0 0 700 200" role="img" aria-label="Follower growth"><line x1="0" y1="190" x2="700" y2="190" /><polyline points={line} /></svg><footer><span>{data.from}</span><span>{data.to}</span></footer></article>
            <article className="react-utility-card"><header><h2>Best posting times</h2><small>Views by hour</small></header><div className="react-heatmap">{(data.heatmap || []).map((row: number[], day: number) => <div key={day}><small>{['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'][day]}</small>{row.map((value, hour) => <i key={hour} title={`${hour}:00 · ${number(value)} views`} style={{ opacity: value ? .18 + value / maximumHeat * .82 : .06 }} />)}</div>)}</div></article>
            <article className="react-utility-card"><h2>Top posts</h2>{(data.top_posts || []).map((post: any, index: number) => <div className="react-utility-row" key={post.id}><span>{index + 1}. {post.title}<small>{number(post.engagement)} engagements</small></span><strong>{number(post.views)}</strong></div>)}</article>
            <article className="react-utility-card"><h2>Daily performance</h2><div className="react-utility-table-wrap"><table><thead><tr><th>Date</th><th>Views</th><th>Profile</th><th>Engagement</th><th>Followers</th></tr></thead><tbody>{[...(data.daily || [])].reverse().map((row: any) => <tr key={row.date}><td>{row.date}</td><td>{number(row.views)}</td><td>{number(row.profile_views)}</td><td>{number(row.likes + row.comments + row.shares)}</td><td>{row.followers_delta > 0 ? '+' : ''}{row.followers_delta}</td></tr>)}</tbody></table></div></article>
          </div>
        </>
      )}
    </main>
  )
}

function CreatorEarnings({ navigate }: { navigate: UtilityProps['navigate'] }) {
  const [data, setData] = useState<any>(null); const [loading, setLoading] = useState(true); const [error, setError] = useState(''); const [exporting, setExporting] = useState(false)
  const load = async () => { setLoading(true); try { setData((await colibriAPI().creatorEconomy().getFrom('creator/earnings')).data.data) } catch (requestError) { setError(errorText(requestError, 'Earnings could not be loaded.')) } finally { setLoading(false) } }
  useEffect(() => { void load() }, [])
  const currency = data?.currency || 'CNY'; const money = (cents: number, code = currency) => new Intl.NumberFormat(undefined, { style: 'currency', currency: code }).format((cents || 0) / 100)
  const download = async () => { setExporting(true); try { const response = await AxiosAuth.get('v1/creator/earnings/export', { responseType: 'blob' }); const url = URL.createObjectURL(response.data); const link = document.createElement('a'); link.href = url; link.download = 'creator-earnings.csv'; link.click(); URL.revokeObjectURL(url) } catch {} finally { setExporting(false) } }
  return <main className="react-utility-page react-creator-page"><UtilityHeader title="Creator earnings" eyebrow="CREATOR STUDIO" back={() => navigate({ name: 'home_index' })} /><div className="react-utility-actions"><GlassButton size="md" material="tinted" onClick={() => navigate({ name: 'creator_analytics' })}>Analytics</GlassButton><GlassButton size="md" material="tinted" disabled={exporting} onClick={() => void download()}>{exporting ? 'Preparing…' : 'Export CSV'}</GlassButton></div>{loading ? <div className="react-utility-loading">Loading earnings…</div> : error ? <div className="react-utility-state is-error"><p>{error}</p><GlassButton size="md" material="tinted" onClick={() => void load()}>Retry</GlassButton></div> : data && <><section className="react-creator-earnings-summary">{[['This month', data.month?.income_cents], ['Total earnings', data.total?.income_cents], ['Pending settlement', data.pending_cents], ['Revenue share', `${Math.round(data.revenue_share * 100)}%`]].map(([label, value]) => <div key={String(label)}><small>{label}</small><strong>{typeof value === 'number' ? money(value) : value}</strong></div>)}</section><div className="react-creator-grid"><article className="react-utility-card"><h2>Subscription income</h2><div className="react-utility-row"><span>This month</span><strong>{money(data.month?.subscription_cents)}</strong></div><div className="react-utility-row"><span>All time</span><strong>{money(data.total?.subscription_cents)}</strong></div></article><article className="react-utility-card"><h2>Gift income</h2><div className="react-utility-row"><span>This month</span><strong>{money(data.month?.gift_cents)}</strong></div><div className="react-utility-row"><span>All time</span><strong>{money(data.total?.gift_cents)}</strong></div></article><article className="react-utility-card"><h2>Recent transactions</h2>{(data.recent_transactions || []).map((item: any) => <div className="react-utility-row" key={item.uuid}><span>{item.supporter || 'Supporter'} · {item.label}<small>{item.type} · {item.created_at}</small></span><strong>+{money(item.creator_amount_cents, item.currency)}</strong></div>)}</article><article className="react-utility-card"><h2>Top supporters</h2>{(data.top_supporters || []).map((item: any, index: number) => <div className="react-utility-row" key={item.user?.id || index}><span>{index + 1}. @{item.user?.username}</span><strong>{money(item.amount_cents)}</strong></div>)}</article></div></>}</main>
}

function CreatorCalendar({ navigate }: { navigate: UtilityProps['navigate'] }) {
  const [month, setMonth] = useState(() => new Date()); const [items, setItems] = useState<any[]>([]); const [view, setView] = useState<'month' | 'list'>('month'); const [error, setError] = useState('')
  const monthParam = `${month.getFullYear()}-${String(month.getMonth() + 1).padStart(2, '0')}`
  const load = async () => { setError(''); try { setItems((await colibriAPI().contentTools().params({ month: monthParam }).getFrom('creator/calendar')).data.data || []) } catch { setError('Unable to load calendar.') } }
  useEffect(() => { void load() }, [monthParam])
  const grouped = useMemo(() => { const map = new Map<string, any[]>(); items.forEach(item => map.set(item.date, [...(map.get(item.date) || []), item])); const total = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate(); return Array.from({ length: total }, (_, i) => { const date = `${monthParam}-${String(i + 1).padStart(2, '0')}`; return { date, label: new Date(`${date}T12:00:00`).toLocaleDateString(undefined, { weekday: 'short', day: 'numeric' }), items: map.get(date) || [] } }) }, [items, monthParam])
  const update = async (item: any, action: string) => { try { if (action === 'edit') { const content = window.prompt('Edit content', item.content || ''); if (content === null) return; if (item.draft_key) await colibriAPI().contentTools().with({ payload: { content } }).putTo(`post/drafts/${encodeURIComponent(item.draft_key)}`); else await colibriAPI().postEditor().with({ content }).patchTo(item.id) } else await colibriAPI().contentTools().sendTo(`creator/posts/${item.id}/${action === 'cancel' ? 'cancel-schedule' : 'publish-now'}`); await load() } catch (requestError) { setError(errorText(requestError, 'Action failed.')) } }
  return <main className="react-utility-page react-creator-page"><UtilityHeader title="Content calendar" eyebrow="CREATOR STUDIO" back={() => navigate({ name: 'home_index' })} /><div className="react-utility-actions"><GlassButton size="md" material="tinted" onClick={() => setMonth(value => new Date(value.getFullYear(), value.getMonth() - 1, 1))}>‹</GlassButton><strong>{month.toLocaleDateString(undefined, { month: 'long', year: 'numeric' })}</strong><GlassButton size="md" material="tinted" onClick={() => setMonth(value => new Date(value.getFullYear(), value.getMonth() + 1, 1))}>›</GlassButton><GlassTabs aria-label="Calendar view" value={view} onValueChange={value => setView(value as 'month' | 'list')} options={[{ value: 'month', label: 'Month' }, { value: 'list', label: 'List' }]} size="md" /></div>{error && <p className="react-utility-error">{error}<button onClick={() => void load()}>Retry</button></p>}{view === 'month' ? <div className="react-creator-calendar">{grouped.map(day => <section key={day.date}><h2>{day.label}</h2>{day.items.map(item => <CalendarItem item={item} key={item.id} onAction={action => void update(item, action)} />)}{!day.items.length && <span>—</span>}</section>)}</div> : <div className="react-creator-list">{items.map(item => <CalendarItem item={item} key={item.id} onAction={action => void update(item, action)} />)}</div>}</main>
}

function CalendarItem({ item, onAction }: { item: any; onAction: (action: string) => void }) {
  return <article className="react-creator-calendar-item"><div><small>{item.kind}</small><time>{item.scheduled_at || item.published_at || ''}</time></div><p>{item.content || 'Untitled draft'}</p><footer>{item.can_edit && <button type="button" onClick={() => onAction('edit')}>Edit</button>}{item.can_cancel && <button type="button" className="is-danger" onClick={() => onAction('cancel')}>Cancel</button>}{item.can_publish && <button type="button" className="is-success" onClick={() => onAction('publish')}>Publish now</button>}</footer></article>
}

function EventsPage({ utility }: { utility: UtilityProps }) {
  const labels = eventLabels(); const [view, setView] = useState(utility.query.view === 'calendar' ? 'calendar' : 'list'); const [type, setType] = useState('all'); const [items, setItems] = useState<any[]>([]); const [page, setPage] = useState(0); const [more, setMore] = useState(false); const [loading, setLoading] = useState(false); const [error, setError] = useState('')
  const load = async (reset = false) => { if (loading) return; setLoading(true); setError(''); const nextPage = reset ? 1 : page + 1; try { const result = (await AxiosAuth.get('v1/events', { params: { page: nextPage } })).data; setItems(reset ? result.data : [...items, ...result.data]); setPage(nextPage); setMore(Boolean(result.more)) } catch (requestError) { setError(errorText(requestError, labels.load_error)) } finally { setLoading(false) } }
  useEffect(() => { void load(true) }, [])
  const filtered = items.filter(item => type === 'all' || item.type === type)
  return <main className="react-utility-page react-events-page"><UtilityHeader title={labels.heading} back={utility.back} /><div className="react-utility-actions"><GlassTabs aria-label={labels.heading} value={view} onValueChange={value => { setView(value); utility.replace({ query: value === 'calendar' ? { view: 'calendar' } : {} }) }} options={[{ value: 'list', label: labels.list }, { value: 'calendar', label: labels.calendar }]} size="md" />{view === 'list' && <GlassSelect label={labels.type} options={[{ value: 'all', label: labels.all }, { value: 'online', label: labels.online }, { value: 'offline', label: labels.offline }, { value: 'hybrid', label: labels.hybrid }]} value={type} onValueChange={setType} />}</div>{view === 'calendar' ? <EventCalendar labels={labels} utility={utility} /> : <><div className="react-events-grid">{filtered.map(event => <button type="button" className="react-event-card" key={event.slug} onClick={() => utility.navigate({ name: 'event_show', params: { slug: event.slug } })}><div className="react-event-image">{event.cover ? <img src={event.cover} alt="" loading="lazy" /> : <span>{labels.no_cover}</span>}</div><div><small>{event.is_featured ? `${labels.featured} · ` : ''}{labels[event.type] || event.type}</small><h2>{event.title}</h2><time>{dateLabel(event.starts_at, utility.locale)}</time>{event.location && <p>{event.location}</p>}</div></button>)}</div>{error && <div className="react-utility-state is-error"><p>{error}</p><GlassButton size="md" material="tinted" onClick={() => void load(false)}>{labels.retry}</GlassButton></div>}{!loading && !filtered.length && <div className="react-utility-state">{labels.empty_events}</div>}{more && <GlassButton size="md" material="tinted" onClick={() => void load(false)} disabled={loading}>{loading ? '…' : labels.more}</GlassButton>}</>}</main>
}

function EventCalendar({ labels, utility }: { labels: Record<string, string>; utility: UtilityProps }) {
  const [month, setMonth] = useState(new Date()); const [selected, setSelected] = useState(new Date().getDate()); const [items, setItems] = useState<any[]>([]); const key = `${month.getFullYear()}-${String(month.getMonth() + 1).padStart(2, '0')}`
  useEffect(() => { AxiosAuth.get('v1/events/calendar', { params: { month: key } }).then(response => setItems(response.data.data || [])).catch(() => setItems([])) }, [key])
  const count = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate(); const blanks = (new Date(month.getFullYear(), month.getMonth(), 1).getDay() + 6) % 7; const date = `${key}-${String(selected).padStart(2, '0')}`; const dayItems = items.filter(item => item.starts_on <= date && item.ends_on >= date)
  return <section className="react-events-calendar"><header><GlassButton size="sm" material="tinted" onClick={() => { setMonth(value => new Date(value.getFullYear(), value.getMonth() - 1, 1)); setSelected(1) }}>←</GlassButton><strong>{month.toLocaleDateString(utility.locale, { month: 'long', year: 'numeric' })}</strong><GlassButton size="sm" material="tinted" onClick={() => { setMonth(value => new Date(value.getFullYear(), value.getMonth() + 1, 1)); setSelected(1) }}>→</GlassButton></header><div className="react-events-calendar-grid">{Array.from({ length: blanks }).map((_, index) => <span key={`blank-${index}`} />)}{Array.from({ length: count }, (_, index) => index + 1).map(day => <button type="button" key={day} className={items.some(item => item.starts_on <= `${key}-${String(day).padStart(2, '0')}` && item.ends_on >= `${key}-${String(day).padStart(2, '0')}`) ? 'has-items' : ''} aria-pressed={selected === day} onClick={() => setSelected(day)}>{day}</button>)}</div><h2>{new Date(`${date}T12:00:00`).toLocaleDateString(utility.locale, { dateStyle: 'full' })}</h2>{dayItems.length ? <ul>{dayItems.map(item => <li key={`${item.kind}-${item.slug}`}><button type="button" onClick={() => utility.navigate({ name: item.kind === 'event' ? 'event_show' : 'contest_show', params: { slug: item.slug } })}>{item.title}</button></li>)}</ul> : <p>{labels.empty_day || labels.empty_events}</p>}</section>
}

function EventDetail({ utility }: { utility: UtilityProps }) {
  const labels = eventLabels(); const slug = utility.params.slug; const [event, setEvent] = useState<any>(null); const [contests, setContests] = useState<any[]>([]); const [error, setError] = useState('')
  const load = async () => { try { const result = (await AxiosAuth.get(`v1/events/${encodeURIComponent(slug)}`)).data.data; setEvent(result); setContests(result.contests || []) } catch (requestError) { setError(errorText(requestError, labels.load_error)) } }
  useEffect(() => { void load() }, [slug])
  return <main className="react-utility-page react-events-page"><button type="button" className="react-utility-link" onClick={() => utility.navigate({ name: 'events_index' })}>{labels.heading}</button>{error ? <div className="react-utility-state is-error"><p>{error}</p><GlassButton size="md" material="tinted" onClick={() => void load()}>{labels.retry}</GlassButton></div> : !event ? <div className="react-utility-loading">Loading…</div> : <><div className="react-event-detail-image">{event.cover && <img src={event.cover} alt="" />}</div><p className="react-utility-meta">{labels[event.type] || event.type}{event.location ? ` · ${event.location}` : ''}</p><h1>{event.title}</h1><div className="react-event-timeline"><span>{labels.start}<strong>{dateLabel(event.starts_at, utility.locale)}</strong></span><span>{labels.end}<strong>{dateLabel(event.ends_at, utility.locale)}</strong></span></div>{event.description && <p className="react-event-prose">{event.description}</p>}{event.registration_url && <a className="react-event-primary" href={event.registration_url} target="_blank" rel="noopener noreferrer">{labels.register}</a>}<h2>{labels.contests}</h2><div className="react-events-grid">{contests.map(contest => <button type="button" className="react-event-card" key={contest.slug} onClick={() => utility.navigate({ name: 'contest_show', params: { slug: contest.slug } })}><div className="react-event-image">{contest.cover && <img src={contest.cover} alt="" />}</div><div><small>{labels[contest.status] || contest.status}</small><h2>{contest.title}</h2><time>{dateLabel(contest.starts_at, utility.locale)}</time></div></button>)}</div></>}</main>
}

function ContestDetail({ utility }: { utility: UtilityProps }) {
  const labels = eventLabels(); const slug = utility.params.slug; const path = `v1/contests/${encodeURIComponent(slug)}`; const [contest, setContest] = useState<any>(null); const [tab, setTab] = useState('entries'); const [entries, setEntries] = useState<any[]>([]); const [rankings, setRankings] = useState<any[]>([]); const [posts, setPosts] = useState<any[]>([]); const [error, setError] = useState(''); const [busy, setBusy] = useState(false); const [title, setTitle] = useState(''); const [postId, setPostId] = useState(''); const [scoreForms, setScoreForms] = useState<Record<string, any>>({})
  const load = async () => { try { const result = (await AxiosAuth.get(path)).data.data; setContest(result); const [entryData, rankingData] = await Promise.all([AxiosAuth.get(`${path}/entries`), AxiosAuth.get(`${path}/rankings`)]); setEntries(entryData.data.data || []); setRankings(rankingData.data.data || []); if (result.signed_in) { const postData = await AxiosAuth.get(`${path}/eligible-posts`); setPosts(postData.data.data || []) } } catch (requestError) { setError(errorText(requestError, labels.load_error)) } }
  useEffect(() => { void load(); const channel = window.ColibriBRD?.channel(`contests.${slug}`); channel?.listen('.contest.results.changed', load); return () => { window.ColibriBRD?.leaveChannel(`contests.${slug}`) } }, [slug])
  const action = async (url: string, config: any = {}) => { setBusy(true); setError(''); try { await AxiosAuth.request({ url, ...config }); await load() } catch (requestError) { setError(errorText(requestError, labels.action_error)) } finally { setBusy(false) } }
  const submit = (event: React.FormEvent) => { event.preventDefault(); void action(`${path}/entries`, { method: 'post', data: { post_id: postId, title } }) }
  const vote = (entry: any) => void action(`${path}/entries/${entry.id}/vote`, { method: entry.voted ? 'delete' : 'put' })
  const saveScore = (entry: any) => { const form = scoreForms[entry.id] || {}; void action(`${path}/judge/${entry.id}`, { method: 'put', data: { score: form.score, comment: form.comment } }) }
  const withdraw = async (entryId: number, button: HTMLButtonElement) => {
    const answer = await confirmAction({
      title: labels.withdraw_confirm,
      cancelLabel: translate('labels.cancel', 'Cancel'),
      confirmLabel: labels.withdraw,
      returnFocus: button,
    })
    if (answer === 'confirm') await action(`${path}/entries/${entryId}`, { method: 'delete' })
  }
  return <main className="react-utility-page react-events-page">{error && <p className="react-utility-error">{error}</p>}{!contest ? <div className="react-utility-loading">{error ? labels.retry : 'Loading…'}</div> : <><button type="button" className="react-utility-link" onClick={() => utility.navigate({ name: 'event_show', params: { slug: contest.event.slug } })}>{contest.event.title}</button>{contest.cover && <div className="react-event-detail-image"><img src={contest.cover} alt="" /></div>}<p className="react-utility-meta">{labels[contest.status] || contest.status}</p><h1>{contest.title}</h1>{contest.brief && <p className="react-event-prose">{contest.brief}</p>}<div className="react-event-timeline"><span>{labels.start}<strong>{dateLabel(contest.starts_at, utility.locale)}</strong></span><span>{labels.deadline}<strong>{dateLabel(contest.entry_deadline, utility.locale)}</strong></span><span>{labels.end}<strong>{dateLabel(contest.ends_at, utility.locale)}</strong></span></div>{contest.rules && <details className="react-event-rules"><summary>{labels.rules}</summary><p>{contest.rules}</p></details>}{contest.signed_in && contest.accepts_entries && <section className="react-event-section"><header><h2>{labels.own_entries}</h2></header><form onSubmit={submit} className="react-event-form"><GlassSelect label={labels.post} options={posts.map(post => ({ value: String(post.id), label: post.label || post.hash }))} value={postId} onValueChange={setPostId} placeholder={labels.choose_post} /><GlassInput value={title} onValueChange={setTitle} placeholder={labels.title} size="md" material="tinted" className="w-full" /><GlassButton size="md" material="tinted" type="submit" disabled={busy || !postId || !title}>{labels.submit}</GlassButton></form>{(contest.my_entries || []).map((entry: any) => <div className="react-event-entry-row" key={entry.id}><strong>{entry.title}</strong><span>{labels[entry.status] || entry.status}</span><button type="button" disabled={busy} onClick={event => void withdraw(entry.id, event.currentTarget)}>{labels.withdraw}</button></div>)}</section>}{<GlassTabs aria-label={labels.contests} value={tab} onValueChange={setTab} options={[{ value: 'entries', label: labels.entries }, { value: 'ranking', label: labels.ranking }, ...(contest.is_judge ? [{ value: 'judge', label: labels.judge }] : [])]} size="md" />}{tab === 'entries' && <div className="react-events-grid">{entries.map((entry: any) => <article className="react-event-card react-event-card--entry" key={entry.id}><div className="react-event-image">{entry.cover && <img src={entry.cover} alt="" />}</div><div><h2>{entry.title}</h2><small>{entry.author}</small><div className="react-event-entry-actions"><span>{labels.votes} {entry.public_votes}</span>{contest.accepts_votes && <GlassButton size="sm" material="tinted" disabled={busy} onClick={() => vote(entry)}>{entry.voted ? labels.unvote : labels.vote}</GlassButton>}</div></div></article>)}</div>}{tab === 'ranking' && <div className="react-utility-table-wrap"><table><thead><tr><th>{labels.rank}</th><th>{labels.title}</th><th>{labels.judge_score}</th><th>{labels.votes}</th><th>{labels.combined}</th></tr></thead><tbody>{rankings.map((row: any) => <tr key={row.id}><td>{row.rank}</td><th>{row.title}</th><td>{row.judge_score}</td><td>{row.public_votes}</td><td>{row.combined_score}</td></tr>)}</tbody></table></div>}{tab === 'judge' && <div className="react-event-judge-list">{contest.accepts_scores ? entries.map((entry: any) => <div className="react-utility-card" key={entry.id}><h3>{entry.title}</h3><input type="number" min="0" max="10" step=".01" value={scoreForms[entry.id]?.score || ''} onChange={event => setScoreForms(current => ({ ...current, [entry.id]: { ...(current[entry.id] || {}), score: event.target.value } }))} /><textarea rows={2} value={scoreForms[entry.id]?.comment || ''} onChange={event => setScoreForms(current => ({ ...current, [entry.id]: { ...(current[entry.id] || {}), comment: event.target.value } }))} /><GlassButton size="sm" material="tinted" onClick={() => saveScore(entry)}>{labels.save}</GlassButton></div>) : <p>{labels.scores_closed}</p>}</div>}</>}</main>
}

function AboutPage({ back }: { back: () => void }) {
  return <main className="react-utility-page react-about-page"><button type="button" className="react-utility-close" onClick={back}>×</button><div className="react-about-mark">M</div><p className="react-utility-eyebrow">COLIBRIPLUS / ABOUT THE AUTHOR</p><h1>Hello!</h1><h2>I'm Mansur Terla. Developer and Owner of ColibriPlus script.</h2><p>I am a full stack web developer, skilled UI interface designer, and freelancer with over 8+ years of experience in web development. I am the creator of ColibriSM, a powerful social networking script, and its advanced successor, ColibriPlus.</p><p>I am working independently to provide modern solutions for web design and development.</p><h2>What is ColibriPlus?</h2><p>ColibriPlus is the enhanced and improved version of ColibriSM, built from the ground up to address modern web development needs, with stronger performance, scalability, and creator-focused tools.</p><a href="https://colibri.plus/" target="_blank" rel="noopener noreferrer">Read more about ColibriPlus</a></main>
}

function LivePage({ back }: { back: () => void }) { return <main className="react-utility-page react-live-page"><UtilityHeader title="Create live stream" back={back} /><div className="react-utility-state"><div className="react-live-mark">◌</div><h2>Feature coming soon</h2><p>Live streaming is being prepared for a future release.</p></div></main> }

export default function UtilityPages(props: UtilityProps) {
  if (props.routeName === 'creator_analytics') return <CreatorAnalytics navigate={props.navigate} />
  if (props.routeName === 'creator_calendar') return <CreatorCalendar navigate={props.navigate} />
  if (props.routeName === 'creator_earnings') return <CreatorEarnings navigate={props.navigate} />
  if (props.routeName === 'events_index') return <EventsPage utility={props} />
  if (props.routeName === 'event_show') return <EventDetail utility={props} />
  if (props.routeName === 'contest_show') return <ContestDetail utility={props} />
  if (props.routeName === 'mtl_index') return <AboutPage back={() => props.navigate({ name: 'home_index' })} />
  if (props.routeName === 'live_index') return <LivePage back={() => props.back()} />
  return null
}
