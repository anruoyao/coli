import type { Section } from './model'
import { studioText } from './copy'
import { Icon, type Glyph } from './icons'
import type { MouseEvent } from 'react'

const pages: { key: Section; icon: Glyph; path: string }[] = [
  { key: 'overview', icon: 'studio', path: '/creator' },
  { key: 'content', icon: 'content', path: '/creator/content' },
  { key: 'calendar', icon: 'calendar', path: '/creator/calendar' },
  { key: 'analytics', icon: 'analytics', path: '/creator/analytics' },
  { key: 'earnings', icon: 'earnings', path: '/creator/earnings' },
  { key: 'wallet', icon: 'wallet', path: '/creator/wallet' },
  { key: 'business', icon: 'business', path: '/creator/business' },
]

export function studioSectionForPath(path: string): Section | undefined {
  return pages.find(page => page.path === path.split(/[?#]/, 1)[0].replace(/\/$/, ''))?.key
}

export function StudioNavigation({ section, locale, businessEnabled, navigate, sidebar = false }: {
  section: Section; locale: string; businessEnabled: boolean; navigate: (href: string) => void; sidebar?: boolean
}) {
  const t = studioText(locale)
  const visible = pages.filter(page => page.key !== 'business' || businessEnabled || section === 'business')
  const link = (page: (typeof pages)[number]) => <a key={page.key} href={page.path} title={t(page.key)} aria-label={t(page.key)} aria-current={page.key === section ? 'page' : undefined}
    className={sidebar ? `react-studio-navitem${page.key === section ? ' is-active' : ''}` : `cs-nav-link${page.key === section ? ' is-active' : ''}`}
    onClick={(event: MouseEvent<HTMLAnchorElement>) => { if (event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.defaultPrevented) return; event.preventDefault(); navigate(page.path) }}>
    <Icon name={page.icon} size={sidebar ? 20 : 18} /><span>{t(page.key)}</span>
  </a>
  return sidebar ? <nav className="react-desktop-navigation react-studio-navigation" aria-label={t('workspace')}>
    <div className="react-studio-group"><p>{t('creationGroup')}</p>{visible.slice(0, 3).map(link)}</div>
    <div className="react-studio-group"><p>{t('businessGroup')}</p>{visible.slice(3).map(link)}</div>
  </nav> : <nav className="cs-nav" aria-label={t('workspace')}>{visible.map(link)}</nav>
}
