import type { SettingsPageProps } from '../types'
import { readSettings, useOptimisticSetting, writeSettings } from './settings'
import { PreferenceLoad, PreferencePage } from './ui'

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
  const hide = t('settings.hide_sensitive')
  const show = t('compliance.show_sensitive')

  return (
    <>
      <div className="react-preferences__panel react-preferences__range" aria-busy={saving}>
        <input
          type="range"
          min={0}
          max={1}
          step={1}
          value={value ? 1 : 0}
          aria-label={t('compliance.preferences')}
          aria-valuetext={value ? show : hide}
          disabled={saving}
          onChange={event => { void save(event.currentTarget.valueAsNumber === 1) }}
        />
        <div className="react-preferences__range-labels" aria-hidden="true">
          <span data-selected={!value}>{hide}</span>
          <span data-selected={value}>{show}</span>
        </div>
      </div>
      {failed && <p className="react-preferences__error" role="alert">{t('compliance.preferences_error')}</p>}
    </>
  )
}
