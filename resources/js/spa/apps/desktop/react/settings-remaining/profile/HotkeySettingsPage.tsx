import type { SettingsPageProps } from '../types'
import './styles.css'
import { SettingsButton, SettingsPageFrame } from './shared'

export function HotkeySettingsPage({ t, navigate }: SettingsPageProps) {
  return (
    <SettingsPageFrame title={t('settings.hotkeys_settings')} t={t} navigate={navigate}>
      <div className="react-settings-coming-soon">
        <div className="react-settings-coming-soon__art" aria-hidden="true">
          <span>⌘</span>
          <span>⌨</span>
          <i />
        </div>
        <h2>This feature is coming soon!</h2>
        <p>We&apos;re hard at work enhancing ColibriPlus to bring you an even better experience. Stay tuned for updates right here.</p>
        <SettingsButton type="button" onClick={() => navigate('home_index')}>
          {t('labels.return_home')}
        </SettingsButton>
      </div>
    </SettingsPageFrame>
  )
}
