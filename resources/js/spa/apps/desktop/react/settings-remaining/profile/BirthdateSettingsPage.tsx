import { memo, useCallback, useEffect, useRef, useState, type PointerEvent, type WheelEvent } from 'react'
import { Field, FieldDescription, FieldError, FieldLabel } from '@ui-sdk/react/field'
import { GlassDateReel } from '@glass/glass-date-reel'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import type { SettingsPageProps } from '../types'
import './styles.css'
import {
  ErrorState,
  LoadingState,
  SettingsButton,
  SettingsPageFrame,
  ToggleField,
  messageOf,
  validationErrors,
} from './shared'

// An unrelated render should not reconcile the reel to the old value mid-gesture.
const BirthdateReel = memo(GlassDateReel)

type BirthdateParts = {
  day?: string | number | null
  month?: string | number | null
  year?: string | number | null
}

type YearBounds = { min: string; max: string }

type BirthdateSettings = {
  birth_date?: BirthdateParts | null
  privacy_settings?: {
    birthdate_privacy?: boolean
  }
  calendar?: {
    years?: Array<{ value: string | number }>
  }
}

function yearBounds(calendar: BirthdateSettings['calendar']): YearBounds | null {
  const years = (calendar?.years ?? [])
    .map(option => String(option.value))
    .filter(year => /^[1-9]\d{3}$/.test(year))
    .map(Number)
  if (!years.length) return null

  return { min: `${Math.min(...years)}-01-01`, max: `${Math.max(...years)}-12-31` }
}

function savedDate(parts: BirthdateSettings['birth_date']): string | null {
  if (!parts) return null
  const [year, month, day] = [Number(parts.year), Number(parts.month), Number(parts.day)]
  if (![year, month, day].every(Number.isInteger) || year < 1000 || year > 9999 || month < 1 || month > 12 || day < 1) return null
  if (day > new Date(Date.UTC(year, month, 0)).getUTCDate()) return null

  return `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`
}

function waitForReelToSettle(host: HTMLElement, lastInput: () => number): Promise<boolean> {
  // The reel commits after its motion, and a wheel gesture waits 150 ms after its last delta.
  // A gesture that returns to the same date does not emit onValueChange.
  const columns = Array.from(host.querySelectorAll('[data-reel-window]'), column => Array.from(column.querySelectorAll<HTMLElement>('[data-reel-item]')))
  const centered = /^translate3d\(0px,\s*-?0(?:\.0+)?px,\s*0px\)/
  let lastFrame = performance.now()
  let inputAt = lastInput()
  let idle = 0
  let centeredFor = 0

  return new Promise(resolve => {
    const check = (now: number) => {
      if (!host.isConnected) return resolve(false)

      // The reel advances at most 50 ms per frame, including on a busy tab.
      const elapsed = Math.max(0, Math.min(50, now - lastFrame))
      lastFrame = now
      if (inputAt === lastInput()) {
        idle += elapsed
      } else {
        inputAt = lastInput()
        idle = 0
        centeredFor = 0
      }
      const allCentered = columns.every(column => column.some(item => centered.test(item.style.transform)))
      centeredFor = allCentered && !host.querySelector('[data-dragging]') ? centeredFor + elapsed : 0
      if (idle >= 180 && centeredFor >= 65) {
        return resolve(true)
      }
      requestAnimationFrame(check)
    }
    requestAnimationFrame(check)
  })
}

export function BirthdateSettingsPage({ t, navigate }: SettingsPageProps) {
  const [date, setDate] = useState<string | null>(null)
  const [privacy, setPrivacy] = useState(false)
  const [bounds, setBounds] = useState<YearBounds | null>(null)
  const [loading, setLoading] = useState(true)
  const [failed, setFailed] = useState(false)
  const [saving, setSaving] = useState(false)
  const [errors, setErrors] = useState<Record<string, string[]>>({})
  const latestDate = useRef<string | null>(null)
  const reelHost = useRef<HTMLDivElement>(null)
  const lastReelInput = useRef<number | null>(null)
  const submitLock = useRef(false)

  const load = async () => {
    setLoading(true)
    setFailed(false)

    try {
      const response = await colibriAPI().userSettings().getFrom('personal/birthdate')
      const data = (response.data.data || {}) as BirthdateSettings
      latestDate.current = savedDate(data.birth_date)
      setDate(latestDate.current)
      setPrivacy(Boolean(data.privacy_settings?.birthdate_privacy))
      setBounds(yearBounds(data.calendar))
    } catch {
      setFailed(true)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    void load()
  }, [])

  const noteReelInput = (event: PointerEvent<HTMLDivElement> | WheelEvent<HTMLDivElement>) => {
    if (event.target instanceof Element && event.target.closest('[data-reel]')) {
      lastReelInput.current = performance.now()
    }
  }

  const updateDate = useCallback((value: string | null) => {
    latestDate.current = value
    setDate(value)
    setErrors({})
  }, [])

  const save = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (submitLock.current) return
    submitLock.current = true

    try {
      if (reelHost.current && lastReelInput.current !== null) {
        if (!await waitForReelToSettle(reelHost.current, () => lastReelInput.current ?? -Infinity)) return
        lastReelInput.current = null
      }

      setSaving(true)
      setErrors({})
      const [year = '', month = '', day = ''] = latestDate.current?.split('-') ?? []
      await colibriAPI().userSettings().with({
        birth_date: {
          day: day.replace(/^0/, ''),
          month,
          year,
        },
        birthdate_privacy: privacy,
      }).putTo('personal/birthdate/update')
      toast.success({ title: t('toast.forms.changes_saved') })
    } catch (error) {
      setErrors(validationErrors(error))
      toast.error({ title: messageOf(error, t('pages.error')) })
    } finally {
      submitLock.current = false
      setSaving(false)
    }
  }

  const dateErrors = ['birth_date', 'birth_date.month', 'birth_date.day', 'birth_date.year'].flatMap(key => errors[key] ?? [])

  return (
    <SettingsPageFrame
      title={t('settings.birth_date_settings')}
      description={t('settings.forms.birth_date.page_desc')}
      t={t}
      navigate={navigate}
    >
      {loading ? (
        <LoadingState label={t('labels.loading')} />
      ) : failed || !bounds ? (
        <ErrorState message={t('pages.error')} retryLabel={t('pages.retry')} onRetry={() => void load()} />
      ) : (
        <form className="react-settings-form" onSubmit={save} noValidate aria-busy={saving}>
          <Field className="react-settings-field" invalid={dateErrors.length > 0 || undefined}>
            <FieldLabel className="react-settings-field__label">{t('labels.date')}</FieldLabel>
            <div
              ref={reelHost}
              onWheelCapture={noteReelInput}
              onPointerDownCapture={noteReelInput}
              onPointerUpCapture={noteReelInput}
              onKeyDownCapture={() => { lastReelInput.current = null }}
            >
              <BirthdateReel
                mode="date"
                min={bounds.min}
                max={bounds.max}
                value={date}
                onValueChange={updateDate}
                intro={false}
                disabled={saving}
                required
                className="react-settings-date-reel"
              />
            </div>
            {date === null && <FieldDescription className="react-settings-field__hint">{t('labels.not_selected')}</FieldDescription>}
            {dateErrors.length > 0 && (
              <FieldError match={true} className="react-settings-field__errors" role="alert">
                {dateErrors.join(' ')}
              </FieldError>
            )}
          </Field>
          <ToggleField
            label={t('labels.privacy')}
            description={t('settings.forms.birth_date.privacy_helper')}
            checked={privacy}
            onChange={value => {
              setPrivacy(value)
              setErrors({})
            }}
            disabled={saving}
          />
          <div className="react-settings-form__footer">
            <SettingsButton type="submit" disabled={saving} onMouseDown={event => {
              // Blurring the focused segment can retarget a turning reel to the previous date.
              if (lastReelInput.current !== null && reelHost.current?.contains(document.activeElement)) {
                event.preventDefault()
              }
            }}>
              {saving ? `${t('labels.save_changes')}…` : t('labels.save_changes')}
            </SettingsButton>
          </div>
        </form>
      )}
    </SettingsPageFrame>
  )
}
