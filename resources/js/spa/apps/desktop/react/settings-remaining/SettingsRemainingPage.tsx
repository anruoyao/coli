import type { ReactElement } from 'react'
import type { SettingsPageProps } from './types'
import {
  ActionsSettingsPage,
  ApiSettingsPage,
  AuthorshipSettingsPage,
  BirthdateSettingsPage,
  BlockedSettingsPage,
  CitySettingsPage,
  CountrySettingsPage,
  HotkeySettingsPage,
  PersonalInfoSettingsPage,
  SocialMediaSettingsPage,
  VerificationSettingsPage,
} from './profile'
import {
  CredentialsPage,
  EmailConfirmationPage,
  EmailSettingsPage,
  PasswordSettingsPage,
  PhoneConfirmationPage,
  PhoneSettingsPage,
  SessionsSettingsPage,
} from './security'
import {
  ContentSettingsPage,
  EmailNotificationsSettingsPage,
  LanguageSettingsPage,
  NotificationsSettingsPage,
  PrivacySettingsPage,
  PushNotificationsSettingsPage,
  ThemeSettingsPage,
} from './preferences'
import './styles.css'

export const remainingSettingsRouteNames = [
  'settings_authorship',
  'settings_credentials',
  'settings_email',
  'settings_email_confirm',
  'settings_phone',
  'settings_phone_confirm',
  'settings_password',
  'settings_notifications',
  'settings_push_notifications',
  'settings_email_notifications',
  'settings_privacy',
  'settings_content',
  'settings_language',
  'settings_social_media',
  'settings_theme',
  'settings_personal_info',
  'settings_birthdate',
  'settings_city',
  'settings_country',
  'settings_verification',
  'settings_sessions',
  'settings_blocked',
  'settings_actions',
  'settings_hotkey',
  'settings_api',
] as const

export type RemainingSettingsRouteName = typeof remainingSettingsRouteNames[number]

const pages: Record<RemainingSettingsRouteName, (props: SettingsPageProps) => ReactElement> = {
  settings_authorship: AuthorshipSettingsPage,
  settings_credentials: CredentialsPage,
  settings_email: EmailSettingsPage,
  settings_email_confirm: EmailConfirmationPage,
  settings_phone: PhoneSettingsPage,
  settings_phone_confirm: PhoneConfirmationPage,
  settings_password: PasswordSettingsPage,
  settings_notifications: NotificationsSettingsPage,
  settings_push_notifications: PushNotificationsSettingsPage,
  settings_email_notifications: EmailNotificationsSettingsPage,
  settings_privacy: PrivacySettingsPage,
  settings_content: ContentSettingsPage,
  settings_language: LanguageSettingsPage,
  settings_social_media: SocialMediaSettingsPage,
  settings_theme: ThemeSettingsPage,
  settings_personal_info: PersonalInfoSettingsPage,
  settings_birthdate: BirthdateSettingsPage,
  settings_city: CitySettingsPage,
  settings_country: CountrySettingsPage,
  settings_verification: VerificationSettingsPage,
  settings_sessions: SessionsSettingsPage,
  settings_blocked: BlockedSettingsPage,
  settings_actions: ActionsSettingsPage,
  settings_hotkey: HotkeySettingsPage,
  settings_api: ApiSettingsPage,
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

function activeRouteFor(routeName: RemainingSettingsRouteName): string {
  if (['settings_email', 'settings_email_confirm', 'settings_phone', 'settings_phone_confirm', 'settings_password'].includes(routeName)) {
    return 'settings_credentials'
  }
  if (['settings_birthdate', 'settings_city', 'settings_country'].includes(routeName)) return 'settings_personal_info'
  if (['settings_push_notifications', 'settings_email_notifications'].includes(routeName)) return 'settings_notifications'
  return routeName
}

export function isRemainingSettingsRoute(routeName: string): routeName is RemainingSettingsRouteName {
  return (remainingSettingsRouteNames as readonly string[]).includes(routeName)
}

export default function SettingsRemainingPage(
  props: SettingsPageProps & { routeName: string; showTheme?: boolean },
) {
  if (!isRemainingSettingsRoute(props.routeName)) return null
  const Page = pages[props.routeName]
  const activeRoute = activeRouteFor(props.routeName)
  const primaryLinks = [
    ...(props.showTheme ? [['settings_theme', 'settings.theme_settings'] as const] : []),
    ['settings_language', 'settings.language_settings'] as const,
  ]

  return (
    <div className="react-settings-remaining-layout">
      <aside className="react-settings-remaining-nav">
        <h2>{props.t('labels.account_settings')}</h2>
        <nav aria-label={props.t('labels.account_settings')}>
          {primaryLinks.map(([name, label]) => (
            <button
              type="button"
              key={name}
              className={`react-settings-remaining-nav__item${activeRoute === name ? ' is-active' : ''}`}
              aria-current={activeRoute === name ? 'page' : undefined}
              onClick={() => props.navigate(name)}
            >
              {props.t(label)}
            </button>
          ))}
          {navigationGroups.map(group => (
            <section className="react-settings-remaining-nav__group" key={group.title}>
              <h3>{props.t(group.title)}</h3>
              {group.links.map(([name, label]) => (
                <button
                  type="button"
                  key={name}
                  className={`react-settings-remaining-nav__item${activeRoute === name ? ' is-active' : ''}`}
                  aria-current={activeRoute === name ? 'page' : undefined}
                  onClick={() => props.navigate(name)}
                >
                  {props.t(label)}
                </button>
              ))}
            </section>
          ))}
        </nav>
      </aside>
      <main className="react-settings-remaining-content">
        <Page {...props} />
      </main>
    </div>
  )
}
