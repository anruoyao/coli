import { useEffect, useRef, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { mdInlineRenderer } from '@/kernel/helpers/md/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'

type Job = {
  id: number | string
  hash_id: string
  title: string
  overview: string
  description: string
  location?: string
  income: { formatted: string }
  is_start_income: boolean
  is_urgent: boolean
  is_remote: boolean
  category_name: string
  views_count: { formatted: string }
  date: { iso: string; time_ago: string }
  meta: { activity: { bookmarked: boolean }; permissions: { can_apply: boolean } }
  relations: { user: { id: number | string; name: string; username: string; avatar_url?: string; caption?: string; verified?: boolean } }
}

type Props = {
  jobId: string
  labels: Record<string, string>
  navigate: (location: { name: string; params?: Record<string, string> }) => void
  back: () => void
  openApply: (details: { userId: number | string; jobId: number | string }) => void
}

function DetailIcon({ name }: { name: 'bookmark' | 'briefcase' }) {
  return (
    <svg className="react-jobs-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      {name === 'bookmark'
        ? <path d="M6 4h12v17l-6-4-6 4V4Z" />
        : <><rect x="3" y="7" width="18" height="13" rx="2" /><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18" /></>}
    </svg>
  )
}

export default function JobDetailPage({ jobId, labels, navigate, back, openApply }: Props) {
  const [job, setJob] = useState<Job | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState(false)
  const [bookmarkPending, setBookmarkPending] = useState(false)
  const [expanded, setExpanded] = useState(false)
  const [descriptionExpandable, setDescriptionExpandable] = useState(false)
  const description = useRef<HTMLDivElement | null>(null)
  const loadGeneration = useRef(0)

  const load = async () => {
    const currentGeneration = ++loadGeneration.current
    setLoading(true)
    setError(false)
    try {
      const response = await colibriAPI().jobs().getFrom(`jobs/${jobId}`)
      if (currentGeneration === loadGeneration.current) setJob(response.data.data)
    } catch {
      if (currentGeneration === loadGeneration.current) {
        setJob(null)
        setError(true)
      }
    } finally {
      if (currentGeneration === loadGeneration.current) setLoading(false)
    }
  }

  useEffect(() => {
    void load()
    return () => { loadGeneration.current += 1 }
  }, [jobId])

  useEffect(() => {
    if (!job || !description.current || expanded) return
    const element = description.current
    const measure = () => setDescriptionExpandable(element.scrollHeight > element.clientHeight + 2)
    measure()
    const observer = new ResizeObserver(measure)
    observer.observe(element)
    return () => observer.disconnect()
  }, [job, expanded])

  const toggleBookmark = async () => {
    if (!job || bookmarkPending) return
    setBookmarkPending(true)
    try {
      const response = await colibriAPI().jobs().with({ id: job.id }).sendTo('bookmarks/add')
      const bookmarked = Boolean(response.data.data.bookmarked)
      setJob(current => current ? {
        ...current,
        meta: { ...current.meta, activity: { ...current.meta.activity, bookmarked } },
      } : current)
      toast.success({ title: bookmarked ? labels.bookmarked : labels.unbookmarked })
    } catch (requestError: any) {
      toast.error({ title: requestError?.response?.data?.message || labels.actionFailed })
    } finally {
      setBookmarkPending(false)
    }
  }

  if (loading) {
    return (
      <section className="react-job-detail" aria-label={labels.overview}>
        <div className="react-job-detail-skeleton"><i /><b /><b /><b /><b /></div>
      </section>
    )
  }

  if (error || !job) {
    return (
      <section className="react-job-detail">
        <div className="react-jobs-state" role="alert">
          <strong>{labels.loadError}</strong>
          <p>{labels.loadErrorDescription}</p>
          <GlassButton size="md" material="tinted" onClick={() => void load()}>{labels.retry}</GlassButton>
        </div>
      </section>
    )
  }

  const publisher = job.relations.user
  const income = (job.is_start_income ? labels.incomeFrom : labels.incomeTo).replace('{amount}', job.income.formatted)

  return (
    <section className="react-job-detail">
      <header className="react-job-detail__nav">
        <div className="react-job-detail__nav-title">
          <button type="button" className="react-job-detail__back" aria-label={labels.back} onClick={back}>‹</button>
          <div><span>{labels.eyebrow}</span><h1>{labels.overview}</h1></div>
        </div>
      </header>

      <div className="react-job-detail__publisher-row">
        <button
          type="button"
          className="react-job-detail__publisher"
          onClick={() => navigate({ name: 'profile_index', params: { id: publisher.username } })}
        >
          <span className="react-job-detail__avatar">
            {publisher.avatar_url ? <img src={publisher.avatar_url} alt="" /> : <DetailIcon name="briefcase" />}
          </span>
          <span className="react-job-detail__publisher-copy">
            <strong>{publisher.name}</strong>
            <small>@{publisher.username}{publisher.caption ? ` · ${publisher.caption}` : ''}</small>
          </span>
        </button>
        <GlassButton
          type="button"
          size="lg"
          material="tinted"
          className={`react-job-detail__bookmark${job.meta.activity.bookmarked ? ' is-active' : ''}`}
          aria-label={job.meta.activity.bookmarked ? labels.unbookmark : labels.bookmark}
          aria-pressed={job.meta.activity.bookmarked}
          disabled={bookmarkPending}
          icon={<DetailIcon name="bookmark" />}
          onClick={() => void toggleBookmark()}
        />
      </div>

      <div className="react-job-detail__content">
        <div className="react-job-detail__heading">
          <h2>{job.title}</h2>
          <p className="react-job-detail__income">{income}</p>
          <p className="react-job-detail__metadata">
            {job.category_name}, {job.is_remote ? labels.remote : job.location || labels.office}
            <span aria-hidden="true"> · </span>{job.date.time_ago}
          </p>
          {job.is_urgent && <span className="react-job-urgent">{labels.urgent}</span>}
          <div className="react-job-detail__overview" dangerouslySetInnerHTML={{ __html: mdInlineRenderer(job.overview || '') }} />
        </div>

        <div className="react-job-detail__actions">
          <div className="react-job-detail__action-buttons">
            {job.meta.permissions.can_apply && (
              <GlassButton
                size="md"
                material="tinted"
                className="react-job-detail__apply"
                onClick={() => openApply({ userId: publisher.id, jobId: job.id })}
              >
                {labels.apply}
              </GlassButton>
            )}
            <GlassButton
              size="md"
              material="tinted"
              className="react-job-detail__profile"
              onClick={() => navigate({ name: 'profile_index', params: { id: publisher.username } })}
            >
              {labels.viewProfile}
            </GlassButton>
          </div>
          <span className="react-job-detail__views">{labels.views}: {job.views_count.formatted}</span>
        </div>

        <section className="react-job-description">
          <h3>{labels.descriptionHeading}</h3>
          <ul>
            <li><strong>{labels.publishedAt}:</strong> {job.date.iso}</li>
            <li><strong>{labels.locationHeading}:</strong> {job.is_remote ? labels.remote : job.location}</li>
          </ul>
          <div
            ref={description}
            className={`react-job-description__body${expanded ? ' is-expanded' : ''}`}
            dangerouslySetInnerHTML={{ __html: mdInlineRenderer(job.description || '') }}
          />
          {descriptionExpandable && (
            <button type="button" className="react-job-description__toggle" onClick={() => setExpanded(value => !value)}>
              {expanded ? labels.seeLess : labels.seeFull}
            </button>
          )}
        </section>
      </div>
    </section>
  )
}
