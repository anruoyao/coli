import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassInput } from '@glass/glass-input'
import { GlassSelect } from '@glass/glass-select'
import { GlassTabs } from '@glass/glass-tabs'
import { AxiosAuth } from '@/kernel/services/axios/index.js'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { commonLabel, dateLabel, dayKey, eventLabels, eventTimeZone, monthKey, translate, utilityWindow } from './utility-labels'
import { eventRequest, requestError, responseStatus, useUtilityAction, useUtilityPages, useUtilityResource } from './utility-requests'
import { Feedback, UtilityHeader, UtilityState } from './utility-ui'
import type {
  CalendarItem,
  Contest,
  ContestEntry,
  ContestRanking,
  ContestSummary,
  EligiblePost,
  EventCalendarItem,
  EventDetail as EventDetailData,
  EventSummary,
  JudgeEntry,
  UtilityProps,
} from './utility-types'
import { JudgePanel } from './utility-judge'

function EventImage({ src, alt }: { src: string | null | undefined; alt: string }) {
  return <div className="ru-event-image">
    {src ? <img src={src} alt={alt} loading="lazy" /> : <span>{eventLabels().no_cover}</span>}
  </div>
}

function EventCard({ event, locale, onOpen }: {
  event: EventSummary
  locale: string
  onOpen: () => void
}) {
  const labels = eventLabels()
  return <button type="button" className="ru-event-card" onClick={onOpen}>
    <EventImage src={event.cover} alt="" />
    <span className="ru-event-card__copy">
      <small>{event.is_featured ? `${labels.featured} · ` : ''}{labels[event.type] || event.type}</small>
      <strong>{event.title}</strong>
      <time>{dateLabel(event.starts_at, locale)}</time>
      {event.location && <span>{event.location}</span>}
    </span>
  </button>
}

function EventsPage({ utility }: { utility: UtilityProps }) {
  const labels = eventLabels()
  const queryView = utility.query.view
  const [view, setView] = useState(queryView === 'calendar' ? 'calendar' : 'list')
  const [type, setType] = useState('all')
  const events = useUtilityPages<EventSummary>('v1/events', labels.load_error, view === 'list')
  const filtered = useMemo(
    () => events.state.items.filter(event => type === 'all' || event.type === type),
    [events.state.items, type],
  )

  useEffect(() => {
    setView(queryView === 'calendar' ? 'calendar' : 'list')
  }, [queryView])

  useEffect(() => {
    const query = view === 'calendar' ? { view: 'calendar' } : {}
    if ((utility.query.view === 'calendar') !== (view === 'calendar')) utility.replace({ query })
  }, [utility, view])

  return <main className="ru-page ru-events">
    <UtilityHeader title={labels.heading} back={utility.back} />
    <div className="ru-toolbar">
      <GlassTabs
        aria-label={labels.heading}
        value={view}
        onValueChange={setView}
        options={[{ value: 'list', label: labels.list }, { value: 'calendar', label: labels.calendar }]}
        size="md"
      />
      {view === 'list' && <GlassSelect
        label={labels.type}
        options={[
          { value: 'all', label: labels.all },
          { value: 'online', label: labels.online },
          { value: 'offline', label: labels.offline },
          { value: 'hybrid', label: labels.hybrid },
        ]}
        value={type}
        onValueChange={setType}
      />}
      {view === 'list' && events.state.page > 0 && <GlassButton
        size="md"
        material="tinted"
        disabled={events.state.loading || events.state.refreshing}
        onClick={() => void events.load('refresh')}
      >{events.state.refreshing ? commonLabel('loading') : commonLabel('refresh')}</GlassButton>}
    </div>
    {view === 'calendar'
      ? <EventCalendar utility={utility} />
      : <>
          {events.state.refreshing && <Feedback tone="neutral">{commonLabel('loading')}</Feedback>}
          {events.state.error && <Feedback>{events.state.error}</Feedback>}
          <div className="ru-event-grid">
            {filtered.map(event => <EventCard
              key={event.slug}
              event={event}
              locale={utility.locale}
              onOpen={() => utility.navigate({ name: 'event_show', params: { slug: event.slug } })}
            />)}
          </div>
          {events.state.loading && events.state.page === 0 && <UtilityState loading error="" retry={() => undefined}>{null}</UtilityState>}
          {!events.state.loading && !events.state.error && events.state.page > 0 && !filtered.length
            && <section className="ru-state"><p>{labels.empty_events}</p></section>}
          {events.state.error && events.state.page === 0 && <GlassButton size="md" material="tinted" onClick={() => void events.load('refresh')}>{labels.retry}</GlassButton>}
          {events.state.more && <div className="ru-pager">
            <GlassButton size="md" material="tinted" disabled={events.state.loading} onClick={() => void events.load()}>
              {events.state.loading ? commonLabel('loading') : labels.more}
            </GlassButton>
          </div>}
        </>}
  </main>
}

function localDateParts(date: Date, locale: string) {
  const parts = new Intl.DateTimeFormat(locale, {
    timeZone: eventTimeZone(),
    year: 'numeric',
    month: 'numeric',
    day: 'numeric',
  }).formatToParts(date)
  return Object.fromEntries(parts.map(part => [part.type, Number(part.value)]))
}

function EventCalendar({ utility }: { utility: UtilityProps }) {
  const labels = eventLabels()
  const today = localDateParts(new Date(), utility.locale)
  const [month, setMonth] = useState(() => new Date(today.year, today.month - 1, 1))
  const [selected, setSelected] = useState(today.day)
  const key = monthKey(month)
  const resource = useUtilityResource<EventCalendarItem[]>(
    `/v1/events/calendar?month=${key}`,
    labels.load_error,
  )
  const count = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate()
  const blanks = (new Date(month.getFullYear(), month.getMonth(), 1).getDay() + 6) % 7
  const selectedKey = dayKey(key, selected)
  const dayItems = (resource.data || []).filter(item => item.starts_on <= selectedKey && item.ends_on >= selectedKey)
  const weekdays = useMemo(() => Array.from({ length: 7 }, (_, index) => (
    new Intl.DateTimeFormat(utility.locale, { weekday: 'short' }).format(new Date(2024, 0, index + 1))
  )), [utility.locale])

  const move = (offset: number) => {
    setSelected(1)
    setMonth(current => new Date(current.getFullYear(), current.getMonth() + offset, 1))
  }

  return <section className="ru-calendar" aria-label={labels.calendar}>
    <header>
      <GlassButton size="sm" material="tinted" aria-label={labels.previous_month} onClick={() => move(-1)}>←</GlassButton>
      <h2>{month.toLocaleDateString(utility.locale, { month: 'long', year: 'numeric' })}</h2>
      <GlassButton size="sm" material="tinted" aria-label={labels.next_month} onClick={() => move(1)}>→</GlassButton>
    </header>
    <div className="ru-calendar-grid ru-calendar-grid--events">
      {weekdays.map(day => <span className="ru-calendar-weekday" key={day}>{day}</span>)}
      {Array.from({ length: blanks }, (_, index) => <span key={`blank-${index}`} aria-hidden="true" />)}
      {Array.from({ length: count }, (_, index) => index + 1).map(day => {
        const date = dayKey(key, day)
        const hasItems = (resource.data || []).some(item => item.starts_on <= date && item.ends_on >= date)
        return <button
          type="button"
          key={day}
          className={hasItems ? 'has-items' : ''}
          aria-pressed={selected === day}
          onClick={() => setSelected(day)}
        >{day}</button>
      })}
    </div>
    <h3>{new Date(month.getFullYear(), month.getMonth(), selected).toLocaleDateString(utility.locale, { dateStyle: 'full' })}</h3>
    {resource.loading && <p role="status">{commonLabel('loading')}</p>}
    {resource.error && <div className="ru-calendar-error"><Feedback>{resource.error}</Feedback><GlassButton size="md" material="tinted" onClick={() => void resource.load()}>{labels.retry}</GlassButton></div>}
    {!resource.loading && !resource.error && !dayItems.length && <p className="ru-muted">{labels.empty_day}</p>}
    {!resource.loading && !resource.error && Boolean(dayItems.length) && <ul className="ru-calendar-events">
      {dayItems.map(item => <li key={`${item.kind}-${item.slug}`}>
        <button type="button" onClick={() => utility.navigate({
          name: item.kind === 'event' ? 'event_show' : 'contest_show',
          params: { slug: item.slug },
        })}>{item.title}</button>
        {item.entry_deadline === selectedKey && <span>{labels.deadline}</span>}
      </li>)}
    </ul>}
  </section>
}

function EventDetail({ utility }: { utility: UtilityProps }) {
  const labels = eventLabels()
  const slug = utility.params.slug
  const [event, setEvent] = useState<EventDetailData | null>(null)
  const [contests, setContests] = useState<ContestSummary[]>([])
  const [page, setPage] = useState(0)
  const [more, setMore] = useState(false)
  const [loading, setLoading] = useState(true)
  const [refreshing, setRefreshing] = useState(false)
  const [error, setError] = useState('')
  const request = useRef<AbortController | null>(null)
  const generation = useRef(0)
  const busy = useRef(false)
  const routeSlug = useRef(slug)
  routeSlug.current = slug

  const load = useCallback(async (mode: 'next' | 'refresh' = 'next') => {
    if (busy.current) return
    if (mode === 'next' && page > 0 && !more) return
    request.current?.abort()
    const controller = new AbortController()
    request.current = controller
    const version = ++generation.current
    const isCurrent = () => !controller.signal.aborted && generation.current === version && routeSlug.current === slug
    const refreshingList = mode === 'refresh'
    const lastPage = refreshingList ? Math.max(1, page) : page + 1
    const firstPage = refreshingList ? 1 : lastPage
    let nextEvent = event
    let nextContests = refreshingList ? [] : contests
    let nextPage = firstPage - 1
    let hasMore = false
    busy.current = true
    setLoading(!event && !refreshingList)
    setRefreshing(refreshingList)
    setError('')
    try {
      for (let requestedPage = firstPage; requestedPage <= lastPage; requestedPage += 1) {
        const response = await AxiosAuth.get<{ data: EventDetailData; more: boolean }>(
          `v1/events/${encodeURIComponent(slug)}`,
          { params: { page: requestedPage }, signal: controller.signal },
        )
        if (!isCurrent()) return
        nextEvent = response.data.data
        nextContests = nextContests.concat(response.data.data.contests || [])
        nextPage = requestedPage
        hasMore = Boolean(response.data.more)
        if (!hasMore || requestedPage === lastPage) break
      }
      if (!isCurrent() || !nextEvent) return
      setEvent(nextEvent)
      setContests(nextContests)
      setPage(nextPage)
      setMore(hasMore)
    } catch (exception) {
      if (isCurrent()) setError(requestError(exception, labels.load_error))
    } finally {
      if (generation.current === version) {
        busy.current = false
        setLoading(false)
        setRefreshing(false)
      }
    }
  }, [contests, event, labels.load_error, more, page, slug])

  useEffect(() => {
    setEvent(null)
    setContests([])
    setPage(0)
    setMore(false)
    void load('refresh')
    return () => {
      request.current?.abort()
      generation.current += 1
      busy.current = false
    }
  }, [load, slug])

  return <main className="ru-page ru-events">
    <button type="button" className="ru-text-link" onClick={() => utility.navigate({ name: 'events_index' })}>{labels.heading}</button>
    {!event
      ? <UtilityState loading={loading} error={error} retry={() => void load('refresh')}>{null}</UtilityState>
      : <>
          {event.cover && <EventImage src={event.cover} alt={event.title} />}
          <p className="ru-meta">{labels[event.type] || event.type}{event.location ? ` · ${event.location}` : ''}</p>
          <h1 className="ru-title">{event.title}</h1>
          <div className="ru-timeline">
            <div><span>{labels.start}</span><strong>{dateLabel(event.starts_at, utility.locale)}</strong></div>
            <div><span>{labels.end}</span><strong>{dateLabel(event.ends_at, utility.locale)}</strong></div>
          </div>
          {event.description && <p className="ru-prose">{event.description}</p>}
          {event.registration_url && <a className="ru-primary-link" href={event.registration_url} target="_blank" rel="noopener noreferrer">{labels.register}</a>}
          <section className="ru-section">
            <header><h2>{labels.contests}</h2>{page > 0 && <GlassButton size="sm" material="tinted" disabled={refreshing} onClick={() => void load('refresh')}>{refreshing ? commonLabel('loading') : commonLabel('refresh')}</GlassButton>}</header>
            {error && <Feedback>{error}</Feedback>}
            <div className="ru-event-grid">
              {contests.map(contest => <button type="button" className="ru-event-card" key={contest.slug} onClick={() => utility.navigate({ name: 'contest_show', params: { slug: contest.slug } })}>
                <EventImage src={contest.cover || event.cover} alt="" />
                <span className="ru-event-card__copy"><small>{labels[contest.status] || contest.status}</small><strong>{contest.title}</strong><time>{dateLabel(contest.starts_at, utility.locale)}</time></span>
              </button>)}
            </div>
            {!contests.length && !loading && !error && <p className="ru-state">{labels.empty_contests}</p>}
            {more && <div className="ru-pager"><GlassButton size="md" material="tinted" disabled={loading || refreshing} onClick={() => void load()}>
              {loading ? commonLabel('loading') : labels.more}
            </GlassButton></div>}
          </section>
        </>}
  </main>
}

function ContestDetail({ utility }: { utility: UtilityProps }) {
  const labels = eventLabels()
  const slug = utility.params.slug
  const path = `v1/contests/${encodeURIComponent(slug)}`
  const contestResource = useUtilityResource<Contest>(`/${path}`, labels.load_error)
  const contest = contestResource.data
  const [tab, setTab] = useState('entries')
  const [submissionOpen, setSubmissionOpen] = useState(false)
  const entries = useUtilityPages<ContestEntry>(`${path}/entries`, labels.load_error, Boolean(contest && tab === 'entries'))
  const rankings = useUtilityPages<ContestRanking>(`${path}/rankings`, labels.load_error, Boolean(contest && tab === 'ranking'))
  const eligiblePosts = useUtilityPages<EligiblePost>(`${path}/eligible-posts`, labels.load_error, submissionOpen)
  const judges = useUtilityPages<JudgeEntry>(`${path}/judge`, labels.load_error, Boolean(contest?.is_judge && tab === 'judge'))
  const action = useUtilityAction(labels.action_error)
  const [postId, setPostId] = useState('')
  const [entryTitle, setEntryTitle] = useState('')
  const refreshInProgress = useRef(false)
  const channelEvent = '.contest.results.changed'

  useEffect(() => {
    if (contest && !contest.is_judge && tab === 'judge') setTab('entries')
  }, [contest, tab])

  const refresh = useCallback(async () => {
    if (document.hidden || action.busy || refreshInProgress.current || !contest || contest.status === 'completed') return
    refreshInProgress.current = true
    try {
      const updated = await contestResource.load(true)
      if (!updated) return
      if (tab === 'entries') await entries.load('refresh')
      if (tab === 'ranking') await rankings.load('refresh')
      if (tab === 'judge') await judges.load('refresh')
    } finally {
      refreshInProgress.current = false
    }
  }, [action.busy, contest, contestResource.load, entries.load, judges.load, rankings.load, tab])

  useEffect(() => {
    if (!contest) return
    const channelName = `contests.${slug}`
    const channel = utilityWindow.ColibriBRD?.channel(channelName)
    channel?.listen(channelEvent, refresh)
    const timer = window.setInterval(() => void refresh(), 6000)
    const onVisibilityChange = () => {
      if (!document.hidden) void refresh()
    }
    document.addEventListener('visibilitychange', onVisibilityChange)
    return () => {
      window.clearInterval(timer)
      document.removeEventListener('visibilitychange', onVisibilityChange)
      channel?.stopListening(channelEvent, refresh)
      utilityWindow.ColibriBRD?.leaveChannel(channelName)
    }
  }, [contest?.status, refresh, slug])

  const submitEntry = async (formEvent: React.FormEvent<HTMLFormElement>) => {
    formEvent.preventDefault()
    if (!contest?.signed_in) {
      eventRequestSignIn()
      return
    }
    if (!contest?.accepts_entries || contest.my_entries.length >= contest.max_entries_per_user || !postId || !entryTitle.trim()) return
    const result = await action.run(signal => eventRequest(`${path}/entries`, {
      method: 'post',
      data: { post_id: Number(postId), title: entryTitle.trim() },
      signal,
    }))
    if (!result.ok) return
    setSubmissionOpen(false)
    setEntryTitle('')
    setPostId('')
    await contestResource.load(true)
    await eligiblePosts.load('refresh')
  }

  const withdraw = async (entry: Contest['my_entries'][number]) => {
    if (entry.status === 'disqualified' || !contest?.accepts_entries || !window.confirm(labels.withdraw_confirm)) return
    const result = await action.run(signal => eventRequest(`${path}/entries/${entry.id}`, {
      method: 'delete',
      signal,
    }))
    if (!result.ok) return
    await contestResource.load(true)
    await entries.load('refresh')
  }

  const vote = async (entry: ContestEntry) => {
    if (!contest?.signed_in) {
      eventRequestSignIn()
      return
    }
    const result = await action.run(signal => eventRequest(`${path}/entries/${entry.id}/vote`, {
      method: entry.voted ? 'delete' : 'put',
      signal,
    }))
    if (result.ok) await entries.load('refresh')
  }

  const timeline = contest ? [
    [labels.start, contest.starts_at],
    [labels.deadline, contest.entry_deadline],
    [labels.end, contest.ends_at],
  ] : []
  const scoreFormat = useMemo(() => new Intl.NumberFormat(utility.locale, { maximumFractionDigits: 5 }), [utility.locale])
  const canSubmit = Boolean(
    contest?.signed_in
    && contest.accepts_entries
    && contest.my_entries.length < contest.max_entries_per_user,
  )

  return <main className="ru-page ru-events">
    {contest
      ? <>
          <button type="button" className="ru-text-link" onClick={() => utility.navigate({ name: 'event_show', params: { slug: contest.event.slug } })}>{contest.event.title}</button>
          {contest.cover && <EventImage src={contest.cover} alt={contest.title} />}
          <p className="ru-meta">{labels[contest.status] || contest.status}</p>
          <h1 className="ru-title">{contest.title}</h1>
          {contest.brief && <p className="ru-prose">{contest.brief}</p>}
          <div className="ru-timeline">{timeline.map(([label, date]) => <div key={label}><span>{label}</span><strong>{dateLabel(date, utility.locale)}</strong></div>)}</div>
          {contest.rules && <details className="ru-rules"><summary>{labels.rules}</summary><p>{contest.rules}</p></details>}

          {(contest.accepts_entries || contest.my_entries.length > 0) && contest.signed_in && <section className="ru-section">
            <header><h2>{labels.own_entries} <small>{contest.my_entries.length}/{contest.max_entries_per_user}</small></h2>
              {canSubmit && <GlassButton
                size="md"
                material="tinted"
                disabled={action.busy}
                aria-expanded={submissionOpen}
                onClick={() => {
                  setSubmissionOpen(open => !open)
                  if (!submissionOpen && eligiblePosts.state.page === 0) void eligiblePosts.load('refresh')
                }}
              >{submissionOpen ? labels.cancel : labels.submit}</GlassButton>}
            </header>
            {submissionOpen && canSubmit && <form className="ru-entry-form" onSubmit={event => void submitEntry(event)}>
              <GlassSelect
                label={labels.post}
                options={eligiblePosts.state.items.map(post => ({ value: String(post.id), label: post.label || `${labels.post} · ${post.hash}` }))}
                value={postId}
                onValueChange={setPostId}
                placeholder={labels.choose_post}
              />
              <GlassInput value={entryTitle} onValueChange={setEntryTitle} maxLength={255} placeholder={labels.title} size="md" material="tinted" className="w-full" />
              {eligiblePosts.state.error && <Feedback>{eligiblePosts.state.error}</Feedback>}
              {eligiblePosts.state.loading && <p role="status">{commonLabel('loading')}</p>}
              {!eligiblePosts.state.loading && !eligiblePosts.state.items.length && eligiblePosts.state.page > 0 && <p className="ru-muted">{labels.empty_posts}</p>}
              {eligiblePosts.state.more && <GlassButton size="sm" material="tinted" type="button" disabled={eligiblePosts.state.loading} onClick={() => void eligiblePosts.load()}>{labels.more}</GlassButton>}
              <GlassButton size="md" material="tinted" type="submit" disabled={action.busy || !postId || !entryTitle.trim()}>{action.busy ? commonLabel('loading') : labels.submit}</GlassButton>
            </form>}
            {contest.my_entries.map(entry => <div className="ru-own-entry" key={entry.id}>
              <span><strong>{entry.title}</strong><small>{labels[entry.status] || entry.status}</small></span>
              {contest.accepts_entries && <GlassButton
                size="sm"
                material="tinted"
                disabled={action.busy || entry.status === 'disqualified'}
                onClick={() => void withdraw(entry)}
              >{labels.withdraw}</GlassButton>}
            </div>)}
          </section>}

          {!contest.signed_in && (contest.accepts_entries || contest.accepts_votes) && <GlassButton size="md" material="tinted" onClick={eventRequestSignIn}>{labels.sign_in}</GlassButton>}
          {action.error && <Feedback>{action.error}</Feedback>}
          <div className="ru-toolbar">
            <GlassTabs
              aria-label={labels.contests}
              value={tab}
              onValueChange={setTab}
              options={[
                { value: 'entries', label: labels.entries },
                { value: 'ranking', label: labels.ranking },
                ...(contest.is_judge ? [{ value: 'judge', label: labels.judge }] : []),
              ]}
              size="md"
            />
            <GlassButton size="md" material="tinted" disabled={action.busy || refreshInProgress.current} onClick={() => void refresh()}>
              {commonLabel('refresh')}
            </GlassButton>
          </div>
          {tab === 'entries' && <section className="ru-section">
            {entries.state.error && <Feedback>{entries.state.error}</Feedback>}
            <div className="ru-event-grid">
              {entries.state.items.map(entry => <article className="ru-event-card ru-entry-card" key={entry.id}>
                <EventImage src={entry.cover} alt="" />
                <div className="ru-event-card__copy">
                  <button type="button" className="ru-entry-title" onClick={() => utility.navigate({ name: 'publication_index', params: { hash_id: entry.post_hash } })}>{entry.title}</button>
                  <small>{entry.author}</small>
                  <div className="ru-entry-card__actions"><span>{labels.votes} {entry.public_votes}</span>
                    {contest.accepts_votes && <GlassButton size="sm" material="tinted" disabled={action.busy} aria-pressed={entry.voted} onClick={() => void vote(entry)}>{entry.voted ? labels.unvote : labels.vote}</GlassButton>}
                  </div>
                </div>
              </article>)}
            </div>
            {entries.state.loading && entries.state.page === 0 && <p role="status">{commonLabel('loading')}</p>}
            {!entries.state.loading && entries.state.page > 0 && !entries.state.items.length && <p className="ru-state">{labels.empty_entries}</p>}
            {entries.state.more && <Pager state={entries.state} label={labels.more} onLoad={() => void entries.load()} />}
            {entries.state.error && <GlassButton size="md" material="tinted" onClick={() => void entries.load(entries.state.page ? 'next' : 'refresh')}>{labels.retry}</GlassButton>}
          </section>}
          {tab === 'ranking' && <section className="ru-section">
            <p className="ru-muted">{contest.status === 'completed' ? labels.locked : labels.live} · {labels.judge_weight} {contest.judge_weight}%</p>
            {rankings.state.error && <Feedback>{rankings.state.error}</Feedback>}
            <div className="ru-table-wrap"><table className="ru-ranking-table">
              <thead><tr><th>{labels.rank}</th><th>{labels.title}</th><th>{labels.judge_score}</th><th>{labels.votes}</th><th>{labels.combined}</th></tr></thead>
              <tbody>{rankings.state.items.map(row => <tr key={row.id}>
                <td>{row.rank ?? '—'}</td><th>{row.title}</th>
                <td>{scoreFormat.format(Number(row.judge_score || 0))}</td>
                <td>{row.public_votes}</td>
                <td>{scoreFormat.format(Number(row.combined_score || 0))}</td>
              </tr>)}</tbody>
            </table></div>
            {rankings.state.loading && rankings.state.page === 0 && <p role="status">{commonLabel('loading')}</p>}
            {!rankings.state.loading && rankings.state.page > 0 && !rankings.state.items.length && <p className="ru-state">{labels.empty_entries}</p>}
            {rankings.state.more && <Pager state={rankings.state} label={labels.more} onLoad={() => void rankings.load()} />}
            {rankings.state.error && <GlassButton size="md" material="tinted" onClick={() => void rankings.load(rankings.state.page ? 'next' : 'refresh')}>{labels.retry}</GlassButton>}
          </section>}
          {tab === 'judge' && contest.is_judge && <JudgePanel
            labels={labels}
            entries={judges.state}
            open={contest.accepts_scores}
            onLoadMore={() => judges.load()}
            onRetry={() => judges.load(judges.state.page ? 'next' : 'refresh')}
            onSave={async (entry, score, comment) => {
              const result = await action.run(signal => eventRequest(`${path}/judge/${entry.id}`, {
                method: 'put',
                data: { score, comment },
                signal,
              }))
              if (result.ok) {
                await judges.load('refresh')
                await rankings.load('refresh')
              }
              return result.ok
            }}
          />}
        </>
      : <UtilityState loading={contestResource.loading} error={contestResource.error} retry={() => void contestResource.load()}>{null}</UtilityState>}
  </main>
}

function Pager<T>({ state, label, onLoad }: {
  state: { loading: boolean }
  label: string
  onLoad: () => void
}) {
  return <div className="ru-pager"><GlassButton size="md" material="tinted" disabled={state.loading} onClick={onLoad}>
    {state.loading ? commonLabel('loading') : label}
  </GlassButton></div>
}

function eventRequestSignIn() {
  const fullPath = window.location.pathname + window.location.search + window.location.hash
  utilityWindow.__t
  import('@/kernel/events/bus/index.js').then(({ colibriEventBus }) => {
    colibriEventBus.emit('auth-gate:request', { returnTo: fullPath })
  })
}

export { ContestDetail, EventCalendar, EventDetail, EventsPage }
