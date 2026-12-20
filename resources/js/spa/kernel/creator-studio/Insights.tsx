import React, { useEffect, useId, useMemo, useState, type MouseEvent } from 'react'
import { AxiosAuth } from '@/kernel/services/axios/index.js'
import { PublicationHeatmap, TrendChart } from './AnalyticsCharts'
import { analyticsLocale, ranges, type AnalyticsLocale, type Coverage, type Measure, type Metric, type Range, type Report, type View } from './analytics-data'
import { Icon } from './icons'
import './insights.css'

export type Props = { locale: string }
type ReportState = { range: Range; status: 'loading' | 'error' } | { range: Range; status: 'ready'; report: Report }
const endpoint = 'v1/creator/analytics'
const kpis: Metric[] = ['views', 'profile_views', 'engagements', 'followers_delta']
const views: View[] = ['reach', 'interactions', 'audience', 'details']
const measures: Record<Exclude<View, 'details'>, Measure[]> = {
    reach: ['views', 'profile_views', 'posts_count'],
    interactions: ['engagements', 'likes', 'comments', 'shares', 'engagement_rate'],
    audience: ['followers_delta', 'profile_views'],
}

function useReport(range: Range) {
    const [state, setState] = useState<ReportState>({ range, status: 'loading' })
    const [requestId, setRequestId] = useState(0)

    useEffect(() => {
        const controller = new AbortController()
        setState({ range, status: 'loading' })
        void AxiosAuth.get<{ data: Report }>(endpoint, { params: { days: range }, signal: controller.signal })
            .then(({ data }) => {
                const report = data?.data
                if (report?.days !== range || report.daily?.length !== range || report.comparison?.daily?.length !== range || !report.coverage || !report.comparison.coverage || !Array.isArray(report.publication_slots)) {
                    throw new Error('Unexpected analytics response')
                }
                if (!controller.signal.aborted) setState({ range, status: 'ready', report })
            })
            .catch(() => { if (!controller.signal.aborted) setState({ range, status: 'error' }) })
        return () => controller.abort()
    }, [range, requestId])

    const retry = () => {
        setState({ range, status: 'loading' })
        setRequestId(id => id + 1)
    }
    return { state: state.range === range ? state : { range, status: 'loading' } as const, retry }
}

function ReportStateMessage({ state, retry, format }: { state: 'loading' | 'error'; retry: () => void; format: AnalyticsLocale }) {
    const { t } = format
    return state === 'loading' ? <div className="cs-panel cs-an-state" role="status"><span className="cs-an-loader" aria-hidden="true" />{t.loading}</div> :
        <div className="cs-panel cs-an-state" role="alert"><Icon name="info" /><span>{t.loadError}</span><button type="button" className="cs-button cs-secondary" onClick={retry}>{t.retry}</button></div>
}

function CoveragePill({ coverage, format }: { coverage: Coverage; format: AnalyticsLocale }) {
    return <span className="cs-an-coverage-pill" data-state={coverage.status}><i aria-hidden="true" />{format.t.coverageDays(format.number(coverage.covered_days), format.number(coverage.total_days))}</span>
}

function CoverageNotice({ report, format, compact = false }: { report: Report; format: AnalyticsLocale; compact?: boolean }) {
    const { t } = format
    const { coverage, comparison } = report
    return <aside className="cs-an-coverage" aria-label={t.coverageLabel}>
        <Icon name="info" />
        <div>
            <p>{t.cutoff} {coverage.status === 'unavailable' ? t.emptyNote : coverage.status === 'partial' ? t.partialNote : ''}{!comparison.comparable && !compact ? ` ${t.compareNote}` : ''}</p>
            {!compact && <div className="cs-an-coverage-dates"><span><strong>{t.current}</strong> {format.range(report)} <CoveragePill coverage={coverage} format={format} /></span><span><strong>{t.previous}</strong> {format.range(comparison)} <CoveragePill coverage={comparison.coverage} format={format} /></span></div>}
        </div>
    </aside>
}

function Kpis({ report, format }: { report: Report; format: AnalyticsLocale }) {
    const { t } = format
    return <div className="cs-panel cs-an-kpis">{kpis.map(metric => {
        const hasData = report.coverage.covered_days > 0
        const amount = hasData ? report.totals[metric] : null
        const diff = report.comparison.changes[metric]
        return <article className="cs-an-kpi" key={metric}>
            <p className="cs-an-kpi-value">{format.value(amount, metric)}</p>
            <h3>{t.metrics[metric]}</h3>
            <p className="cs-an-kpi-delta">
                {diff.absolute === null ? <span>{t.noComparison}</span> : <><strong data-direction={Math.sign(diff.absolute)}>{diff.relative === null || metric === 'followers_delta' ? format.signed(diff.absolute) : format.change(diff.relative)}</strong><span>{t.previousDays(format.number(report.days))}</span></>}
            </p>
        </article>
    })}</div>
}

function TopPosts({ report, format, compact = false }: { report: Report; format: AnalyticsLocale; compact?: boolean }) {
    const { t } = format
    const heading = useId()
    const rows = report.top_posts.slice(0, compact ? 3 : 10)
    return <section className="cs-panel cs-an-panel cs-an-top" aria-labelledby={heading}>
        <header className="cs-an-panel-head"><div><h3 id={heading}>{t.topPosts}</h3><p>{t.ranking}</p></div></header>
        {rows.length === 0 ? <p className="cs-an-empty">{report.coverage.covered_days > 0 ? t.noPosts : t.emptyNote}</p> : <ol>
            {rows.map((post, index) => <li key={post.id}>
                <span className="cs-an-rank" aria-hidden="true">{format.number(index + 1)}</span>
                <div className="cs-an-post-title"><a href={`/publication/${encodeURIComponent(post.hash_id)}`} title={post.untitled ? t.untitled : post.title}>{post.untitled ? t.untitled : post.title}<Icon name="northEast" /></a><small>{t.engagementsCount(format.number(post.engagement))}</small></div>
                <span className="cs-an-post-count">{t.viewsCount(format.number(post.views))}</span>
            </li>)}
        </ol>}
    </section>
}

function DailyTable({ report, format }: { report: Report; format: AnalyticsLocale }) {
    const { t } = format
    const heading = useId()
    const metrics: Measure[] = ['views', 'profile_views', 'engagements', 'engagement_rate', 'likes', 'comments', 'shares', 'followers_delta', 'posts_count']
    return <section className="cs-panel cs-an-panel" aria-labelledby={heading}>
        <header className="cs-an-panel-head"><div><h3 id={heading}>{t.details}</h3><p>{t.dailyNote}</p></div></header>
        <div className="cs-an-table-wrap cs-an-table-wrap--daily" tabIndex={0} role="region" aria-label={t.tableHint}>
            <table className="cs-an-table">
                <caption className="cs-an-sr-only">{t.details} · {format.range(report)}</caption>
                <thead><tr><th scope="col">{t.date}</th>{metrics.map(metric => <th key={metric} scope="col">{t.metrics[metric]}</th>)}<th scope="col">{t.status}</th></tr></thead>
                <tbody>{[...report.daily].reverse().map(row => <tr key={row.date} data-missing={!row.covered}>
                    <th scope="row"><time dateTime={row.date}>{format.fullDay(row.date)}</time></th>
                    {metrics.map(metric => <td key={metric}>{format.value(row.covered ? row[metric] : null, metric)}</td>)}
                    <td>{row.covered ? t.recorded : t.missing}</td>
                </tr>)}</tbody>
            </table>
        </div>
        <p className="cs-an-panel-note">{t.rateNote}</p>
    </section>
}

function MetricBreakdown({ report, format, view }: { report: Report; format: AnalyticsLocale; view: 'interactions' | 'audience' }) {
    const { t } = format
    const metrics: Measure[] = view === 'interactions' ? ['likes', 'comments', 'shares', 'engagement_rate'] : ['profile_views', 'followers_delta']
    return <section className="cs-panel cs-an-panel" aria-label={t[view]}>
        <dl className="cs-an-breakdown">{metrics.map(metric => <div key={metric}><dt>{t.metrics[metric]}</dt><dd>{format.value(report.coverage.covered_days > 0 ? report.totals[metric] : null, metric)}</dd></div>)}</dl>
        <p className="cs-an-panel-note">{view === 'interactions' ? t.rateNote : `${t.signedFollowers}. ${t.audienceNote}`}</p>
    </section>
}

function TrendPanel({ report, format, compact = false, view }: { report: Report; format: AnalyticsLocale; compact?: boolean; view: Exclude<View, 'details'> }) {
    const { t } = format
    const heading = useId()
    const [metric, setMetric] = useState<Measure>(measures[view][0])
    const [compare, setCompare] = useState(false)
    return <section className="cs-panel cs-an-panel cs-an-trend-panel" aria-labelledby={heading}>
        <header className="cs-an-panel-head"><div><h3 id={heading}>{compact ? t.metrics.views : t.trend}</h3><p>{t.trendNote}</p></div>
            {!compact && <label className="cs-an-compare"><input type="checkbox" checked={compare} onChange={event => setCompare(event.target.checked)} />{t.showPrevious}</label>}
        </header>
        {!compact && <div className="cs-an-metric-choices" role="group" aria-label={t.trendMetric}>{measures[view].map(item => <button key={item} type="button" aria-pressed={metric === item} onClick={() => setMetric(item)}>{t.metrics[item]}</button>)}</div>}
        <TrendChart key={`${report.days}-${metric}`} report={report} metric={metric} format={format} showPrevious={!compact && compare} compact={compact} />
    </section>
}

export function OverviewAnalytics({ locale, analyticsHref = '/creator/analytics', onNavigate }: Props & { analyticsHref?: string; onNavigate?: (href: string) => void }) {
    const format = useMemo(() => analyticsLocale(locale), [locale])
    const { t } = format
    const { state, retry } = useReport(7)
    const heading = useId()
    const report = state.status === 'ready' ? state.report : null

    function navigate(event: MouseEvent<HTMLAnchorElement>) {
        if (!onNavigate || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.altKey || event.shiftKey) return
        event.preventDefault()
        onNavigate(analyticsHref)
    }

    return <section className="cs-an cs-an-overview" aria-labelledby={heading}>
        <header className="cs-an-overview-head"><div><h2 id={heading}>{t.snapshot}</h2><p>{report ? format.range(report) : t.snapshotNote}</p></div>
            <div>{report && <CoveragePill coverage={report.coverage} format={format} />}<a className="cs-an-overview-link" href={analyticsHref} onClick={navigate}>{t.viewAnalytics}<Icon name="arrow" /></a></div>
        </header>
        {state.status !== 'ready' ? <ReportStateMessage state={state.status} retry={retry} format={format} /> : <>
            <Kpis report={state.report} format={format} />
            <div className="cs-an-overview-grid"><TrendPanel report={state.report} view="reach" format={format} compact /><TopPosts report={state.report} format={format} compact /></div>
            <CoverageNotice report={state.report} format={format} compact />
        </>}
    </section>
}

export default function Insights({ locale }: Props) {
    const format = useMemo(() => analyticsLocale(locale), [locale])
    const { t } = format
    const [days, setDays] = useState<Range>(7)
    const [view, setView] = useState<View>('reach')
    const [exportState, setExportState] = useState<{ days: Range; status: 'busy' | 'success' | 'error' } | null>(null)
    const { state, retry } = useReport(days)
    const exporting = exportState?.status === 'busy'

    async function download() {
        if (exporting || state.status !== 'ready') return
        setExportState({ days, status: 'busy' })
        try {
            const { data, headers } = await AxiosAuth.get<Blob>(`${endpoint}/export`, { params: { days }, responseType: 'blob' })
            if (!(data instanceof Blob) || !String(headers['content-type'] ?? data.type).startsWith('text/csv')) throw new Error('Unexpected CSV response')
            const url = URL.createObjectURL(data)
            const link = document.createElement('a')
            link.href = url
            link.download = `creator-analytics-${days}d.csv`
            document.body.appendChild(link)
            link.click()
            link.remove()
            window.setTimeout(() => URL.revokeObjectURL(url), 30_000)
            setExportState({ days, status: 'success' })
        } catch {
            setExportState({ days, status: 'error' })
        }
    }

    return <section className="cs-an cs-an-insights" aria-label={t.analytics}>
        <div className="cs-an-toolbar">
            <div className="cs-an-toolbar-range"><span className="cs-an-toolbar-label">{t.dateRange}</span><div className="cs-an-segmented" role="group" aria-label={t.dateRange}>{ranges.map(range => <button type="button" key={range} onClick={() => { setDays(range); if (!exporting && range !== days) setExportState(null) }} aria-pressed={days === range}>{t.rangeDays(format.number(range))}</button>)}</div></div>
            <button type="button" className="cs-button cs-secondary cs-an-export" disabled={state.status !== 'ready' || exporting} onClick={() => void download()}><Icon name="download" />{exporting ? t.exporting : t.exportCsv}</button>
        </div>
        {exportState?.days === days && exportState.status !== 'busy' && <p role={exportState.status === 'success' ? 'status' : 'alert'} className="cs-an-export-feedback" data-state={exportState.status}>{exportState.status === 'success' ? t.exported : t.exportError}</p>}
        {state.status !== 'ready' ? <ReportStateMessage state={state.status} retry={retry} format={format} /> : <>
            <CoverageNotice report={state.report} format={format} />
            <Kpis report={state.report} format={format} />
            <div className="cs-an-views" role="group" aria-label={t.viewsSelector}>{views.map(item => <button type="button" key={item} aria-pressed={view === item} onClick={() => setView(item)}>{t[item]}</button>)}</div>
            {view === 'details' ? <DailyTable report={state.report} format={format} /> : <>
                {view !== 'reach' && <MetricBreakdown report={state.report} format={format} view={view} />}
                <TrendPanel key={view} report={state.report} format={format} view={view} />
                {view === 'reach' && <><TopPosts report={state.report} format={format} /><PublicationHeatmap report={state.report} format={format} /></>}
            </>}
        </>}
    </section>
}
