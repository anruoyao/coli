import { useCallback, useEffect, useEffectEvent, useMemo, useRef, useState } from 'react'
import type { FormEvent, ReactNode } from 'react'
import { Autocomplete, AutocompleteContent, AutocompleteEmpty, AutocompleteInput, AutocompleteItem, AutocompleteList } from '@ui-sdk/react/autocomplete'
import { GlassButton } from '@glass/glass-button'
import { GlassLayer } from '@glass/glass-layer'
import { GlassSelect } from '@glass/glass-select'
import { GlassTabs } from '@glass/glass-tabs'
import { Checkbox } from '@glass/controls/Checkbox'
import { AxiosAuth } from '@/kernel/services/axios/index.js'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'

type SearchType = 'all' | 'posts' | 'users' | 'tags' | 'collections'
type Sort = 'relevance' | 'latest'
type TimeRange = 'any' | 'day' | 'week' | 'month' | 'year'
type Engagement = 'any' | '10' | '50' | '100'
type SearchFilters = {
  query: string
  type: SearchType
  sort: Sort
  time: TimeRange
  engagement: Engagement
  nsfw: boolean
}
type SearchResult = {
  id: string | number
  type: Exclude<SearchType, 'all'>
  title: string
  snippet?: string
  summary?: string
  url: string
  cover?: string
  avatar_url?: string
  username?: string
  author?: { username?: string }
  owner?: { username?: string }
}
type SearchSuggestion = { title: string; type: string }
type Props = {
  routeQuery: Record<string, string | string[] | undefined>
  locale: string
  navigate: (location: string | { name: string; query?: Record<string, string | number> }) => void
  replace: (location: { name: string; query: Record<string, string | number> }) => void
  back: () => void
  labels: Record<string, string>
}

const searchTypes: SearchType[] = ['all', 'posts', 'users', 'tags', 'collections']
const timeRanges: TimeRange[] = ['any', 'day', 'week', 'month', 'year']
const engagementLevels: Engagement[] = ['any', '10', '50', '100']

function readRouteValue(value: string | string[] | undefined) {
  return Array.isArray(value) ? value[0] ?? '' : value ?? ''
}

function parseFilters(query: Props['routeQuery']): SearchFilters {
  const type = readRouteValue(query.type)
  const time = readRouteValue(query.time)
  const engagement = readRouteValue(query.engagement)
  return {
    query: readRouteValue(query.q).slice(0, 255),
    type: searchTypes.includes(type as SearchType) ? type as SearchType : 'all',
    sort: readRouteValue(query.sort) === 'latest' ? 'latest' : 'relevance',
    time: timeRanges.includes(time as TimeRange) ? time as TimeRange : 'any',
    engagement: engagementLevels.includes(engagement as Engagement) ? engagement as Engagement : 'any',
    nsfw: readRouteValue(query.nsfw) === '1',
  }
}

function routeSignature(query: Props['routeQuery']) {
  const filters = parseFilters(query)
  return JSON.stringify(filters)
}

function SearchIcon({ className = '' }: { className?: string }) {
  return (
    <svg className={className} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      <circle cx="10.8" cy="10.8" r="6.8" />
      <path d="m16 16 5 5" />
    </svg>
  )
}

function BackIcon() {
  return (
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.9" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      <path d="m14.5 5-7 7 7 7" />
      <path d="M8 12h12" />
    </svg>
  )
}

function FolderIcon() {
  return (
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      <path d="M3.5 6.5h6l2 2h9v10a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2v-10a2 2 0 0 1 2-2Z" />
    </svg>
  )
}

function SearchGlyph({ children }: { children: ReactNode }) {
  return <span className="react-search-glyph">{children}</span>
}

function MarkedText({ text, query }: { text: string; query: string }) {
  const needle = query.trim()
  if (!needle) return <>{text}</>

  const lower = text.toLocaleLowerCase()
  const match = needle.toLocaleLowerCase()
  const parts: ReactNode[] = []
  let offset = 0
  let position = lower.indexOf(match)
  while (position !== -1) {
    if (position > offset) parts.push(text.slice(offset, position))
    parts.push(<mark key={`${position}-${parts.length}`}>{text.slice(position, position + needle.length)}</mark>)
    offset = position + needle.length
    position = lower.indexOf(match, offset)
  }
  if (offset < text.length) parts.push(text.slice(offset))
  return parts.length ? <>{parts}</> : <>{text}</>
}

function ResultCard({
  item,
  query,
  labels,
  navigate,
}: {
  item: SearchResult
  query: string
  labels: Record<string, string>
  navigate: Props['navigate']
}) {
  const url = item.url || '#'
  const author = item.author?.username || item.owner?.username || item.username

  const followLink = (event: React.MouseEvent<HTMLAnchorElement>) => {
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return
    try {
      const target = new URL(url, window.location.href)
      if (target.origin !== window.location.origin) return
      event.preventDefault()
      navigate(`${target.pathname}${target.search}${target.hash}`)
    } catch {
      return
    }
  }

  return (
    <article className="react-search-result">
      <a className="react-search-result__link" href={url} onClick={followLink}>
        {item.cover || item.avatar_url ? (
          <img
            className="react-search-result__image"
            src={item.cover || item.avatar_url}
            alt=""
            width="80"
            height="80"
            loading="lazy"
            decoding="async"
          />
        ) : (
          <span className="react-search-result__image react-search-result__image--empty" aria-hidden="true">
            {item.type === 'collections' ? <FolderIcon /> : item.type === 'tags' ? <span>#</span> : <SearchIcon />}
          </span>
        )}
        <span className="react-search-result__copy">
          <span className="react-search-result__type">{labels[item.type] || item.type}</span>
          <strong><MarkedText text={item.title || ''} query={query} /></strong>
          {(item.snippet || item.summary) && (
            <span className="react-search-result__snippet">
              <MarkedText text={item.snippet || item.summary || ''} query={query} />
            </span>
          )}
          {author && <span className="react-search-result__author">@{author}</span>}
        </span>
      </a>
    </article>
  )
}

function SearchSkeleton({ label }: { label: string }) {
  return (
    <div className="react-search-skeletons" role="status" aria-busy="true" aria-label={label}>
      {Array.from({ length: 6 }, (_, index) => (
        <div className="react-search-skeleton" key={index}>
          <span />
          <i />
          <i />
        </div>
      ))}
    </div>
  )
}

export default function SearchPage(props: Props) {
  const initialFilters = useMemo(() => parseFilters(props.routeQuery), [])
  const [filters, setFilters] = useState<SearchFilters>(initialFilters)
  const [draftQuery, setDraftQuery] = useState(initialFilters.query)
  const [suggestionAnchor, setSuggestionAnchor] = useState<HTMLLabelElement | null>(null)
  const selectedSuggestion = useRef<{ value: string; event?: Event } | null>(null)
  const [suggestionsOpen, setSuggestionsOpen] = useState(false)
  const [suggestions, setSuggestions] = useState<SearchSuggestion[]>([])
  const [suggestionsLoading, setSuggestionsLoading] = useState(false)
  const [results, setResults] = useState<SearchResult[]>([])
  const [recentSearches, setRecentSearches] = useState<string[]>([])
  const [loading, setLoading] = useState(true)
  const [loadingMore, setLoadingMore] = useState(false)
  const [hasMore, setHasMore] = useState(false)
  const [error, setError] = useState(false)
  const [queryTooShort, setQueryTooShort] = useState(false)
  const [page, setPage] = useState(1)
  const generation = useRef(0)
  const resultCount = results.length
  const lastRouteSignature = useRef(routeSignature(props.routeQuery))
  const suggestionQuery = draftQuery.trim()
  const showSuggestions = suggestionsOpen && Array.from(suggestionQuery).length >= 2

  const typeOptions = useMemo(() => searchTypes.map(value => ({
    value,
    label: props.labels[value] || value,
  })), [props.labels])
  const timeOptions = useMemo(() => timeRanges.map(value => ({
    value,
    label: props.labels[value === 'any' ? 'anyTime' : value] || value,
  })), [props.labels])
  const engagementOptions = useMemo(() => engagementLevels.map(value => ({
    value,
    label: props.labels[value === 'any' ? 'anyEngagement' : `interactions${value}`] || value,
  })), [props.labels])
  const sortOptions = useMemo(() => ([
    { value: 'relevance', label: props.labels.relevance },
    { value: 'latest', label: props.labels.latest },
  ]), [props.labels])

  useEffect(() => {
    setSuggestions([])
    setSuggestionsLoading(showSuggestions)
    if (!showSuggestions) return

    const request = new AbortController()
    const timer = window.setTimeout(async () => {
      try {
        const response = await AxiosAuth.get('v1/search/suggest', {
          params: { q: suggestionQuery },
          signal: request.signal,
        })
        if (!request.signal.aborted) setSuggestions(response.data?.data || [])
      } catch {
        // Suggestions are optional. The main search can still be submitted.
      } finally {
        if (!request.signal.aborted) setSuggestionsLoading(false)
      }
    }, 180)
    return () => {
      window.clearTimeout(timer)
      request.abort()
    }
  }, [showSuggestions, suggestionQuery])

  const buildRouteQuery = useCallback((next: SearchFilters) => {
    const query: Record<string, string> = {}
    if (next.query.trim()) query.q = next.query.trim()
    if (next.type !== 'all') query.type = next.type
    if (next.sort !== 'relevance') query.sort = next.sort
    if (next.time !== 'any') query.time = next.time
    if (next.engagement !== 'any') query.engagement = next.engagement
    if (next.nsfw) query.nsfw = '1'
    return query
  }, [])

  const load = useCallback(async (reset: boolean, nextFilters: SearchFilters) => {
    const normalized = nextFilters.query.trim()
    if (Array.from(normalized).length === 1) {
      setQueryTooShort(true)
      if (reset) {
        generation.current += 1
        setResults([])
        setHasMore(false)
      }
      setLoading(false)
      setLoadingMore(false)
      return
    }
    setQueryTooShort(false)

    if (reset) {
      generation.current += 1
      setResults([])
      setPage(1)
      setHasMore(false)
      setLoading(true)
      setLoadingMore(false)
    } else {
      if (loading || loadingMore || !hasMore) return
      setLoadingMore(true)
    }

    const token = generation.current
    const nextPage = reset ? 1 : page + 1
    setError(false)
    if (reset) {
      const query = buildRouteQuery(nextFilters)
      lastRouteSignature.current = routeSignature(query)
      props.replace({ name: 'search_index', query })
    }

    try {
      const response = await colibriAPI().search().params({
        q: normalized,
        type: nextFilters.type,
        sort: nextFilters.sort,
        time: nextFilters.time,
        engagement: nextFilters.engagement,
        nsfw: nextFilters.nsfw ? 1 : 0,
        page: nextPage,
      }).getFrom('')
      if (token !== generation.current) return
      const payload = response.data
      const incoming = (payload.data || []) as SearchResult[]
      setResults(current => reset ? incoming : [...current, ...incoming])
      setPage(payload.meta?.current_page || nextPage)
      setHasMore(Boolean(payload.meta?.has_more))
    } catch {
      if (token === generation.current) setError(true)
    } finally {
      if (token === generation.current) {
        setLoading(false)
        setLoadingMore(false)
      }
    }
  }, [buildRouteQuery, hasMore, loading, loadingMore, page, props.replace])

  const rememberSearch = useCallback((query: string) => {
    const value = query.trim()
    if (!value) return
    setRecentSearches(current => {
      const next = [value, ...current.filter(item => item !== value)].slice(0, 6)
      try {
        window.localStorage.setItem('mariawk.search.recent', JSON.stringify(next))
      } catch {
        // Storage may be unavailable in private browsing; search itself should still work.
      }
      return next
    })
  }, [])

  const runSearch = useCallback((value = draftQuery, nextFilters = filters) => {
    const query = String(value || '').slice(0, 255)
    const next = { ...nextFilters, query }
    setSuggestionsOpen(false)
    setFilters(next)
    setDraftQuery(query)
    rememberSearch(query)
    void load(true, next)
  }, [draftQuery, filters, load, rememberSearch])

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    runSearch()
  }

  const handleTypeChange = (type: string) => {
    const next = { ...filters, type: type as SearchType, query: draftQuery }
    setFilters(next)
    void load(true, next)
  }

  const handleTimeChange = (time: string | null) => {
    if (!time) return
    const next = { ...filters, time: time as TimeRange, query: draftQuery }
    setFilters(next)
    void load(true, next)
  }

  const handleEngagementChange = (engagement: string | null) => {
    if (!engagement) return
    const next = { ...filters, engagement: engagement as Engagement, query: draftQuery }
    setFilters(next)
    void load(true, next)
  }

  const handleSortChange = (sort: string | null) => {
    if (!sort) return
    const next = { ...filters, sort: sort as Sort, query: draftQuery }
    setFilters(next)
    void load(true, next)
  }

  const handleNsfwChange = (nsfw: boolean) => {
    const next = { ...filters, nsfw, query: draftQuery }
    setFilters(next)
    void load(true, next)
  }

  const clearRecent = () => {
    setRecentSearches([])
    try {
      window.localStorage.removeItem('mariawk.search.recent')
    } catch {
      // Storage may be unavailable; the in-memory list is still cleared.
    }
  }

  const closeSearch = () => {
    if (window.history.length > 1) props.back()
    else props.navigate({ name: 'home_index' })
  }

  useEffect(() => {
    try {
      const stored = window.localStorage.getItem('mariawk.search.recent')
      if (stored) {
        const parsed = JSON.parse(stored)
        setRecentSearches(Array.isArray(parsed) ? parsed.filter((item): item is string => typeof item === 'string').slice(0, 6) : [])
      }
    } catch {
      clearRecent()
    }
    void load(true, initialFilters)

    return () => {
      generation.current += 1
    }
    // Initial route values are loaded once; route changes are handled below.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const applyRouteQuery = useEffectEvent((routeQuery: Props['routeQuery']) => {
    const nextSignature = routeSignature(routeQuery)
    if (nextSignature === lastRouteSignature.current) return
    lastRouteSignature.current = nextSignature
    const next = parseFilters(routeQuery)
    setSuggestionsOpen(false)
    setFilters(next)
    setDraftQuery(next.query)
    void load(true, next)
  })

  useEffect(() => {
    applyRouteQuery(props.routeQuery)
  }, [props.routeQuery])

  const groupedResults = useMemo(() => (['posts', 'users', 'tags', 'collections'] as const)
    .map(type => ({ type, items: results.filter(item => item.type === type) }))
    .filter(group => group.items.length), [results])

  const countText = props.labels.count.replace('{count}', String(resultCount))

  return (
    <section className="react-search-page" aria-label={props.labels.search} onKeyDown={event => {
      if (event.key === 'Escape' && !event.defaultPrevented && !(event.target instanceof HTMLInputElement)) closeSearch()
    }}>
      <header className="react-search-header">
        <button type="button" className="react-search-back" aria-label={props.labels.close} onClick={closeSearch}>
          <BackIcon />
        </button>
        <form className="react-search-form" role="search" onSubmit={handleSubmit}>
          <div className="react-search-field">
            <Autocomplete
              value={draftQuery}
              onValueChange={(value, details) => {
                // The SDK submits a selection before React commits the new controlled value.
                if (details.reason === 'item-press') selectedSuggestion.current = { value, event: details.event }
                setDraftQuery(value)
              }}
              open={showSuggestions}
              onOpenChange={setSuggestionsOpen}
              modal={false}
              status={suggestionsLoading ? 'loading' : 'idle'}
              filter={false}
              submitOnSelect
              onSubmit={(value, details) => {
                details.event?.preventDefault()
                const selection = selectedSuggestion.current
                selectedSuggestion.current = null
                runSearch(selection && selection.event === details.event ? selection.value : value)
              }}
            >
              <label ref={setSuggestionAnchor} className="react-search-input" data-glass-host="">
                <GlassLayer material="tinted" swell={false} />
                <SearchIcon />
                <AutocompleteInput
                  type="search"
                  aria-label={props.labels.search}
                  placeholder={props.labels.placeholder}
                  enterKeyHint="search"
                  maxLength={255}
                />
              </label>
              <AutocompleteContent anchor={suggestionAnchor} sideOffset={8} className="react-search-suggestions">
                <AutocompleteEmpty>{props.labels.empty}</AutocompleteEmpty>
                <AutocompleteList aria-label={props.labels.suggestions}>
                  {suggestions.map(({ type, title }) => (
                    <AutocompleteItem key={`${type}:${title}`} value={`${type}:${title}`} label={title} className="react-search-suggestion">
                      <span>{title}</span>
                      <small>{props.labels[type] || type}</small>
                    </AutocompleteItem>
                  ))}
                </AutocompleteList>
              </AutocompleteContent>
            </Autocomplete>
          </div>
          <GlassButton
            type="submit"
            size="lg"
            material="tinted"
            className="react-search-submit"
            aria-label={props.labels.search}
          >
            <SearchIcon />
            <span className="react-search-submit__label">{props.labels.search}</span>
          </GlassButton>
        </form>
      </header>

      <section className="react-search-filters" aria-label={props.labels.filters}>
        <div className="react-search-filter-row">
          <GlassTabs
            aria-label={props.labels.filters}
            highlightClassName="bg-white"
            value={filters.type}
            onValueChange={handleTypeChange}
            options={typeOptions}
            size="md"
            className="react-search-tabs"
          />
          <button type="button" className="react-search-explore" onClick={() => props.navigate('/explore/posts')}>
            {props.labels.explore}
            <span aria-hidden="true">↗</span>
          </button>
        </div>
        <div className="react-search-controls">
          <GlassSelect
            label={<span className="sr-only">{props.labels.time}</span>}
            value={filters.time}
            onValueChange={handleTimeChange}
            options={timeOptions}
            className="react-search-select"
          />
          <GlassSelect
            label={<span className="sr-only">{props.labels.engagement}</span>}
            value={filters.engagement}
            onValueChange={handleEngagementChange}
            options={engagementOptions}
            className="react-search-select"
          />
          <GlassSelect
            label={<span className="sr-only">{props.labels.sort}</span>}
            value={filters.sort}
            onValueChange={handleSortChange}
            options={sortOptions}
            className="react-search-select"
          />
          <div className="react-search-nsfw">
            <Checkbox
              checked={filters.nsfw}
              onChange={handleNsfwChange}
              label={props.labels.includeNsfw}
              color="#145a70"
              size="sm"
            />
          </div>
        </div>
      </section>

      {queryTooShort && <p className="react-search-feedback" role="status">{props.labels.minimum}</p>}

      {!filters.query.trim() && recentSearches.length > 0 && (
        <section className="react-search-recent">
          <div className="react-search-recent__heading">
            <h2>{props.labels.recent}</h2>
            <button type="button" onClick={clearRecent}>{props.labels.clearRecent}</button>
          </div>
          <div className="react-search-recent__items">
            {recentSearches.map(item => (
              <button key={item} type="button" onClick={() => runSearch(item)}>
                <SearchGlyph><SearchIcon /></SearchGlyph>
                <span>{item}</span>
              </button>
            ))}
          </div>
        </section>
      )}

      <div className="react-search-results-heading" role="status" aria-live="polite">
        <h1>{filters.query.trim() ? props.labels.results : props.labels.hot}</h1>
        {!loading && <span>{countText}</span>}
      </div>

      {loading ? (
        <SearchSkeleton label={props.labels.loading} />
      ) : results.length > 0 ? (
        groupedResults.map(group => (
          <section className="react-search-group" key={group.type}>
            <h2>{props.labels[group.type] || group.type}<span>{group.items.length}</span></h2>
            <div className="react-search-group__items">
              {group.items.map(item => (
                <ResultCard
                  key={`${item.type}-${item.id}`}
                  item={item}
                  query={filters.query}
                  labels={props.labels}
                  navigate={props.navigate}
                />
              ))}
            </div>
          </section>
        ))
      ) : !error ? (
        <section className="react-search-empty">
          <span><SearchIcon /></span>
          <h2>{props.labels.empty}</h2>
          <p>{props.labels.emptyCaption}</p>
        </section>
      ) : null}

      {error && (
        <div className="react-search-error" role="alert">
          <p>{props.labels.error}</p>
          <button type="button" onClick={() => void load(results.length === 0, filters)}>{props.labels.retry}</button>
        </div>
      )}

      {hasMore && !loading && !error && (
        <div className="react-search-more">
          <button type="button" disabled={loadingMore} onClick={() => void load(false, filters)}>
            {loadingMore ? props.labels.loading : props.labels.loadMore}
          </button>
        </div>
      )}
    </section>
  )
}
