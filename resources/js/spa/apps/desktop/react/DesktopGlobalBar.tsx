import { useEffect, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassInput } from '@glass/glass-input'

type Props = {
  routeName: string
  user: null | { username?: string; avatarUrl?: string }
  isGuest: boolean
  unreadNotifications: number | string
  labels: Record<string, string>
  navigate: (location: { name: string; params?: Record<string, string>; query?: Record<string, string> }) => void
  openNotifications: () => void
}

function Icon({ name }: { name: 'search' | 'bell' | 'arrow-up' }) {
  const paths = {
    search: <><circle cx="10.8" cy="10.8" r="6.8" /><path d="m16 16 5 5" /></>,
    bell: <><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" /></>,
    'arrow-up': <><path d="M12 19V5" /><path d="m6 11 6-6 6 6" /></>,
  }[name]

  return (
    <svg className="react-global-bar__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      {paths}
    </svg>
  )
}

export function DesktopGlobalBarPlaceholder({ signedIn }: { signedIn: boolean }) {
  return (
    <div className="react-global-bar" aria-hidden="true">
      <span className="react-global-bar__search react-global-bar__search-placeholder" />
      <div className="react-global-bar__actions">
        <span className="react-global-bar__action-placeholder" />
        {signedIn && <span className="react-global-bar__action-placeholder" />}
      </div>
    </div>
  )
}

function Count({ value }: { value: number | string }) {
  if (!value || value === '0') return null
  return <span className="react-global-bar__count">{value}</span>
}

export default function DesktopGlobalBar(props: Props) {
  const [query, setQuery] = useState('')
  const [showScrollTop, setShowScrollTop] = useState(false)
  const isHome = props.routeName === 'home_index'
  const isSearch = props.routeName === 'search_index'

  useEffect(() => {
    setQuery('')
  }, [props.routeName])

  useEffect(() => {
    if (!isHome) return
    const onScroll = () => setShowScrollTop(window.scrollY > 1200)
    onScroll()
    window.addEventListener('scroll', onScroll, { passive: true })
    return () => window.removeEventListener('scroll', onScroll)
  }, [isHome])

  const openSearch = () => {
    const q = query.trim()
    props.navigate({ name: 'search_index', ...(q ? { query: { q } } : {}) })
  }

  return (
    <header className="react-global-bar">
      {isSearch ? (
        <div className="react-global-bar__location">
          <Icon name="search" />
          <span>{props.labels.search}</span>
        </div>
      ) : (
        <form className="react-global-bar__search" role="search" onSubmit={event => { event.preventDefault(); openSearch() }}>
          <GlassInput
            value={query}
            onValueChange={setQuery}
            placeholder={props.labels.searchPlaceholder}
            aria-label={props.labels.search}
            maxLength={255}
            clearLabel={props.labels.clearSearch}
            size="md"
            material="tinted"
            className="react-global-bar__input"
            start={<Icon name="search" />}
          />
        </form>
      )}
      <div className="react-global-bar__actions">
        {isHome && showScrollTop && (
          <button type="button" className="react-global-bar__scroll-top" aria-label={props.labels.scrollTop} onClick={() => {
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'instant' : 'smooth' })
          }}>
            <Icon name="arrow-up" />
          </button>
        )}
        <div className="react-global-bar__notification">
          <GlassButton type="button" size="md" material="tinted" className="react-global-bar__bell" aria-label={props.labels.notifications} onClick={props.openNotifications}>
            <Icon name="bell" />
          </GlassButton>
          <Count value={props.isGuest ? 0 : props.unreadNotifications} />
        </div>
        {!props.isGuest && props.user?.username && (
          <button type="button" className="react-global-bar__avatar" aria-label={props.labels.myProfile} onClick={() => props.navigate({ name: 'profile_index', params: { id: props.user?.username || '' } })}>
            {props.user.avatarUrl ? <img src={props.user.avatarUrl} alt="" width="40" height="40" /> : <span>{props.user.username.slice(0, 1).toUpperCase()}</span>}
          </button>
        )}
      </div>
    </header>
  )
}
