import { useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import type { SettingsPageProps } from '../types'
import { readSettings, useReloadingSave, writeSettings } from './settings'
import { PreferenceChoices, PreferenceLoad, PreferencePage } from './ui'

type Language = { code: string; name: string; current: boolean | null }

async function loadLanguages() {
  const languages = await readSettings<Language[]>('languages')
  const current = languages.find(language => language.current)?.code ?? languages[0]?.code
  if (!current) throw new Error('No available languages')
  return { languages, current }
}

export function LanguageSettingsPage({ t, navigate }: SettingsPageProps) {
  return (
    <PreferencePage t={t} navigate={navigate} title={t('settings.language_settings')} description={t('settings.forms.language.page_desc')}>
      <PreferenceLoad load={loadLanguages} t={t}>
        {({ languages, current }) => <LanguageForm languages={languages} current={current} t={t} />}
      </PreferenceLoad>
    </PreferencePage>
  )
}

function LanguageForm({ languages, current, t }: { languages: Language[]; current: string; t: SettingsPageProps['t'] }) {
  const [selected, setSelected] = useState(current)
  const { saving, save } = useReloadingSave(t)

  return (
    <form className="react-preferences__stack" aria-busy={saving} onSubmit={event => {
      event.preventDefault()
      if (selected !== current) void save(() => writeSettings('languages/switch', { language: selected }))
    }}>
      <PreferenceChoices
        label={t('settings.forms.language.display_language')}
        description={t('settings.forms.language.display_language_helper')}
        options={languages.map(({ code, name }) => ({ value: code, label: name }))}
        value={selected}
        disabled={saving}
        onSelect={setSelected}
      />
      <div className="react-preferences__actions">
        <GlassButton type="submit" material="tinted" size="md" className="react-preferences__primary" disabled={saving || selected === current}>
          {saving ? t('labels.loading') : t('labels.save_changes')}
        </GlassButton>
      </div>
    </form>
  )
}
