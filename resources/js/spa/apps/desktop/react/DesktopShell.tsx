import { useEffect, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassButtonGroup, GlassButtonGroupItem } from '@glass/glass-button-group'
import {
  GlassMenu,
  GlassMenuContent,
  GlassMenuItem,
  GlassMenuSeparator,
  GlassMenuTrigger,
} from '@glass/glass-menu'
import { StudioNavigation, studioSectionForPath } from '@/kernel/creator-studio/navigation'
import { studioText } from '@/kernel/creator-studio/copy'
import { Icon as StudioIcon } from '@/kernel/creator-studio/icons'

type IconName =
  | 'home'
  | 'search'
  | 'explore'
  | 'notifications'
  | 'messages'
  | 'marketplace'
  | 'commissions'
  | 'jobs'
  | 'more'
  | 'plus'
  | 'settings'
  | 'wallet'
  | 'bookmarks'
  | 'user'
  | 'logout'
  | 'signup'
  | 'admin'
  | 'signal'
  | 'chevron'
  | 'external'
  | 'studio'

type ShellProps = {
  routeName: string
  routePath: string
  isGuest: boolean
  user: null | {
    id: number | string
    name?: string
    username: string
    avatarUrl?: string
    meta?: {
      is_admin?: boolean
      is_root?: boolean
      admin?: { url?: string }
    }
  }
  logoUrl: string
  appName: string
  locale: string
  features: {
    marketplace: boolean
    jobs: boolean
    wallet: boolean
    businessAccounts: boolean
  }
  labels: Record<string, string>
  unreadNotifications: number | string
  unreadMessages: number | string
  wsConnected: boolean
  navigate: (location: string | { name: string; params?: Record<string, string> }) => void
  requestGate: (returnTo?: string) => void
  openNotifications: () => void
  openEditor: () => void
  logout: () => Promise<void>
  showWebSocketError: () => void
  links: Record<string, string>
}

function Icon({ name, className = '' }: { name: IconName; className?: string }) {
  const paths: Record<IconName, React.ReactNode> = {
    home: <><path d="m3 10 9-7 9 7" /><path d="M5 9v11h14V9M9 20v-6h6v6" /></>,
    search: <><circle cx="10.8" cy="10.8" r="6.8" /><path d="m16 16 5 5" /></>,
    explore: <><circle cx="12" cy="12" r="9" /><path d="m15.5 8.5-2 5-5 2 2-5 5-2Z" /></>,
    notifications: <><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" /></>,
    messages: <><path d="M20 11.5a7.5 7.5 0 0 1-8 7.5 9 9 0 0 1-3.5-.7L4 20l1.5-4A7.2 7.2 0 0 1 4 11.5 7.5 7.5 0 0 1 12 4a7.5 7.5 0 0 1 8 7.5Z" /><path d="M8 11.5h.01M12 11.5h.01M16 11.5h.01" /></>,
    marketplace: <><path d="M4 8h16l-1 12H5L4 8Z" /><path d="m4 8 2-5h12l2 5M9 8a3 3 0 0 0 6 0" /></>,
    commissions: <><path d="m4 18 10-10 4 4-10 10H4v-4Z" /><path d="m12 10 3-3 4 4-3 3M4 5l1-1 2 2-1 1M18 19l1-1 2 2-1 1" /></>,
    jobs: <><rect x="3" y="7" width="18" height="13" rx="2" /><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2" /></>,
    more: <><circle cx="5" cy="12" r="1" /><circle cx="12" cy="12" r="1" /><circle cx="19" cy="12" r="1" /></>,
    plus: <><path d="M12 5v14M5 12h14" /></>,
    settings: (
      <>
        <path d="M10 3h4l.6 2.6 1.5.9 2.6-.7 2 3.4-2 1.9v1.8l2 1.9-2 3.4-2.6-.7-1.5.9L14 21h-4l-.6-2.6-1.5-.9-2.6.7-2-3.4 2-1.9v-1.8l-2-1.9 2-3.4 2.6.7 1.5-.9L10 3Z" />
        <circle cx="12" cy="12" r="3" />
      </>
    ),
    wallet: <><rect x="3" y="5" width="18" height="15" rx="2" /><path d="M3 9h18M16 15h.01" /></>,
    bookmarks: <><path d="M6 4h12v17l-6-4-6 4V4Z" /></>,
    user: <><circle cx="12" cy="8" r="3.5" /><path d="M5 20a7 7 0 0 1 14 0" /></>,
    logout: <><path d="M10 17l5-5-5-5M15 12H3" /><path d="M12 4h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6" /></>,
    signup: <><circle cx="9" cy="8" r="3.5" /><path d="M2.5 20a6.5 6.5 0 0 1 13 0M19 8v6M16 11h6" /></>,
    admin: <><path d="M12 3 4 6v5c0 5 3.4 8 8 10 4.6-2 8-5 8-10V6l-8-3Z" /><path d="m9 12 2 2 4-4" /></>,
    signal: <><path d="M3 17a13 13 0 0 1 18 0M6.5 13.5a8 8 0 0 1 11 0M10 10a3 3 0 0 1 4 0M12 20h.01" /></>,
    chevron: <path d="m9 18 6-6-6-6" />,
    external: <><path d="M14 4h6v6M20 4l-9 9" /><path d="M18 13v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h6" /></>,
    studio: <><rect x="3" y="3" width="18" height="18" rx="4" /><path d="M7 16v-3m5 3V8m5 8v-5" /></>,
  }

  return (
    <svg className={`react-desktop-icon ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      {paths[name]}
    </svg>
  )
}

function Count({ value }: { value: number | string }) {
  if (!value || value === '0') return null
  return <span className="react-desktop-count">{value}</span>
}

function useMediaQuery(query: string) {
  const [matches, setMatches] = useState(() => (
    typeof window !== 'undefined' && window.matchMedia(query).matches
  ))

  useEffect(() => {
    const mediaQuery = window.matchMedia(query)
    const update = () => setMatches(mediaQuery.matches)

    update()
    mediaQuery.addEventListener?.('change', update)
    return () => mediaQuery.removeEventListener?.('change', update)
  }, [query])

  return matches
}

function NavItem({
  label,
  icon,
  active = false,
  count,
  onClick,
}: {
  label: string
  icon: IconName
  active?: boolean
  count?: number | string
  onClick: () => void
}) {
  return (
    <button type="button" className={`react-desktop-navitem${active ? ' is-active' : ''}`} aria-current={active ? 'page' : undefined} aria-label={label} title={label} onClick={onClick}>
      <Icon name={icon} />
      <span className="react-desktop-navitem__label">{label}</span>
      <Count value={count ?? 0} />
    </button>
  )
}

function MoreMenu({
  props,
  side = 'right',
  align = 'end',
  mobile = false,
  studio = false,
}: {
  props: ShellProps
  side?: 'top' | 'right'
  align?: 'start' | 'end'
  mobile?: boolean
  studio?: boolean
}) {
  const { labels, isGuest, features } = props
  const admin = Boolean(props.user?.meta?.is_admin || props.user?.meta?.is_root)
  const [open, setOpen] = useState(false)

  return (
    <div className={`react-menu-anchor${mobile ? ' is-mobile' : ''}${open ? ' is-open' : ''}`}>
      <GlassMenu tempo="default" onOpenChange={setOpen}>
        <GlassButtonGroup
          aria-label={labels.more}
          size="md"
          className={mobile ? 'react-desktop-mobile-more' : `react-desktop-more-group${studio ? ' rounded-[7px] bg-[var(--ds-bg-1)]' : ''}`}
        >
          <GlassMenuTrigger asChild>
            <GlassButtonGroupItem
              aria-label={labels.more}
              aria-expanded={open}
              className={mobile ? 'react-desktop-mobile-more-item' : 'react-desktop-more-trigger'}
            >
              <Icon name="more" />
              <span className="react-desktop-more-label">{labels.more}</span>
            </GlassButtonGroupItem>
          </GlassMenuTrigger>
        </GlassButtonGroup>
        <GlassMenuContent side={side} align={align} aria-label={labels.more} className="react-desktop-menu">
          {isGuest ? (
            <GlassMenuItem onSelect={() => window.location.assign('/auth/signup')}>
              <Icon name="signup" />
              {labels.signup}
            </GlassMenuItem>
          ) : (
            <>
              {mobile && <>
                <GlassMenuItem onSelect={props.openNotifications}>
                  <Icon name="notifications" />{labels.notifications}<Count value={props.unreadNotifications} />
                </GlassMenuItem>
                <GlassMenuItem onSelect={() => props.navigate({ name: 'messenger_index' })}>
                  <Icon name="messages" />{labels.messages}<Count value={props.unreadMessages} />
                </GlassMenuItem>
                {props.user?.username && <GlassMenuItem onSelect={() => props.navigate({ name: 'profile_index', params: { id: props.user!.username } })}>
                  <Icon name="user" />{labels.myProfile}
                </GlassMenuItem>}
                <GlassMenuItem onSelect={() => props.navigate({ name: 'creator_index' })}>
                  <Icon name="studio" />{labels.creatorStudio}
                </GlassMenuItem>
                <GlassMenuSeparator />
              </>}
              {admin && props.user?.meta?.admin?.url && (
                <GlassMenuItem onSelect={() => window.open(props.user?.meta?.admin?.url, '_blank', 'noopener,noreferrer')}>
                  <Icon name="admin" />
                  {labels.adminPanel}
                  <Icon name="external" className="react-desktop-menu-trailing" />
                </GlassMenuItem>
              )}
              <GlassMenuItem onSelect={() => props.navigate({ name: 'bookmarks_index' })}>
                <Icon name="bookmarks" />
                {labels.bookmarks}
              </GlassMenuItem>
              {features.wallet && (
                <GlassMenuItem onSelect={() => props.navigate({ name: 'wallet_index' })}>
                  <Icon name="wallet" />
                  {labels.wallet}
                </GlassMenuItem>
              )}
              <GlassMenuSeparator />
              <GlassMenuItem onSelect={() => props.navigate({ name: 'settings_account' })}>
                <Icon name="settings" />
                {labels.accountSettings}
              </GlassMenuItem>
              <GlassMenuItem onSelect={props.logout}>
                <Icon name="logout" />
                {labels.logout}
              </GlassMenuItem>
            </>
          )}
        </GlassMenuContent>
      </GlassMenu>
      <span className="react-menu-trigger-mark" aria-hidden="true">
        <Icon name="more" />
      </span>
    </div>
  )
}

function routeActive(props: ShellProps, base: string, names: string[]) {
  return names.includes(props.routeName) || props.routePath.startsWith(base)
}

function navigateTo(props: ShellProps, name: string, returnTo?: string) {
  if (props.isGuest) {
    props.requestGate(returnTo)
    return
  }
  props.navigate({ name })
}

export default function DesktopShell(props: ShellProps) {
  const { labels, features } = props
  const guest = props.isGuest
  const mobileNavigation = useMediaQuery('(max-width: 639px)')
  const studioSection = guest ? undefined : studioSectionForPath(props.routePath)
  const studioT = studioText(props.locale)

  const visitProfile = () => {
    if (props.user?.username) {
      props.navigate({ name: 'profile_index', params: { id: props.user.username } })
    } else {
      props.requestGate()
    }
  }

  return (
    <>
      <aside className={`ios-desktop-sidebar fixed left-0 top-0 bottom-0 sticky-bar-bottom-offset z-50 react-desktop-sidebar${studioSection ? ' react-desktop-sidebar--studio' : ''}`} aria-label={studioSection ? studioT('studio') : labels.home}>
        <div className="flex w-page-offset h-full">
          <div className="flex-1 h-full shrink-0">
            <div className="ios-desktop-sidebar__inner react-desktop-sidebar__inner">
              <div className="ios-desktop-sidebar__brand react-desktop-brand">
                <button type="button" onClick={() => props.navigate({ name: 'home_index' })} aria-label={props.appName}>
                  {props.logoUrl && <img src={props.logoUrl} alt="" width="32" height="32" />}
                  <span className="react-desktop-brand__name" data-logo={Boolean(props.logoUrl)}>{props.appName}</span>
                </button>
              </div>

              <div className="ios-desktop-sidebar__nav react-desktop-sidebar__nav">
                {studioSection ? <>
                  <div className="react-studio-title">{studioT('studio')}</div>
                  <StudioNavigation sidebar section={studioSection} locale={props.locale} businessEnabled={features.businessAccounts} navigate={props.navigate} />
                  <div className="react-studio-utilities">
                    <a className="react-studio-navitem react-studio-back" href="/" aria-label={studioT('home')} title={studioT('home')} onClick={event => { if (event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.defaultPrevented) return; event.preventDefault(); props.navigate('/') }}><StudioIcon name="back" size={20} /><span>{studioT('home')}</span></a>
                    <button type="button" className="react-studio-navitem" aria-label={labels.notifications} title={labels.notifications} onClick={props.openNotifications}><StudioIcon name="bell" size={20} /><span>{labels.notifications}</span><Count value={props.unreadNotifications} /></button>
                    <button type="button" className="react-studio-navitem" aria-label={labels.messages} title={labels.messages} onClick={() => navigateTo(props, 'messenger_index', '/messenger')}><StudioIcon name="comments" size={20} /><span>{labels.messages}</span><Count value={props.unreadMessages} /></button>
                    {!mobileNavigation && <MoreMenu props={props} studio />}
                  </div>
                </> : <nav className="react-desktop-navigation" aria-label={props.appName}>
                  <NavItem label={labels.home} icon="home" active={props.routeName === 'home_index'} onClick={() => props.navigate({ name: 'home_index' })} />
                  <NavItem label={labels.search} icon="search" active={props.routeName === 'search_index'} onClick={() => props.navigate({ name: 'search_index' })} />
                  <NavItem label={labels.explore} icon="explore" active={props.routeName.startsWith('explore_')} onClick={() => navigateTo(props, 'explore_posts', '/explore/posts')} />
                  <NavItem label={labels.notifications} icon="notifications" active={props.routeName === 'notifications_index'} count={guest ? 0 : props.unreadNotifications} onClick={props.openNotifications} />
                  <NavItem label={labels.messages} icon="messages" active={props.routeName.startsWith('messenger_')} count={guest ? 0 : props.unreadMessages} onClick={() => navigateTo(props, 'messenger_index', '/messenger')} />
                  {features.marketplace && (
                    <NavItem label={labels.marketplace} icon="marketplace" active={routeActive(props, '/marketplace', ['marketplace_index', 'marketplace_show', 'saved_products'])} onClick={() => navigateTo(props, 'marketplace_index', '/marketplace')} />
                  )}
                  <NavItem label={labels.commissions} icon="commissions" active={props.routePath.startsWith('/commissions')} onClick={() => props.navigate('/commissions')} />
                  {features.jobs && (
                    <NavItem label={labels.jobs} icon="jobs" active={routeActive(props, '/jobs', ['jobs_index', 'jobs_show', 'saved_jobs'])} onClick={() => navigateTo(props, 'jobs_index', '/jobs')} />
                  )}
                  {!guest && <NavItem label={labels.creatorStudio} icon="studio" active={props.routeName.startsWith('creator_')} onClick={() => props.navigate({ name: 'creator_index' })} />}

                  <span className="react-desktop-divider" aria-hidden="true" />

                  {!mobileNavigation && <MoreMenu props={props} />}
                  {!guest && (
                    <GlassButton
                      size="md"
                      material="tinted"
                      className="react-desktop-publish"
                      aria-label={labels.newPost}
                      title={labels.newPost}
                      onClick={props.openEditor}
                      icon={<Icon name="plus" />}
                      iconPosition="start"
                    >
                      <span className="react-desktop-publish__label">{labels.newPost}</span>
                    </GlassButton>
                  )}
                </nav>}
              </div>

              <div className="ios-desktop-sidebar__bottom mt-auto mb-4 react-desktop-sidebar__bottom">
                {guest ? (
                  <button type="button" className="ios-sidebar-user-card ios-sidebar-user-card--guest react-desktop-account" onClick={() => props.requestGate()}>
                    <span className="ios-sidebar-user-card__guest"><Icon name="user" /></span>
                    <span className="ios-sidebar-user-card__copy"><strong>{labels.login}</strong></span>
                    <Icon name="chevron" />
                  </button>
                ) : (
                  <button type="button" className="ios-sidebar-user-card react-desktop-account" onClick={visitProfile} aria-label={labels.myProfile}>
                    {props.user?.avatarUrl ? <img src={props.user.avatarUrl} alt="" width="40" height="40" loading="lazy" /> : <span className="ios-sidebar-user-card__guest"><Icon name="user" /></span>}
                    <span className="ios-sidebar-user-card__copy">
                      <strong>{props.user?.name || props.user?.username}</strong>
                      <small>@{props.user?.username}</small>
                    </span>
                    <Icon name="chevron" />
                  </button>
                )}
                <div className="ios-sidebar-footer__links react-desktop-footer">
                  {features.businessAccounts && <a href={props.links.business}>{labels.businessAccount}</a>}
                  <a href={props.links.help} target="_blank" rel="noreferrer">{labels.helpCenter}</a>
                  <a href={props.links.privacy} target="_blank" rel="noreferrer">{labels.privacy}</a>
                  <a href={props.links.terms} target="_blank" rel="noreferrer">{labels.terms}</a>
                </div>
                {!props.wsConnected && (
                  <button type="button" className="react-desktop-connection" onClick={props.showWebSocketError}>
                    <Icon name="signal" />
                    <span>{labels.wsUnavailable}</span>
                  </button>
                )}
              </div>
            </div>
          </div>
        </div>

        <nav className="compact-navigation ios-mobile-tabbar react-desktop-mobilebar" aria-label={labels.home}>
          <div className="ios-mobile-tabbar__items react-desktop-mobilebar__items">
            <button type="button" className={`ios-mobile-tab${props.routeName === 'home_index' ? ' active' : ''}`} onClick={() => props.navigate({ name: 'home_index' })}>
              <Icon name="home" /><span>{labels.home}</span>
            </button>
            <button type="button" className={`ios-mobile-tab${props.routeName.startsWith('explore_') ? ' active' : ''}`} onClick={() => navigateTo(props, 'explore_posts', '/explore/posts')}>
              <Icon name="explore" /><span>{labels.explore}</span>
            </button>
            {!guest && (
              <button type="button" className="ios-mobile-tab ios-mobile-tab--create" aria-label={labels.newPost} onClick={props.openEditor}>
                <Icon name="plus" />
              </button>
            )}
            <button type="button" className={`ios-mobile-tab${props.routeName === 'search_index' ? ' active' : ''}`} onClick={() => props.navigate({ name: 'search_index' })}>
              <Icon name="search" /><span>{labels.search}</span>
            </button>
            {mobileNavigation && <MoreMenu props={props} side="top" align="end" mobile />}
          </div>
        </nav>
      </aside>
    </>
  )
}
