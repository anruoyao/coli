import { useEffect, useState } from 'react'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import type { SettingsPageProps } from '../types'
import './styles.css'
import {
  ErrorState,
  FieldMessage,
  LoadingState,
  SelectField,
  SettingsButton,
  SettingsPageFrame,
  ToggleField,
  messageOf,
  validationErrors,
} from './shared'

type CalendarOption = {
  value: string
  label: string
}

type BirthdateForm = {
  day: string
  month: string
  year: string
  privacy: boolean
}

type BirthdateSettings = {
  birth_date?: {
    day?: string | number | null
    month?: string | number | null
    year?: string | number | null
  }
  privacy_settings?: {
    birthdate_privacy?: boolean
  }
  calendar?: {
    days?: Array<{ value: string | number; label: string | number }>
    months?: Array<{ value: string | number; label: string | number }>
    years?: Array<{ value: string | number; label: string | number }>
  }
}

function optionsOf(options?: Array<{ value: string | number; label: string | number }>): CalendarOption[] {
  return (options || []).map(option => ({
    value: String(option.value),
    label: String(option.label),
  }))
}

export function BirthdateSettingsPage({ t, navigate }: SettingsPageProps) {
  const [form, setForm] = useState<BirthdateForm>({ day: '', month: '', year: '', privacy: false })
  const [calendar, setCalendar] = useState<{ days: CalendarOption[]; months: CalendarOption[]; years: CalendarOption[] }>({
    days: [],
    months: [],
    years: [],
  })
  const [loading, setLoading] = useState(true)
  const [failed, setFailed] = useState(false)
  const [saving, setSaving] = useState(false)
  const [errors, setErrors] = useState<Record<string, string[]>>({})

  const load = async () => {
    setLoading(true)
    setFailed(false)

    try {
      const response = await colibriAPI().userSettings().getFrom('personal/birthdate')
      const data = (response.data.data || {}) as BirthdateSettings
      setForm({
        day: data.birth_date?.day == null ? '' : String(data.birth_date.day),
        month: data.birth_date?.month == null ? '' : String(data.birth_date.month),
        year: data.birth_date?.year == null ? '' : String(data.birth_date.year),
        privacy: Boolean(data.privacy_settings?.birthdate_privacy),
      })
      setCalendar({
        days: optionsOf(data.calendar?.days),
        months: optionsOf(data.calendar?.months),
        years: optionsOf(data.calendar?.years),
      })
    } catch {
      setFailed(true)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    void load()
  }, [])

  const update = (key: keyof BirthdateForm, value: string | boolean) => {
    setForm(current => ({ ...current, [key]: value }))
    setErrors({})
  }

  const save = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (saving) return

    setSaving(true)
    setErrors({})
    try {
      await colibriAPI().userSettings().with({
        birth_date: {
          day: form.day,
          month: form.month,
          year: form.year,
        },
        birthdate_privacy: form.privacy,
      }).putTo('personal/birthdate/update')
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
      title={t('settings.birth_date_settings')}
      description={t('settings.forms.birth_date.page_desc')}
      t={t}
      navigate={navigate}
    >
      {loading ? (
        <LoadingState label={t('labels.loading')} />
      ) : failed ? (
        <ErrorState message={t('pages.error')} retryLabel={t('pages.retry')} onRetry={() => void load()} />
      ) : (
        <form className="react-settings-form" onSubmit={save} noValidate>
          <div className="react-settings-form__grid react-settings-form__grid--three">
            <div>
              <SelectField
                label={t('labels.month')}
                value={form.month}
                options={calendar.months}
                onChange={value => update('month', value)}
                disabled={saving}
              />
              <FieldMessage errors={errors['birth_date.month']} />
            </div>
            <div>
              <SelectField
                label={t('labels.day')}
                value={form.day}
                options={calendar.days}
                onChange={value => update('day', value)}
                disabled={saving}
              />
              <FieldMessage errors={errors['birth_date.day']} />
            </div>
            <div>
              <SelectField
                label={t('labels.year')}
                value={form.year}
                options={calendar.years}
                onChange={value => update('year', value)}
                disabled={saving}
              />
              <FieldMessage errors={errors['birth_date.year']} />
            </div>
          </div>
          <ToggleField
            label={t('labels.privacy')}
            description={t('settings.forms.birth_date.privacy_helper')}
            checked={form.privacy}
            onChange={value => update('privacy', value)}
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
