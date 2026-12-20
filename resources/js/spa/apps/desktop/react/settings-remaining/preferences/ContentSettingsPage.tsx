import { Switch } from '@/kernel/services/liquid-glass/controls'
import type { SettingsPageProps } from '../types'
import { readSettings, useOptimisticSetting, writeSettings } from './settings'
import { PreferenceLoad, PreferencePage } from './ui'
import '../switch-fallback.css'

type ContentPreferences = { show_sensitive_content: boolean }
const endpoint = 'content/preferences'

const loadContent = () => readSettings<ContentPreferences>(endpoint)
async function persistContent(show: boolean) {
  const saved = await writeSettings<ContentPreferences>(endpoint, { show_sensitive_content: show })
  return saved.show_sensitive_content
}

export function ContentSettingsPage({ t, navigate }: SettingsPageProps) {
  return (
    <PreferencePage t={t} navigate={navigate} title={t('compliance.preferences')} description={t('compliance.preferences_description')}>
      <PreferenceLoad load={loadContent} t={t} errorKey="compliance.preferences_error" retryKey="compliance.retry">
        {data => <SensitiveContent initial={data.show_sensitive_content} t={t} />}
      </PreferenceLoad>
    </PreferencePage>
  )
}

function SensitiveContent({ initial, t }: { initial: boolean; t: SettingsPageProps['t'] }) {
  const { value, saving, failed, save } = useOptimisticSetting(initial, persistContent, t, true)
  return (
    <>
      <div className="react-preferences__panel" aria-busy={saving}>
        <div className="react-preferences__switch react-settings-glass-switch">
          <Switch
            label={t('compliance.show_sensitive')}
            labelSide="left"
            size="md"
            checked={value}
            disabled={saving}
            onChange={checked => { void save(checked) }}
          />
        </div>
      </div>
      {failed && <p className="react-preferences__error" role="alert">{t('compliance.preferences_error')}</p>}
    </>
  )
}
