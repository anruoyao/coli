import { useEffect, useState } from 'react'
import { Field, FieldDescription, FieldError } from '@ui-sdk/react/field'
import { GlassButton } from '@glass/glass-button'
import { GlassSelect } from '@glass/glass-select'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import type { SettingsPageProps } from '../types'
import './styles.css'
import {
  ErrorState,
  LoadingState,
  SettingsPageFrame,
  ToggleField,
  messageOf,
  validationErrors,
} from './shared'

type CountryOption = {
  value: string
  label: string
}

type CountrySettings = {
  country?: string | null
  privacy_settings?: {
    country_privacy?: boolean
  }
  countries?: Array<{ value: string | number; label: string | number }>
}

export function CountrySettingsPage({ t, navigate }: SettingsPageProps) {
  const [country, setCountry] = useState('')
  const [privacy, setPrivacy] = useState(false)
  const [countries, setCountries] = useState<CountryOption[]>([])
  const [loading, setLoading] = useState(true)
  const [failed, setFailed] = useState(false)
  const [saving, setSaving] = useState(false)
  const [errors, setErrors] = useState<Record<string, string[]>>({})
  const notSelected = t('labels.not_selected')

  const load = async () => {
    setLoading(true)
    setFailed(false)

    try {
      const response = await colibriAPI().userSettings().getFrom('personal/country')
      const data = (response.data.data || {}) as CountrySettings
      setCountry(data.country || '')
      setPrivacy(Boolean(data.privacy_settings?.country_privacy))
      setCountries((data.countries || []).map(item => ({ value: String(item.value), label: String(item.label) })))
    } catch {
      setFailed(true)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    void load()
  }, [])

  const save = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (saving) return

    setSaving(true)
    setErrors({})
    try {
      await colibriAPI().userSettings().with({ country, country_privacy: privacy }).putTo('personal/country/update')
      toast.success({ title: t('toast.forms.changes_saved') })
    } catch (error) {
      setErrors(validationErrors(error))
      toast.error({ title: messageOf(error, t('pages.error')) })
    } finally {
      setSaving(false)
    }
  }

  return (
    <SettingsPageFrame
      title={t('settings.country_settings')}
      description={t('settings.forms.country.page_desc')}
      t={t}
      navigate={navigate}
      glassBack
    >
      {loading ? (
        <LoadingState label={t('labels.loading')} />
      ) : failed ? (
        <ErrorState message={t('pages.error')} retryLabel={t('pages.retry')} onRetry={() => void load()} glassRetry />
      ) : (
        <form className="react-settings-form" onSubmit={save} noValidate aria-busy={saving}>
          <Field className="react-settings-field" invalid={Boolean(errors.country?.length)}>
            <GlassSelect
              className="react-settings-country-select"
              label={t('settings.forms.personal_info.country')}
              value={country || null}
              options={[{ value: '', label: notSelected }, ...countries]}
              onValueChange={value => {
                setCountry(value ?? '')
                setErrors({})
              }}
              placeholder={notSelected}
              disabled={saving}
            />
            <FieldDescription className="react-settings-field__hint">{t('settings.forms.country.country_helper')}</FieldDescription>
            {!!errors.country?.length && (
              <FieldError match={true} className="react-settings-field__errors" role="alert">{errors.country.join(' ')}</FieldError>
            )}
          </Field>
          <ToggleField
            label={t('labels.privacy')}
            description={t('settings.forms.country.privacy_helper')}
            checked={privacy}
            onChange={value => {
              setPrivacy(value)
              setErrors({})
            }}
            disabled={saving}
          />
          <div className="react-settings-form__footer">
            <GlassButton type="submit" material="tinted" className="react-settings-glass-save" disabled={saving}>
              {saving ? `${t('labels.save_changes')}…` : t('labels.save_changes')}
            </GlassButton>
          </div>
        </form>
      )}
    </SettingsPageFrame>
  )
}
