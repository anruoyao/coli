import type { ReactNode } from 'react'
import './layout.css'

type Props = {
  activeRoute: string
  showTheme?: boolean
  t: (key: string) => string
  navigate: (name: string) => void
  children: ReactNode
}

const navigationGroups = [
  {
    title: 'settings.personal_info_and_verification',
    links: [
      ['settings_account', 'settings.your_account'],
      ['settings_personal_info', 'settings.personal_info'],
      ['settings_authorship', 'settings.authorship'],
      ['settings_verification', 'settings.account_verification'],
      ['settings_social_media', 'settings.social_media_settings'],
    ],
  },
  {
    title: 'settings.settings_and_privacy',
    links: [
      ['settings_privacy', 'settings.account_privacy'],
      ['settings_content', 'compliance.preferences'],
      ['settings_blocked', 'settings.blocked_people'],
    ],
  },
  {
    title: 'labels.notifications',
    links: [
      ['settings_notifications', 'settings.notification_settings'],
      ['settings_push_notifications', 'settings.push_notifications'],
      ['settings_email_notifications', 'settings.email_notifications'],
    ],
  },
  {
    title: 'labels.security',
    links: [
      ['settings_credentials', 'settings.account_credentials'],
      ['settings_sessions', 'settings.active_sessions'],
      ['settings_actions', 'settings.account_actions'],
    ],
  },
  {
    title: 'settings.advanced_settings',
    links: [
      ['settings_hotkey', 'settings.hotkeys_settings'],
      ['settings_api', 'settings.api_for_developers'],
    ],
  },
] as const

export default function SettingsLayout({ activeRoute, showTheme, t, navigate, children }: Props) {
  const title = t('labels.account_settings')
  const renderLink = (name: string, label: string) => (
    <button
      type="button"
      key={name}
      className="react-settings-nav__item"
      aria-current={activeRoute === name ? 'page' : undefined}
      onClick={() => navigate(name)}
    >
      {t(label)}
    </button>
  )

  return (
    <div className="react-settings-layout">
      <aside className="react-settings-nav">
        <h2>{title}</h2>
        <nav aria-label={title}>
          {renderLink('settings_language', 'settings.language_settings')}
          {showTheme && renderLink('settings_theme', 'settings.theme_settings')}
          {navigationGroups.map(group => (
            <section className="react-settings-nav__group" key={group.title}>
              <h3>{t(group.title)}</h3>
              {group.links.map(([name, label]) => renderLink(name, label))}
            </section>
          ))}
        </nav>
      </aside>
      <main className="react-settings-content">{children}</main>
    </div>
  )
}
