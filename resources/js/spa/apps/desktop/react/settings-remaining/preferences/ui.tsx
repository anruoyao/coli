import { useEffect, useId, useState, type ReactNode } from 'react'
import { GlassButton } from '@glass/glass-button'
import type { SettingsPageProps } from '../types'
import './styles.css'

const icons = {
  back: 'M19 12H5m7 7-7-7 7-7',
  next: 'm9 6 6 6-6 6',
  bell: 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0',
  mail: 'M4 5h16a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Zm-1 2 9 6 9-6',
}

export function PreferenceIcon({ name }: { name: keyof typeof icons }) {
  return (
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      <path d={icons[name]} />
    </svg>
  )
}

export function PreferencePage({ t, navigate, title, description, backTo = 'settings_index', children }: Pick<SettingsPageProps, 't' | 'navigate'> & {
  title: string
  description: string
  backTo?: string
  children: ReactNode
}) {
  const heading = useId()
  return (
    <section className="react-preferences" aria-labelledby={heading}>
      <header className="react-preferences__header">
        <button type="button" className="react-preferences__back" aria-label={t('pages.back')} onClick={() => navigate(backTo)}>
          <PreferenceIcon name="back" />
        </button>
        <div>
          <h1 id={heading}>{title}</h1>
          <p>{description}</p>
        </div>
      </header>
      <div className="react-preferences__body">{children}</div>
    </section>
  )
}

type LoadState<T> = { status: 'loading' | 'error' } | { status: 'ready'; data: T }

export function PreferenceLoad<T>({ load, t, errorKey = 'pages.error', retryKey = 'pages.retry', children }: {
  load: () => Promise<T>
  t: SettingsPageProps['t']
  errorKey?: string
  retryKey?: string
  children: (data: T) => ReactNode
}) {
  const [state, setState] = useState<LoadState<T>>({ status: 'loading' })
  const [attempt, setAttempt] = useState(0)

  useEffect(() => {
    let active = true
    void load().then(data => {
      if (active) setState({ status: 'ready', data })
    }).catch(() => {
      if (active) setState({ status: 'error' })
    })
    return () => { active = false }
  }, [load, attempt])

  if (state.status === 'ready') return children(state.data)
  if (state.status === 'loading') return <p className="react-preferences__state" role="status">{t('labels.loading')}</p>

  return (
    <div className="react-preferences__state">
      <p role="alert">{t(errorKey)}</p>
      <GlassButton material="tinted" size="md" className="react-preferences__button" onClick={() => {
        setState({ status: 'loading' })
        setAttempt(current => current + 1)
      }}>
        {t(retryKey)}
      </GlassButton>
    </div>
  )
}

export function PreferenceChoices<T extends string>({ label, description, options, value, disabled, onSelect }: {
  label: string
  description?: string
  options: readonly { value: T; label: string }[]
  value: T
  disabled: boolean
  onSelect: (value: T) => void
}) {
  const id = useId()
  return (
    <fieldset className="react-preferences__choices" disabled={disabled} aria-describedby={description ? `${id}-description` : undefined}>
      <legend>{label}</legend>
      {description && <p id={`${id}-description`}>{description}</p>}
      <div className="react-preferences__options">
        {options.map(option => (
          <label className="react-preferences__option" key={option.value}>
            <input type="radio" name={id} value={option.value} checked={option.value === value} onChange={() => onSelect(option.value)} />
            <span>{option.label}</span>
          </label>
        ))}
      </div>
    </fieldset>
  )
}
