import { GlassSelect } from '@glass/glass-select'
import type { SettingsPageProps } from '../types'
import { readSettings, useOptimisticSetting, writeSettings } from './settings'
import { PreferenceLoad, PreferencePage } from './ui'

const fields = ['followers', 'direct_messages', 'story_replies', 'group_invites', 'mentions', 'payment_transfers'] as const
type PrivacySettings = Record<typeof fields[number], 'all' | 'approved' | 'nobody'>

const loadPrivacy = () => readSettings<PrivacySettings>('privacy/settings')
async function persistPrivacy(settings: PrivacySettings) {
  await writeSettings('privacy/update', settings)
}

export function PrivacySettingsPage({ t, navigate }: SettingsPageProps) {
  return (
    <PreferencePage t={t} navigate={navigate} title={t('settings.account_privacy')} description={t('settings.forms.account_privacy.page_desc')}>
      <PreferenceLoad load={loadPrivacy} t={t}>
        {initial => <PrivacyChoices initial={initial} t={t} />}
      </PreferenceLoad>
    </PreferencePage>
  )
}

function PrivacyChoices({ initial, t }: { initial: PrivacySettings; t: SettingsPageProps['t'] }) {
  const { value, saving, save } = useOptimisticSetting(initial, persistPrivacy, t)
  const label = (key: string) => t(`settings.forms.account_privacy.${key}`)

  return (
    <div className="react-preferences__panel" aria-busy={saving}>
      {fields.map(key => {
        const field = key === 'payment_transfers' ? 'payments' : key
        const restricted = key === 'followers' ? 'approved' : 'nobody'
        const options = [
          { value: 'all', label: label('all_users') },
          { value: restricted, label: label(restricted === 'approved' ? 'only_approved' : 'nobody') },
        ]
        return (
          <div className="react-preferences__select-row" key={key}>
            <GlassSelect
              className="react-preferences__select"
              label={label(field)}
              value={options.some(option => option.value === value[key]) ? value[key] : null}
              options={options}
              disabled={saving}
              tempo="quick"
              onValueChange={next => {
                if ((next === 'all' || next === restricted) && next !== value[key]) void save({ ...value, [key]: next })
              }}
            />
            <p>{label(`${field}_helper`)}</p>
          </div>
        )
      })}
    </div>
  )
}
