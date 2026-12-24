import { useEffect, useId, useRef, useState } from 'react'
import type { FormEvent } from 'react'
import { GlassDialog, GlassDialogContent, GlassDialogDescription, GlassDialogTitle } from '@glass/glass-dialog'
import { AxiosAuth } from '@/kernel/services/axios/index.js'
import type { StudioText, Word } from './copy'
import type { CalendarMeta, Item, Stage } from './model'
import { dateLabel, datetimeField, deviceZone, errorMessage, isoDay, postKey, safeHref, studioApi, useStudioResource, zonedTime } from './model'
import { Action, Badge, Empty, Icon, Link, Pager, postIcon, SectionTitle, State, Status } from './ui'
import type { Glyph, Navigate } from './ui'

type Intent = { item: Item; action: 'edit' | 'reschedule' | 'publishNow' | 'cancelSchedule' }
type Props = { locale: string; zone: string; revision: number; t: StudioText; navigate: Navigate; compose: (section?: string) => void; refresh: () => void }
const stages: Stage[] = ['all', 'published', 'scheduled', 'drafts']
const hint: Record<Intent['action'], Word> = { edit: 'editHint', reschedule: 'rescheduleHint', publishNow: 'publishHint', cancelSchedule: 'cancelHint' }

function ManagePost({ intent, t, onClose, onSave }: { intent: Intent; t: StudioText; onClose: () => void; onSave: (changed?: boolean) => void }) {
  const { action, item } = intent
  const isEdit = action === 'edit'
  const rescheduling = action === 'reschedule'
  const canConfirm = isEdit || rescheduling
  const fieldId = useId()
  const formId = useId()
  const [field, setField] = useState(rescheduling ? datetimeField(item.scheduled_at) : '')
  const [loading, setLoading] = useState(isEdit)
  const [loadError, setLoadError] = useState('')
  const [generation, setGeneration] = useState(0)
  const [sending, setSending] = useState(false)
  const [error, setError] = useState('')
  const inFlight = useRef(false)
  const operation = useRef<AbortController | null>(null)

  useEffect(() => {
    if (!isEdit) return
    const controller = new AbortController()
    setLoading(true)
    setLoadError('')
    AxiosAuth.get(`${studioApi}/posts/${item.id}`, { signal: controller.signal }).then(({ data }) => {
      if (!controller.signal.aborted) { setField(String(data.data.content ?? '')); setLoading(false) }
    }).catch(failure => {
      if (!controller.signal.aborted) { setLoadError(errorMessage(failure, 'unavailable')); setLoading(false) }
    })
    return () => controller.abort()
  }, [isEdit, item.id, generation])

  useEffect(() => () => operation.current?.abort(), [])

  async function save(event: FormEvent) {
    event.preventDefault()
    if (inFlight.current || loading || loadError) return
    setError('')
    const at = rescheduling ? new Date(field) : null
    if (at && (!Number.isFinite(at.getTime()) || at.getTime() <= Date.now())) { setError(t('dateError')); return }
    const controller = new AbortController()
    operation.current = controller
    inFlight.current = true
    setSending(true)
    try {
      const options = { signal: controller.signal }
      if (isEdit) await AxiosAuth.patch(`/post/editor/${item.id}`, { content: field }, options)
      else if (at) await AxiosAuth.patch(`${studioApi}/posts/${item.id}/schedule`, { scheduled_at: at.toISOString() }, options)
      else {
        const { data } = await AxiosAuth.post(`/v1/creator/posts/${item.id}/${action === 'publishNow' ? 'publish-now' : 'cancel-schedule'}`, {}, options)
        if (action === 'publishNow' && data?.data === null) {
          if (!controller.signal.aborted) onSave(true)
          return
        }
      }
      if (!controller.signal.aborted) onSave()
    } catch (failure) {
      if (!controller.signal.aborted) setError(errorMessage(failure, t('failed')))
    } finally {
      if (!controller.signal.aborted) { inFlight.current = false; setSending(false) }
    }
  }

  return <GlassDialog open onOpenChange={open => { if (!open && !inFlight.current) onClose() }}>
    <GlassDialogContent className="cs-dialog">
      <GlassDialogTitle>{t(action)}</GlassDialogTitle>
      <GlassDialogDescription>{t(hint[action])}</GlassDialogDescription>
      <form id={formId} className="cs-dialog-form" onSubmit={save}>
        {isEdit && !loading && !loadError && <><label htmlFor={fieldId}>{t('text')}</label><textarea id={fieldId} value={field} onChange={event => setField(event.target.value)} rows={7} disabled={sending} /></>}
        {rescheduling && <><label htmlFor={fieldId}>{t('date')} <span>· {deviceZone()}</span></label><input id={fieldId} type="datetime-local" value={field} onChange={event => setField(event.target.value)} disabled={sending} required /></>}
        {!canConfirm && <p className="cs-dialog-subject">{item.title || item.excerpt || t('untitled')}</p>}
        <Status pending={loading} error={loadError} retry={() => setGeneration(value => value + 1)} t={t} />
        {error && <p className="cs-form-error" role="alert">{error}</p>}
      </form>
      <div className="cs-dialog-actions">
        <button type="button" className="cs-button cs-button--subtle" disabled={sending} onClick={onClose}>{t('close')}</button>
        <button type="submit" form={formId} className="cs-button cs-primary" disabled={loading || sending || Boolean(loadError)}>{sending ? t('updating') : t(canConfirm ? 'save' : action)}</button>
      </div>
    </GlassDialogContent>
  </GlassDialog>
}

function useActions(props: Props) {
  const [intent, setIntent] = useState<Intent | null>(null)
  const [notice, setNotice] = useState('')
  const launcher = useRef<HTMLElement | null>(null)
  const open = (item: Item, action: Intent['action'], element: HTMLElement) => {
    launcher.current = element
    setNotice('')
    setIntent({ item, action })
  }
  const close = () => {
    setIntent(null)
    const trigger = launcher.current
    requestAnimationFrame(() => trigger?.isConnected && trigger.focus())
  }
  return {
    open,
    dialog: intent && <ManagePost key={`${postKey(intent.item)}:${intent.action}`} intent={intent} t={props.t} onClose={close} onSave={changed => { close(); setNotice(props.t(changed ? 'stateChanged' : 'done')); props.refresh() }} />,
    notice: notice && <p className="cs-update" role="status"><Icon name="check" />{notice}</p>,
  }
}

function ItemActions({ item, t, navigate, compose, open }: Pick<Props, 't' | 'navigate' | 'compose'> & { item: Item; open: ReturnType<typeof useActions>['open'] }) {
  const buttons: { action: Intent['action']; show: boolean; icon: Glyph }[] = [
    { action: 'edit', show: item.can_edit, icon: 'edit' },
    { action: 'reschedule', show: item.can_reschedule, icon: 'calendarCheck' },
    { action: 'publishNow', show: item.can_publish, icon: 'send' },
    { action: 'cancelSchedule', show: item.can_cancel, icon: 'close' },
  ]
  const href = safeHref(item.url)
  return <div className="cs-row-actions" aria-label={t('actions')} role="group">
    {item.can_resume && <button type="button" className="cs-button cs-button--subtle" onClick={() => compose()}>{t('resume')}</button>}
    {href && <Link href={href} navigate={navigate} className="cs-button cs-button--icon cs-view-post"><Icon name="external" /><span className="cs-sr-only">{t('view')}</span></Link>}
    {buttons.filter(button => button.show).map(({ action, icon }) => <button key={action} className="cs-button cs-button--icon" type="button" onClick={event => open(item, action, event.currentTarget)} title={t(action)} aria-label={t(action)}><Icon name={icon} size={16} /></button>)}
  </div>
}

function PostRows({ items, locale, zone, t, navigate, compose, open }: Pick<Props, 't' | 'locale' | 'zone' | 'navigate' | 'compose'> & { items: Item[]; open: ReturnType<typeof useActions>['open'] }) {
  const format = new Intl.NumberFormat(locale, { notation: 'compact', maximumFractionDigits: 1 })
  return <div className="cs-posts" role="table" aria-label={t('content')}>
    <div className="cs-posts-head" role="row"><span role="columnheader">{t('content')}</span><span role="columnheader">{t('status')}</span><span role="columnheader">{t('date')}</span><span role="columnheader">{t('metrics')}</span><span role="columnheader">{t('actions')}</span></div>
    {items.map(item => {
      const href = safeHref(item.url)
      const type = postIcon(item)
      const title = item.title || item.excerpt || t('untitled')
      return <div className="cs-post-row" data-kind={item.kind} role="row" key={postKey(item)}>
        <div className="cs-post-name" role="cell"><span className="cs-symbol"><Icon name={type} size={21} /></span><div title={title}>{href ? <Link href={href} navigate={navigate} className="cs-item-title" >{title}</Link> : <strong className="cs-item-title">{title}</strong>}
          {item.excerpt && item.excerpt !== title ? <small title={item.excerpt}>{item.excerpt}</small> : item.media_count > 0 ? <small>{format.format(item.media_count)} {t('attachments')}</small> : null}
        </div></div>
        <div role="cell"><Badge item={item} t={t} /></div>
        <div className="cs-post-time" role="cell">{item.date ? <time dateTime={item.timestamp || item.date}>{dateLabel(item.date, locale)}{item.timestamp && <small>{zonedTime(item.timestamp, locale, zone)}</small>}</time> : '—'}</div>
        <div className="cs-post-metrics" role="cell">{item.kind === 'published' ? ([['eye', 'views'], ['heart', 'likes'], ['comments', 'comments']] as const).map(([icon, metric]) => <span key={metric} title={`${t(metric)}: ${item[metric]}`}><Icon name={icon} size={14} /><span className="cs-sr-only">{t(metric)}: </span>{format.format(item[metric])}</span>) : <span>—</span>}</div>
        <div role="cell"><ItemActions item={item} t={t} navigate={navigate} compose={compose} open={open} /></div>
      </div>
    })}
  </div>
}

export function ContentLibrary(props: Props & { stage?: string }) {
  const { t, stage, revision, refresh, navigate, compose, locale } = props
  const filter: Stage = stages.includes(stage as Stage) ? stage as Stage : 'all'
  const filterName = useId()
  const [search, setSearch] = useState('')
  const [term, setTerm] = useState('')
  const [sort, setSort] = useState('recent')
  const [paging, setPaging] = useState({ filter, page: 1 })
  const page = paging.filter === filter ? paging.page : 1
  const setPage = (next: number) => setPaging({ filter, page: next })
  useEffect(() => {
    const timeout = window.setTimeout(() => { setTerm(search.trim()); setPaging(previous => ({ ...previous, page: 1 })) }, 250)
    return () => window.clearTimeout(timeout)
  }, [search])
  const query = new URLSearchParams({ stage: filter, page: String(page), sort, ...(term ? { q: term } : {}) })
  const resource = useStudioResource<Item[]>(`/library?${query}`, revision)
  const actions = useActions(props)
  const meta = resource.result?.meta
  useEffect(() => {
    if (meta && !resource.pending && page > meta.last_page) setPaging({ filter, page: Math.max(1, meta.last_page) })
  }, [meta, resource.pending, filter, page])
  return <section className="cs-panel cs-library">
    <div className="cs-library-bar">
      <div role="radiogroup" aria-label={t('status')} className="cs-filters">{stages.map(value => <label key={value} className="cs-filter"><input type="radio" name={filterName} value={value} checked={filter === value} onChange={() => {
        setPaging({ filter: value, page: 1 })
        navigate(value === 'all' ? '/creator/content' : `/creator/content?stage=${value}`)
      }} /><span>{t(value)}</span></label>)}</div>
      <div className="cs-library-tools">
        <label className="cs-search"><Icon name="search" /><input type="search" maxLength={120} aria-label={t('search')} placeholder={t('search')} value={search} onChange={event => setSearch(event.target.value)} /></label>
        <label className="cs-sort"><span className="cs-sr-only">{t('sort')}</span><select value={sort} onChange={event => { setSort(event.target.value); setPage(1) }}><option value="recent">{t('recent')}</option><option value="oldest">{t('oldest')}</option><option value="views">{t('viewsSort')}</option></select></label>
      </div>
    </div>
    {actions.notice}
    <State resource={resource} retry={refresh} t={t}>{({ data, meta }) => <>
      {meta && <p className="cs-results">{new Intl.NumberFormat(locale).format(meta.total)} {t('results')}</p>}
      {data.length ? <PostRows items={data} {...props} open={actions.open} /> : <Empty icon="content" title={t(term ? 'noResults' : 'noContent')} detail={t(term ? 'filterHint' : 'contentHint')}>{!term && <Action icon="plus" onClick={() => compose()}>{t('newPost')}</Action>}</Empty>}
      {meta && <Pager meta={meta} page={page} setPage={setPage} t={t} pending={resource.pending} />}
    </>}</State>
    {actions.dialog}
  </section>
}

function monthAt(month: string, offset: number) {
  const date = new Date(`${month}-01T12:00:00Z`)
  date.setUTCMonth(date.getUTCMonth() + offset)
  return date.toISOString().slice(0, 7)
}

export function Calendar(props: Props) {
  const { t, revision, refresh, locale, zone } = props
  const today = isoDay(new Date(), zone)
  const thisMonth = today.slice(0, 7)
  const [month, setMonth] = useState(thisMonth)
  const [selected, setSelected] = useState(today)
  const [page, setPage] = useState(1)
  const resource = useStudioResource<Item[], CalendarMeta>(`/calendar?month=${month}&date=${selected}&page=${page}`, revision)
  const actions = useActions(props)
  const meta = resource.result?.meta
  const [monthCache, setMonthCache] = useState<{ month: string; counts: Record<string, number> } | null>(null)
  useEffect(() => {
    if (meta) setMonthCache({ month: meta.month, counts: meta.day_counts })
    if (meta && !resource.pending && page > meta.last_page) setPage(Math.max(1, meta.last_page))
  }, [meta, page, resource.pending])
  const counts = meta?.day_counts ?? (monthCache?.month === month ? monthCache.counts : {})
  const first = new Date(`${month}-01T12:00:00Z`)
  const offset = (first.getUTCDay() + 6) % 7
  const days = new Date(Date.UTC(first.getUTCFullYear(), first.getUTCMonth() + 1, 0)).getUTCDate()
  const week = Array.from({ length: 7 }, (_, index) => dateLabel(`2026-06-0${index + 1}`, locale, { weekday: 'short' })) // 1 June 2026 was a Monday.
  const select = (date: string) => { setSelected(date); setPage(1) }
  const changeMonth = (next: string) => { setMonth(next); select(next === thisMonth ? today : `${next}-01`) }
  return <div className="cs-calendar-layout">
    <section className="cs-panel cs-calendar">
      <div className="cs-calendar-bar">
        <h2>{dateLabel(`${month}-01`, locale, { year: 'numeric', month: 'long' })}</h2>
        <div className="cs-calendar-nav">
          <button type="button" className="cs-button cs-button--subtle" onClick={() => changeMonth(thisMonth)}>{t('today')}</button>
          <button type="button" className="cs-button cs-button--icon" onClick={() => changeMonth(monthAt(month, -1))} disabled={month <= monthAt(thisMonth, -24)} title={t('previousMonth')} aria-label={t('previousMonth')}><Icon name="previous" /></button>
          <button type="button" className="cs-button cs-button--icon" onClick={() => changeMonth(monthAt(month, 1))} disabled={month >= monthAt(thisMonth, 12)} title={t('nextMonth')} aria-label={t('nextMonth')}><Icon name="chevron" /></button>
        </div>
      </div>
      <div className="cs-week">{week.map((day, index) => <span key={index}>{day}</span>)}</div>
      <div className="cs-month">
        {Array.from({ length: Math.ceil((offset + days) / 7) * 7 }, (_, index) => {
          const day = index - offset + 1
          if (day < 1 || day > days) return <span className="cs-day cs-day--padding" aria-hidden="true" key={`pad:${index}`} />
          const date = `${month}-${String(day).padStart(2, '0')}`
          const count = counts[date] || 0
          return <button type="button" key={date} className={`cs-day${date === today ? ' is-today' : ''}`} aria-pressed={selected === date} aria-current={date === today ? 'date' : undefined} aria-label={`${dateLabel(date, locale, { month: 'long', day: 'numeric', weekday: 'long' })}${count ? `, ${count} ${t('results')}` : ''}`} onClick={() => select(date)}><span>{day}</span>{count > 0 && <small>{count > 99 ? '99+' : count}</small>}</button>
        })}
      </div>
      <div className="cs-calendar-foot"><p className="cs-zone"><Icon name="clock" size={15} />{t('zone')}: {meta?.timezone || zone}</p><p className="cs-calendar-key"><i aria-hidden="true" />{t('calendarCount')}</p></div>
    </section>
    <section className="cs-panel cs-agenda" aria-label={t('agenda')}>
      <SectionTitle title={t('agenda')} detail={dateLabel(selected, locale, { month: 'long', day: 'numeric', weekday: 'long' })} />
      {actions.notice}
      <State resource={resource} retry={refresh} t={t}>{({ data, meta }) => <>
        {data.length ? <div className="cs-agenda-rows">{data.map(item => <article key={postKey(item)}>
          <div className="cs-agenda-time"><Badge item={item} t={t} />{item.timestamp && <time dateTime={item.timestamp}>{zonedTime(item.timestamp, locale, meta?.timezone || zone)}</time>}</div>
          <h3>{item.title || item.excerpt || t('untitled')}</h3>
          {item.publication_rejection?.message && <p className="cs-publication-rejection" role="alert">{item.publication_rejection.message}</p>}
          <ItemActions item={item} {...props} open={actions.open} />
        </article>)}</div> : <Empty icon="calendar" title={t('emptyDay')} />}
        {meta && <Pager meta={meta} page={page} setPage={setPage} t={t} pending={resource.pending} />}
      </>}</State>
    </section>
    {actions.dialog}
  </div>
}
