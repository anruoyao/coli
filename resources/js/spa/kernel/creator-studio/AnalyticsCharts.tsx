import React, { useId, useMemo, useState, type CSSProperties, type KeyboardEvent, type PointerEvent } from 'react'
import { type AnalyticsLocale, type Day, type Measure, type Report } from './analytics-data'

const width = 840
const height = 210
const pad = 6
const plotX = (index: number, length: number) => length === 1 ? width / 2 : pad + (width - 2 * pad) * index / (length - 1)
const recorded = (row: Day | undefined, metric: Measure) => row?.covered ? row[metric] : null

function axis(values: number[], ratio: boolean) {
    const min = Math.min(0, ...values)
    const max = Math.max(0, ...values)
    const rough = (max - min) / 4 || (ratio ? 0.25 : 1)
    const power = 10 ** Math.floor(Math.log10(rough))
    const step = Math.max(ratio ? 0 : 1, ([1, 2, 2.5, 5, 10].find(value => value >= rough / power) ?? 10) * power)
    const lower = Math.floor(min / step)
    const upper = Math.ceil(max / step) || (lower === 0 ? 4 : 0)
    const ticks = Array.from({ length: upper - lower + 1 }, (_, i) => (upper - i) * step)
    const y = (value: number) => pad + (height - 2 * pad) * (upper * step - value) / ((upper - lower) * step)

    return { ticks, y }
}

function paths(values: (number | null)[], y: (value: number) => number) {
    const segments: { x: number; y: number }[][] = []
    let previous = false
    values.forEach((value, index) => {
        if (value === null) {
            previous = false
            return
        }
        if (!previous) segments.push([])
        segments[segments.length - 1].push({ x: plotX(index, values.length), y: y(value) })
        previous = true
    })
    const lineSegments = segments.filter(segment => segment.length > 1)
    const lines = lineSegments.map(segment => segment.map((point, i) => `${i === 0 ? 'M' : 'L'}${point.x} ${point.y}`).join(' '))
    const areas = lineSegments.map(segment => {
        const line = segment.map((point, i) => `${i === 0 ? 'M' : 'L'}${point.x} ${point.y}`).join(' ')
        return `${line} L${segment[segment.length - 1].x} ${y(0)} L${segment[0].x} ${y(0)} Z`
    })

    return { lines, areas, dots: segments.filter(segment => segment.length === 1).map(segment => segment[0]) }
}

export function TrendChart({ report, metric, format, showPrevious = false, compact = false }: {
    report: Report; metric: Measure; format: AnalyticsLocale; showPrevious?: boolean; compact?: boolean
}) {
    const { t } = format
    const dates = report.daily
    const prior = report.comparison.daily
    const instructions = useId()
    const [active, setActive] = useState(() => Math.max(0, dates.findLastIndex(day => day.covered && day[metric] !== null)))
    const currentValues = useMemo(() => dates.map(row => recorded(row, metric)), [dates, metric])
    const priorValues = useMemo(() => showPrevious ? prior.map(row => recorded(row, metric)) : [], [prior, metric, showPrevious])
    const data = useMemo(() => {
        const numbers = [...currentValues, ...priorValues].filter(value => value !== null)
        const { ticks, y } = axis(numbers, metric === 'engagement_rate')
        return { hasValues: numbers.length > 0, ticks, y, current: paths(currentValues, y), previous: paths(priorValues, y) }
    }, [currentValues, priorValues, metric])

    function inspectPointer(event: PointerEvent<HTMLDivElement>) {
        const bounds = event.currentTarget.getBoundingClientRect()
        const x = (event.clientX - bounds.left) * width / bounds.width
        setActive(Math.max(0, Math.min(dates.length - 1, Math.round((x - pad) / (width - 2 * pad) * (dates.length - 1)))))
    }

    function inspectKey(event: KeyboardEvent<HTMLDivElement>) {
        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End', 'ArrowUp', 'ArrowDown'].includes(event.key)) return
        event.preventDefault()
        if (event.key === 'Home') setActive(0)
        else if (event.key === 'End') setActive(dates.length - 1)
        else setActive(index => Math.max(0, Math.min(dates.length - 1, index + (event.key === 'ArrowLeft' || event.key === 'ArrowDown' ? -1 : 1))))
    }

    const textFor = (row: Day) => !row.covered ? t.missing : row[metric] === null ? t.unknown : format.value(row[metric], metric)
    const selection = dates[active]
    const previous = showPrevious ? prior[active] : null
    const at = plotX(active, dates.length)
    const tickCount = compact ? 3 : 5
    const labels = Array.from({ length: tickCount }, (_, i) => Math.round(i * (dates.length - 1) / (tickCount - 1)))

    return (
        <figure className={`cs-an-trend${compact ? ' cs-an-trend--compact' : ''}${!data.hasValues ? ' cs-an-trend--empty' : ''}`}>
            <figcaption className="cs-an-trend-legend">
                <span><i aria-hidden="true" />{t.current}</span>
                {showPrevious && <span><i className="cs-an-prior-key" aria-hidden="true" />{t.previous}</span>}
                <span className="cs-an-chart-hint" aria-hidden="true">{t.chartHint}</span>
            </figcaption>
            <p id={instructions} className="cs-an-sr-only">{t.chartKeyboard}</p>
            <div className="cs-an-chart-layout">
                <div className="cs-an-axis" aria-hidden="true">
                    {data.ticks.map(value => <span key={value} style={{ top: `${100 * data.y(value) / height}%` }}>{metric === 'engagement_rate' ? format.percent(value) : format.compact(value)}</span>)}
                </div>
                <div className="cs-an-plot" role="slider" tabIndex={0} aria-label={t.metrics[metric]} aria-orientation="horizontal"
                    aria-valuemin={1} aria-valuemax={dates.length} aria-valuenow={active + 1}
                    aria-valuetext={`${format.fullDay(selection.date)}: ${textFor(selection)}${previous ? `; ${t.previous}, ${format.fullDay(previous.date)}: ${textFor(previous)}` : ''}`}
                    aria-describedby={instructions} onKeyDown={inspectKey} onPointerMove={event => { if (event.pointerType === 'mouse') inspectPointer(event) }} onPointerDown={inspectPointer}>
                    <svg aria-hidden="true" focusable="false" viewBox={`0 0 ${width} ${height}`} preserveAspectRatio="none">
                        {data.ticks.map(value => <line key={value} className={value === 0 ? 'cs-an-chart-baseline' : 'cs-an-chart-gridline'} x1={pad} x2={width - pad} y1={data.y(value)} y2={data.y(value)} vectorEffect="non-scaling-stroke" />)}
                        {data.hasValues && <>
                            {data.current.areas.map(area => <path key={area} className="cs-an-chart-area" d={area} />)}
                            {data.previous.lines.map(line => <path key={line} className="cs-an-chart-previous" d={line} vectorEffect="non-scaling-stroke" />)}
                            {data.current.lines.map(line => <path key={line} className="cs-an-chart-current" d={line} vectorEffect="non-scaling-stroke" />)}
                            <line className="cs-an-chart-cursor" x1={at} x2={at} y1={pad} y2={height - pad} vectorEffect="non-scaling-stroke" />
                        </>}
                    </svg>
                    {data.previous.dots.map(point => <span key={point.x} className="cs-an-chart-dot cs-an-chart-dot--previous" style={{ left: `${100 * point.x / width}%`, top: `${100 * point.y / height}%` }} />)}
                    {data.current.dots.map(point => <span key={point.x} className="cs-an-chart-dot" style={{ left: `${100 * point.x / width}%`, top: `${100 * point.y / height}%` }} />)}
                    {currentValues[active] !== null && <span className="cs-an-chart-dot cs-an-chart-dot--active" style={{ left: `${100 * at / width}%`, top: `${100 * data.y(currentValues[active]!) / height}%` }} />}
                    {!data.hasValues && <span className="cs-an-chart-empty">{t.chartEmpty}</span>}
                </div>
                <div className="cs-an-chart-dates" aria-hidden="true">{labels.map(index => <span key={index}>{format.day(dates[index].date)}</span>)}</div>
            </div>
            <div className="cs-an-chart-readout" aria-hidden="true">
                <span><strong>{format.fullDay(selection.date)}</strong><span>{textFor(selection)}</span></span>
                {previous && <span><strong>{format.fullDay(previous.date)}</strong><span>{textFor(previous)}</span></span>}
            </div>
            <details className="cs-an-chart-data">
                <summary>{t.chartData}</summary>
                <div className="cs-an-table-wrap" tabIndex={0} role="region" aria-label={t.metrics[metric]}>
                    <table className="cs-an-table">
                        <caption className="cs-an-sr-only">{t.metrics[metric]}</caption>
                        <thead><tr><th scope="col">{t.date}</th><th scope="col">{t.current}</th>{showPrevious && <><th scope="col">{t.date} · {t.previous}</th><th scope="col">{t.previous}</th></>}</tr></thead>
                        <tbody>{dates.map((row, index) => <tr key={row.date}><th scope="row">{format.fullDay(row.date)}</th><td>{textFor(row)}</td>{showPrevious && <><td>{format.fullDay(prior[index].date)}</td><td>{textFor(prior[index])}</td></>}</tr>)}</tbody>
                    </table>
                </div>
            </details>
        </figure>
    )
}

export function PublicationHeatmap({ report, format }: { report: Report; format: AnalyticsLocale }) {
    const { t } = format
    const hours = Array.from({ length: 24 }, (_, hour) => hour)
    const slots = report.publication_slots
    const maximum = Math.max(1, ...slots.flatMap(row => row.map(cell => cell.views)))
    const [selected, setSelected] = useState<{ day: number; hour: number } | null>(null)
    const current = selected ? slots[selected.day][selected.hour] : null
    const heading = useId()

    function onKeyDown(event: KeyboardEvent<HTMLButtonElement>, day: number, hour: number) {
        if (!['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key)) return
        event.preventDefault()
        const x = event.key === 'Home' ? 0 : event.key === 'End' ? 23 : Math.max(0, Math.min(23, hour + (event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0)))
        const y = Math.max(0, Math.min(6, day + (event.key === 'ArrowDown' ? 1 : event.key === 'ArrowUp' ? -1 : 0)))
        event.currentTarget.closest('table')?.querySelector<HTMLButtonElement>(`[data-slot="${y}-${x}"]`)?.focus()
    }

    return <section className="cs-panel cs-an-panel cs-an-heatmap" aria-labelledby={heading}>
        <header className="cs-an-panel-head"><div><h3 id={heading}>{t.slots}</h3><p>{t.slotsNote}</p></div></header>
        <p className="cs-an-slot-time">{t.slotTime(report.timezone)}</p>
        <div className="cs-an-heatmap-scroll" tabIndex={0} role="region" aria-label={t.heatmapHint}>
            <table>
                <caption className="cs-an-sr-only">{t.slots}</caption>
                <thead><tr><th scope="col" className="cs-an-weekday"><span className="cs-an-sr-only">{t.weekdays}</span></th>{hours.map(hour => <th scope="col" key={hour} aria-label={format.hour(hour)}>{hour % 3 === 0 ? format.number(hour) : ''}</th>)}</tr></thead>
                <tbody>{slots.map((row, day) => <tr key={day}>
                    <th className="cs-an-weekday" scope="row">{format.weekday(day)}</th>
                    {row.map((slot, hour) => {
                        const time = t.hour(format.weekday(day), format.hour(hour))
                        const label = `${time} · ${slot.post_count ? `${t.viewsCount(format.number(slot.views))} · ${t.slotCount(format.number(slot.post_count))}` : t.slotNone}`
                        const active = selected?.day === day && selected.hour === hour
                        return <td key={hour}><button type="button" aria-label={label} aria-pressed={active} data-slot={`${day}-${hour}`}
                            tabIndex={active || (!selected && day === 0 && hour === 0) ? 0 : -1}
                            className={slot.post_count ? 'cs-an-slot cs-an-slot--recorded' : 'cs-an-slot'}
                            style={{ '--cs-an-intensity': `${slot.views ? 23 + 77 * Math.sqrt(slot.views / maximum) : 0}%` } as CSSProperties}
                            onKeyDown={event => onKeyDown(event, day, hour)} onPointerEnter={event => { if (event.pointerType === 'mouse') setSelected({ day, hour }) }}
                            onFocus={() => setSelected({ day, hour })} onClick={() => setSelected({ day, hour })} /></td>
                    })}
                </tr>)}</tbody>
            </table>
        </div>
        <div className="cs-an-heatmap-footer">
            <p className="cs-an-slot-readout">{selected && current ? <><strong>{t.hour(format.weekday(selected.day), format.hour(selected.hour))}</strong> · {current.post_count ? `${t.viewsCount(format.number(current.views))} · ${t.slotCount(format.number(current.post_count))}` : t.slotNone}</> : t.heatmapHint}</p>
            <div className="cs-an-heatmap-key" aria-hidden="true"><span>{t.lower}</span>{[0, 28, 49, 70, 100].map(shade => <i key={shade} style={{ '--cs-an-intensity': `${shade}%` } as CSSProperties} />)}<span>{t.higher}</span></div>
        </div>
    </section>
}
