import { useSyncExternalStore } from 'react'
import { setTheme, useTheme } from '@/kernel/services/theme/index.js'
import type { SettingsPageProps } from '../types'
import { useReloadingSave, writeSettings } from './settings'
import { PreferenceChoices, PreferencePage } from './ui'

const modes = ['light', 'dark', 'system'] as const
type ThemePreference = typeof modes[number]
const { preference } = useTheme()

function subscribeToTheme(onChange: () => void) {
  window.addEventListener('colibri:theme-change', onChange)
  return () => window.removeEventListener('colibri:theme-change', onChange)
}

function getThemePreference(): ThemePreference {
  return preference.value
}

export function ThemeSettingsPage({ t, navigate }: SettingsPageProps) {
  const current = useSyncExternalStore(subscribeToTheme, getThemePreference)
  const { saving, save } = useReloadingSave(t)

  function select(next: ThemePreference) {
    const previous = getThemePreference()
    if (next === previous) return
    void save(async () => {
      try {
        // The account API accepts only the effective light/dark mode, not 'system'.
        const theme = setTheme(next)
        await writeSettings('account/theme/update', { theme })
      } catch (error) {
        if (getThemePreference() === next) setTheme(previous)
        throw error
      }
    })
  }

  return (
    <PreferencePage t={t} navigate={navigate} title={t('settings.theme_settings')} description={t('settings.forms.theme.page_desc')}>
      <div aria-busy={saving}>
        <PreferenceChoices
          label={t('settings.theme_settings')}
          options={modes.map(value => ({ value, label: t(`settings.forms.theme.${value}`) }))}
          value={current}
          disabled={saving}
          onSelect={select}
        />
      </div>
    </PreferencePage>
  )
}
