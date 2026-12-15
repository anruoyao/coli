import { useEffect, useState } from 'react'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import type { SettingsPageProps } from '../types'
import './styles.css'
import {
  ErrorState,
  FieldHint,
  FieldMessage,
  LoadingState,
  SettingsButton,
  SettingsPageFrame,
  ToggleField,
  messageOf,
  validationErrors,
} from './shared'

type CitySettings = {
  city?: string | null
  privacy_settings?: {
    city_privacy?: boolean
  }
}

export function CitySettingsPage({ t, navigate }: SettingsPageProps) {
  const [city, setCity] = useState('')
  const [privacy, setPrivacy] = useState(false)
  const [loading, setLoading] = useState(true)
  const [failed, setFailed] = useState(false)
  const [saving, setSaving] = useState(false)
  const [errors, setErrors] = useState<Record<string, string[]>>({})

  const load = async () => {
    setLoading(true)
    setFailed(false)

    try {
      const response = await colibriAPI().userSettings().getFrom('personal/city')
      const data = (response.data.data || {}) as CitySettings
      setCity(data.city || '')
      setPrivacy(Boolean(data.privacy_settings?.city_privacy))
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
      await colibriAPI().userSettings().with({ city, city_privacy: privacy }).putTo('personal/city/update')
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
      title={t('settings.city_settings')}
      description={t('settings.forms.city.page_desc')}
      t={t}
      navigate={navigate}
    >
      {loading ? (
        <LoadingState label={t('labels.loading')} />
      ) : failed ? (
        <ErrorState message={t('pages.error')} retryLabel={t('pages.retry')} onRetry={() => void load()} />
      ) : (
        <form className="react-settings-form" onSubmit={save} noValidate>
          <label className="react-settings-field">
            <span className="react-settings-field__label">{t('settings.forms.city.city')}</span>
            <input
              type="text"
              value={city}
              maxLength={62}
              placeholder={t('settings.forms.city.city_placeholder')}
              disabled={saving}
              aria-invalid={Boolean(errors.city?.length)}
              onChange={event => {
                setCity(event.target.value)
                setErrors({})
              }}
            />
            <FieldHint>{t('settings.forms.city.city_helper')}</FieldHint>
            <FieldMessage errors={errors.city} />
          </label>
          <ToggleField
            label={t('labels.privacy')}
            description={t('settings.forms.city.privacy_helper')}
            checked={privacy}
            onChange={value => {
              setPrivacy(value)
              setErrors({})
            }}
            disabled={saving}
          />
          <div className="react-settings-form__footer">
            <SettingsButton type="submit" disabled={saving}>
              {saving ? `${t('labels.save_changes')}…` : t('labels.save_changes')}
            </SettingsButton>
          </div>
        </form>
      )}
    </SettingsPageFrame>
  )
}
