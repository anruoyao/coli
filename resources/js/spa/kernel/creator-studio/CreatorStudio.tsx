import { useState } from 'react'
import { studioText, type StudioText, type Word } from './copy'
import { dateLabel, isoDay, postKey, safeHref, useStudioResource, zonedTime } from './model'
import type { Business, BusinessTool, Section, Summary } from './model'
import { Action, Badge, Empty, Icon, Link, SectionTitle, State } from './ui'
import type { Glyph, Navigate } from './ui'
import { StudioNavigation } from './navigation'
import { Calendar, ContentLibrary } from './Content'
import Insights, { OverviewAnalytics } from './Insights'
import Earnings from './Earnings'
import Wallet from './Wallet'
import './studio.css'

type Props = {
  section: Section
  stage?: string
  locale: string
  zone: string
  businessEnabled: boolean
  revision: number
  navigate: Navigate
  compose: (section?: string) => void
  story: () => void
  refresh: () => void
}
type Inner = Props & { t: StudioText }

const descriptions: Record<Exclude<Section, 'overview'>, Word> = { content: 'contentIntro', calendar: 'calendarIntro', analytics: 'analyticsIntro', earnings: 'earningsIntro', wallet: 'walletIntro', business: 'businessIntro' }

function Avatar({ url, name }: { url?: string | null; name: string }) {
  const [failed, setFailed] = useState(false)
  return <span className="cs-avatar" aria-hidden="true">{url && !failed ? <img src={url} alt="" width="36" height="36" onError={() => setFailed(true)} /> : name.trim().slice(0, 2).toUpperCase() || 'M'}</span>
}

function Queue({ summary, t, navigate, locale, zone, compose }: Pick<Inner, 't' | 'navigate' | 'locale' | 'zone' | 'compose'> & { summary: Summary }) {
  return <section className="cs-panel cs-queue" aria-label={t('queue')}>
    <SectionTitle title={t('queue')}><Link href="/creator/content?stage=scheduled" navigate={navigate} className="cs-text-link">{t('allSchedule')}<Icon name="chevron" size={16} /></Link></SectionTitle>
    <p className="cs-section-note">{t('queueIntro')}</p>
    {summary.upcoming.length ? <div className="cs-queue-list">{summary.upcoming.slice(0, 2).map(item => <Link className="cs-queue-row" key={postKey(item)} href="/creator/content?stage=scheduled" navigate={navigate}>
      <div className="cs-queue-date">{item.date ? <><small>{dateLabel(item.date, locale, { month: 'short' })}</small><strong>{Number(item.date.slice(-2))}</strong></> : <Icon name="clock" />}</div>
      <span className="cs-queue-copy"><strong>{item.title || item.excerpt || t('untitled')}</strong><small>{item.scheduled_at ? zonedTime(item.scheduled_at, locale, zone) : '—'} <Badge item={item} t={t} /></small></span>
      <Icon name="chevron" size={16} />
    </Link>)}</div> : <Empty icon="calendar" title={t('nothingScheduled')} detail={t('scheduleHint')}><button type="button" className="cs-button cs-secondary" onClick={() => compose('schedule')}><Icon name="plus" size={16} />{t('schedulePost')}</button></Empty>}
  </section>
}

function Overview(props: Inner) {
  const { t, locale, revision, refresh, navigate, story, compose } = props
  const summary = useStudioResource<Summary>('/summary', revision)
  const account = summary.result?.data.account
  const format = new Intl.NumberFormat(locale)
  const counts: { key: keyof Summary['counts']; href: string }[] = [
    { key: 'published', href: '/creator/content?stage=published' },
    { key: 'scheduled', href: '/creator/content?stage=scheduled' },
    { key: 'drafts', href: '/creator/content?stage=drafts' },
    { key: 'followers', href: '/creator/analytics' },
  ]
  const shortcuts: { title: Word; detail: Word; icon: Glyph; href: string }[] = [
    { title: 'content', detail: 'shortcutContent', icon: 'content', href: '/creator/content' },
    { title: 'earnings', detail: 'shortcutEarnings', icon: 'earnings', href: '/creator/earnings' },
  ]
  if (summary.result?.data.business_enabled ?? props.businessEnabled) shortcuts.push({ title: 'business', detail: 'shortcutBusiness', icon: 'business', href: '/creator/business' })

  return <div className="cs-overview">
    <section className="cs-panel cs-overview-summary" aria-label={t('accountOverview')}>
      <div className="cs-summary-header">
        <div className="cs-summary-account">
          {account && <Avatar key={account.username} url={account.avatar_url} name={account.name || account.username} />}
          <div>{account ? <><h2>{account.name || account.username}</h2><p>@{account.username}</p></> : <h2>{t('accountOverview')}</h2>}</div>
        </div>
        <div className="cs-summary-actions">
          <button type="button" className="cs-button cs-secondary" onClick={() => compose('schedule')}><Icon name="calendar" />{t('schedulePost')}</button>
          <button type="button" className="cs-button cs-secondary" onClick={story}><Icon name="story" />{t('newStory')}</button>
        </div>
      </div>
      <State resource={summary} retry={refresh} t={t}>{({ data }) => <div className="cs-counts">
        {counts.map(card => <Link href={card.href} key={card.key} navigate={navigate} className="cs-count">
          <span>{t(card.key)}<Icon name="chevron" size={14} /></span><strong>{format.format(data.counts[card.key])}</strong>
        </Link>)}
      </div>}</State>
    </section>
    {summary.result && <Queue summary={summary.result.data} {...props} />}
    <div className="cs-overview-main"><OverviewAnalytics locale={locale} onNavigate={navigate} /></div>
    <aside className="cs-overview-side" aria-label={t('shortcuts')}>
      <section className="cs-panel cs-shortcuts">
        <SectionTitle title={t('shortcuts')} />
        <div className="cs-shortcuts-list">{shortcuts.map(link => <Link key={link.title} href={link.href} navigate={navigate} className="cs-shortcut"><Icon name={link.icon} size={20} /><div><strong>{t(link.title)}</strong><small>{t(link.detail)}</small></div><Icon name="chevron" size={15} /></Link>)}</div>
      </section>
    </aside>
  </div>
}

const businessInfo: Record<string, { title: Word; detail: Word; icon: Glyph }> = {
  ads: { title: 'ads', detail: 'adsDesc', icon: 'ads' },
  market: { title: 'marketplace', detail: 'marketplaceDesc', icon: 'market' },
  jobs: { title: 'jobs', detail: 'jobsDesc', icon: 'jobs' },
  wallet: { title: 'wallet', detail: 'walletDesc', icon: 'earnings' },
  settings: { title: 'settings', detail: 'settingsDesc', icon: 'settings' },
  notifications: { title: 'notifications', detail: 'notificationsDesc', icon: 'bell' },
}

function BusinessCard({ tool, t, locale }: { tool: BusinessTool; t: StudioText; locale: string }) {
  const info = businessInfo[tool.key]
  const href = safeHref(tool.href)
  const createHref = safeHref(tool.create_href)
  if (!info || !href) return null
  const number = new Intl.NumberFormat(locale)
  const statusNames: Record<string, Word> = { active: 'active', published: 'active', paused: 'paused', inactive: 'inactive', completed: 'completed', pending: 'pending', draft: 'draftLabel' }
  return <article className={`cs-tool${tool.counts ? ' cs-tool--managed' : ''}`}>
    <div className="cs-tool-head"><Icon name={info.icon} size={22} /><div><h3>{t(info.title)}</h3><p>{t(info.detail)}</p></div></div>
    {tool.counts && <div className="cs-tool-stats"><div><small>{t('total')}</small><strong>{number.format(tool.counts.total)}</strong></div><div><small>{t('active')}</small><strong>{number.format(tool.counts.active)}</strong></div><div className="cs-progress" aria-hidden="true"><span style={{ width: `${tool.counts.total ? Math.min(100, 100 * tool.counts.active / tool.counts.total) : 0}%` }} /></div></div>}
    <div className="cs-tool-actions"><a className="cs-button cs-secondary" href={href}>{t('manage')}<Icon name="external" size={16} /></a>{createHref && <a className="cs-button cs-button--subtle" href={createHref}><Icon name="plus" size={16} />{t('create')}</a>}</div>
    {tool.counts && <div className="cs-tool-activity"><h4>{t('recentActivity')}</h4>{tool.recent.length === 0 ? <p>{t('noActivity')}</p> : tool.recent.map(item => { const url = safeHref(item.href); return url && <a href={url} key={item.id}><span>{item.title || t('untitled')}</span><small data-active={item.status === 'active' || item.status === 'published'}>{statusNames[item.status] ? t(statusNames[item.status]) : item.status}</small><Icon name="chevron" size={14} /></a> })}</div>}
  </article>
}

function BusinessWorkspace({ t, locale, revision, refresh }: Inner) {
  const resource = useStudioResource<Business>('/business', revision)
  return <State resource={resource} retry={refresh} t={t}>{({ data }) => {
    if (!data.enabled) return <section className="cs-panel"><Empty icon="business" title={t('businessDisabled')} detail={t('toolDisabled')} /></section>
    const managed = data.tools.filter(tool => tool.counts !== null)
    const utilities = data.tools.filter(tool => tool.counts === null)
    return <div className="cs-business">
      <section className="cs-panel cs-business-banner">
        <div className="cs-business-identity"><span className="cs-business-emblem"><Icon name="business" size={25} /></span><div><h2>{data.account?.name || t(data.account ? 'businessProfile' : 'noBusiness')}</h2>{data.account ? <span className="cs-business-status" data-status={data.account.status}><Icon name={data.account.status === 'verified' ? 'verified' : 'info'} size={15} />{t(data.account.status === 'verified' ? 'verified' : data.account.status === 'pending' ? 'pending' : 'unverified')}</span> : <p>{t('businessProfile')}</p>}</div></div>
        {safeHref(data.settings_href) && <a className="cs-button cs-secondary" href={safeHref(data.settings_href)}>{t('businessSettings')}<Icon name="external" size={16} /></a>}
      </section>
      {managed.length > 0 && <section className="cs-panel cs-business-grid" aria-label={t('businessGroup')}><SectionTitle title={t('businessGroup')} />{managed.map(tool => <BusinessCard key={tool.key} tool={tool} t={t} locale={locale} />)}</section>}
      {utilities.length > 0 && <section className="cs-panel cs-business-grid" aria-label={t('otherTools')}><SectionTitle title={t('otherTools')} />{utilities.map(tool => <BusinessCard key={tool.key} tool={tool} t={t} locale={locale} />)}</section>}
      {!data.tools.length && <section className="cs-panel"><Empty icon="business" title={t('toolDisabled')} /></section>}
    </div>
  }}</State>
}

export default function CreatorStudio(props: Props) {
  const { section, locale, zone, navigate, compose, businessEnabled } = props
  const t = studioText(locale)
  const inner = { ...props, t }
  const today = isoDay(new Date(), zone)
  return <div className="creator-studio" lang={locale}>
    <div className="cs-container">
      <StudioNavigation section={section} locale={locale} businessEnabled={businessEnabled} navigate={navigate} />
      <header className="cs-header cs-page-heading">
        <div className="cs-heading-copy"><h1>{t(section)}</h1>{section === 'overview' ? <time dateTime={today}>{dateLabel(today, locale, { year: 'numeric', month: 'long', day: 'numeric', weekday: 'short' })}</time> : <p>{t(descriptions[section])}</p>}</div>
        <div className="cs-header-actions"><Link href="/" navigate={navigate} className="cs-back"><Icon name="back" size={17} /><span>{t('home')}</span></Link><Action icon={section === 'calendar' ? 'calendar' : 'plus'} onClick={() => compose(section === 'calendar' ? 'schedule' : undefined)}>{t(section === 'calendar' ? 'schedulePost' : 'newPost')}</Action></div>
      </header>
      {section === 'overview' && <Overview {...inner} />}
      {section === 'content' && <ContentLibrary {...inner} />}
      {section === 'calendar' && <Calendar {...inner} />}
      {section === 'analytics' && <Insights locale={locale} />}
      {section === 'earnings' && <Earnings locale={locale} />}
      {section === 'wallet' && <Wallet locale={locale} revision={props.revision} refresh={props.refresh} />}
      {section === 'business' && <BusinessWorkspace {...inner} />}
    </div>
  </div>
}
