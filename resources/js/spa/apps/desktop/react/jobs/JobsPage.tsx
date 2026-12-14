import { useCallback, useEffect, useRef, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassButtonGroup, GlassButtonGroupItem } from '@glass/glass-button-group'
import { GlassMenu, GlassMenuContent, GlassMenuItem, GlassMenuTrigger } from '@glass/glass-menu'
import { GlassInput } from '@glass/glass-input'
import { GlassTabs } from '@glass/glass-tabs'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { mdInlineRenderer } from '@/kernel/helpers/md/index.js'

type Category = { id: number | string; name: string }
type Job = {
  id: number | string
  hash_id: string
  title: string
  overview: string
  location?: string
  income: { formatted: string }
  is_start_income: boolean
  is_urgent: boolean
  is_remote: boolean
  category_name: string
  type: { label: string }
  relations: { user: { id: number | string; name: string; username: string; avatar_url?: string; verified?: boolean } }
}
type Props = {
  routeName: string
  businessUrl: string
  labels: Record<string, string>
  navigate: (location: { name: string; params?: Record<string, string> }) => void
  back: () => void
}

function Icon({ name }: { name: 'search' | 'plus' | 'bookmark' | 'chevron' | 'briefcase' }) {
  const paths = {
    search: <><circle cx="10.8" cy="10.8" r="6.8" /><path d="m16 16 5 5" /></>,
    plus: <><path d="M12 5v14M5 12h14" /></>,
    bookmark: <path d="M6 4h12v17l-6-4-6 4V4Z" />,
    chevron: <path d="m9 18 6-6-6-6" />,
    briefcase: <><rect x="3" y="7" width="18" height="13" rx="2" /><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18" /></>,
  }
  return <svg className="react-jobs-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">{paths[name]}</svg>
}

function JobCard({
  job,
  labels,
  onOpen,
  onProfile,
}: {
  job: Job
  labels: Record<string, string>
  onOpen: () => void
  onProfile: () => void
}) {
  const publisher = job.relations.user
  const income = (job.is_start_income ? labels.incomeFrom : labels.incomeTo).replace('{amount}', job.income.formatted)

  return (
    <article className="react-job-card">
      <span className="react-job-card__avatar">
        {publisher.avatar_url ? <img src={publisher.avatar_url} alt="" loading="lazy" /> : <Icon name="briefcase" />}
      </span>
      <div className="react-job-card__body">
        <div className="react-job-card__title-row">
          <button type="button" className="react-job-card__title" onClick={onOpen}>
            {job.title}
          </button>
            {job.is_urgent && <span className="react-job-urgent">{labels.urgent}</span>}
        </div>
        <div className="react-job-card__income">
          {income}<span aria-hidden="true"> · </span>
          <button type="button" className="react-job-card__publisher" onClick={onProfile}>{publisher.name}</button>
        </div>
        <span className="react-job-card__overview" dangerouslySetInnerHTML={{ __html: mdInlineRenderer(job.overview || '') }} />
        <span className="react-job-card__metadata">
          {job.category_name}, {job.is_remote ? labels.remote : labels.office}
        </span>
        <span className="react-job-card__type">{job.type.label}</span>
      </div>
      <button
        type="button"
        className="react-job-card__open"
        aria-label={`${labels.openJob}: ${job.title}`}
        onClick={onOpen}
      >
        <Icon name="chevron" />
      </button>
    </article>
  )
}

export default function JobsPage({ routeName, businessUrl, labels, navigate, back }: Props) {
  const isSaved = routeName === 'saved_jobs'
  const [categories, setCategories] = useState<Category[]>([])
  const [categoryId, setCategoryId] = useState<string>('all')
  const [queryDraft, setQueryDraft] = useState('')
  const [query, setQuery] = useState('')
  const [jobs, setJobs] = useState<Job[]>([])
  const [loading, setLoading] = useState(true)
  const [searching, setSearching] = useState(false)
  const [loadingMore, setLoadingMore] = useState(false)
  const [error, setError] = useState(false)
  const [moreError, setMoreError] = useState(false)
  const [hasMore, setHasMore] = useState(true)
  const sentinel = useRef<HTMLDivElement | null>(null)
  const generation = useRef(0)
  const jobsRef = useRef<Job[]>([])
  const moreRequest = useRef(0)
  const moreInFlight = useRef(false)

  useEffect(() => {
    jobsRef.current = jobs
  }, [jobs])

  useEffect(() => {
    const timer = window.setTimeout(() => setQuery(queryDraft.trim()), 350)
    return () => window.clearTimeout(timer)
  }, [queryDraft])

  const fetchPage = useCallback(async (reset: boolean) => {
    if (!reset && moreInFlight.current) return
    const currentGeneration = reset ? ++generation.current : generation.current
    const currentMoreRequest = ++moreRequest.current
    if (reset) {
      moreInFlight.current = false
      jobsRef.current = []
      setError(false)
      setMoreError(false)
      setHasMore(true)
      if (isSaved) setLoading(true)
      else setSearching(true)
    } else {
      moreInFlight.current = true
      setLoadingMore(true)
      setMoreError(false)
    }

    try {
      if (isSaved) {
        const response = await colibriAPI().bookmarks().with({ type: 'jobs' }).sendTo('bookmarks')
        if (currentGeneration === generation.current) {
          const nextJobs = response.data.data || []
          jobsRef.current = nextJobs
          setJobs(nextJobs)
          setHasMore(false)
        }
        return
      }

      const cursor = reset ? null : jobsRef.current.at(-1)?.id ?? null
      const filter = {
        cursor,
        category_id: categoryId === 'all' ? null : categoryId,
        query: query || null,
      }
      const response = await colibriAPI().jobs().with({ filter }).sendTo('jobs')
      if (currentGeneration !== generation.current) return

      const nextJobs = response.data.data || []
      const combinedJobs = reset ? nextJobs : [...jobsRef.current, ...nextJobs]
      jobsRef.current = combinedJobs
      setJobs(combinedJobs)
      setHasMore(nextJobs.length > 0)
    } catch {
      if (currentGeneration === generation.current) {
        if (reset) {
          jobsRef.current = []
          setJobs([])
          setError(true)
        } else {
          setMoreError(true)
        }
      }
    } finally {
      if (currentGeneration === generation.current) {
        setLoading(false)
        setSearching(false)
        setLoadingMore(false)
      }
      if (currentMoreRequest === moreRequest.current) setLoadingMore(false)
      if (currentMoreRequest === moreRequest.current) moreInFlight.current = false
    }
  }, [categoryId, isSaved, loadingMore, query])

  useEffect(() => {
    let active = true
    if (!isSaved) {
      colibriAPI().jobs().getFrom('categories')
        .then(response => { if (active) setCategories(response.data.data || []) })
        .catch(() => { if (active) setCategories([]) })
    }
    return () => { active = false }
  }, [isSaved])

  useEffect(() => {
    void fetchPage(true)
  }, [routeName, categoryId, query])

  useEffect(() => {
    const target = sentinel.current
    if (!target || isSaved || !hasMore || loading || searching || loadingMore || moreError || error) return

    const observer = new IntersectionObserver(entries => {
      if (entries.some(entry => entry.isIntersecting)) void fetchPage(false)
    }, { rootMargin: '480px 0px' })
    observer.observe(target)
    return () => observer.disconnect()
  }, [error, fetchPage, hasMore, isSaved, loading, loadingMore, moreError, searching])

  const retry = () => void fetchPage(true)
  const categoriesOptions = [
    { value: 'all', label: labels.forYou },
    ...categories.map(category => ({ value: String(category.id), label: category.name })),
  ]

  return (
    <section className="react-jobs-page">
      <header className="react-jobs-header">
        <button type="button" className="react-jobs-heading-back" onClick={back} aria-label={labels.back}>‹</button>
        <div className="react-jobs-heading">
          <span className="react-jobs-eyebrow">{labels.eyebrow}</span>
          <h1>{isSaved ? labels.savedTitle : labels.title}</h1>
          <p>{isSaved ? labels.savedDescription : labels.description}</p>
        </div>
        {!isSaved && (
          <div className="react-jobs-header__actions">
            <GlassMenu tempo="default">
              <GlassButtonGroup aria-label={labels.createAndSaved} size="lg" className="react-jobs-menu-trigger">
                <GlassMenuTrigger asChild>
                  <GlassButtonGroupItem aria-label={labels.createAndSaved}>
                    <Icon name="plus" />
                  </GlassButtonGroupItem>
                </GlassMenuTrigger>
              </GlassButtonGroup>
              <GlassMenuContent align="end" aria-label={labels.createAndSaved} className="react-desktop-menu">
                <GlassMenuItem onSelect={() => window.open(businessUrl, '_blank', 'noopener,noreferrer')}>
                  <Icon name="briefcase" />
                  {labels.createJob}
                </GlassMenuItem>
                <GlassMenuItem onSelect={() => navigate({ name: 'saved_jobs' })}>
                  <Icon name="bookmark" />
                  {labels.savedLink}
                </GlassMenuItem>
              </GlassMenuContent>
            </GlassMenu>
          </div>
        )}
      </header>

      <div className="react-jobs-toolbar">
        {!isSaved && (
          <GlassInput
            value={queryDraft}
            onValueChange={setQueryDraft}
            placeholder={labels.searchPlaceholder}
            aria-label={labels.search}
            start={<Icon name="search" />}
            clearable
            clearLabel={labels.clearSearch}
            size="lg"
            material="tinted"
            className="react-jobs-search w-full"
          />
        )}
      </div>

      {!isSaved && (
        <div className="react-jobs-categories">
          <GlassTabs
            aria-label={labels.categories}
            value={categoryId}
            onValueChange={setCategoryId}
            options={categoriesOptions}
            size="lg"
            className="react-jobs-category-tabs"
          />
        </div>
      )}

      <div className="react-jobs-results" aria-live="polite">
        <div className="react-jobs-results__heading">
          <h2>{isSaved ? labels.savedTitle : categoryId === 'all' ? labels.forYou : categories.find(item => String(item.id) === categoryId)?.name}</h2>
          {!loading && !searching && !error && <span>{labels.resultCount.replace('{count}', String(jobs.length))}</span>}
        </div>

        {loading || searching ? (
          <div className="react-jobs-skeleton-list" aria-label={labels.loading}>
            {[0, 1, 2].map(item => <div className="react-job-skeleton" key={item}><i /><span><b /><b /><b /><b /></span></div>)}
          </div>
        ) : error ? (
          <div className="react-jobs-state" role="alert">
            <strong>{labels.loadError}</strong>
            <p>{labels.loadErrorDescription}</p>
            <GlassButton size="md" material="tinted" onClick={retry}>{labels.retry}</GlassButton>
          </div>
        ) : jobs.length ? (
          <>
            <div className="react-jobs-list">
              {jobs.map(job => (
                <JobCard
                  key={job.id}
                  job={job}
                  labels={labels}
                  onOpen={() => navigate({ name: 'jobs_show', params: { job_id: job.hash_id } })}
                  onProfile={() => navigate({ name: 'profile_index', params: { id: job.relations.user.username } })}
                />
              ))}
            </div>
            {!isSaved && <div ref={sentinel} className="react-jobs-sentinel" aria-hidden="true" />}
            {loadingMore && <div className="react-jobs-loading-more">{labels.loading}</div>}
            {moreError && (
              <div className="react-jobs-retry-more" role="alert">
                <span>{labels.loadMoreError}</span>
                <button type="button" onClick={() => void fetchPage(false)}>{labels.retry}</button>
              </div>
            )}
            {!isSaved && !hasMore && <p className="react-jobs-end">{labels.end}</p>}
          </>
        ) : (
          <div className="react-jobs-state">
            <span className="react-jobs-empty-mark"><Icon name="briefcase" /></span>
            <strong>{isSaved ? labels.noSavedJobs : query || categoryId !== 'all' ? labels.noFilteredJobs : labels.noJobs}</strong>
            <p>{labels.emptyDescription}</p>
          </div>
        )}
      </div>
    </section>
  )
}
