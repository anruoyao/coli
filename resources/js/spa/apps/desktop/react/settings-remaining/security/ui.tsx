import { useEffect, useId, useRef, useState, type ComponentProps, type ReactNode } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassInput } from '@glass/glass-input'
import { Switch } from '@/kernel/services/liquid-glass/controls'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import type { SettingsPageProps } from '../types'
import { readSettingsError } from './api'
import '../password-input.css'
import './styles.css'

type Translate = SettingsPageProps['t']
type IconName = 'back' | 'forward' | 'mail' | 'phone' | 'lock' | 'device' | 'eye' | 'eyeOff' | 'spark' | 'logout'

const icons: Record<IconName, ReactNode> = {
  back: <path d="m15 18-6-6 6-6" />,
  forward: <path d="m9 18 6-6-6-6" />,
  mail: <><rect x="3" y="5" width="18" height="14" rx="2" /><path d="m4 7 8 6 8-6" /></>,
  phone: <><rect x="7" y="2.5" width="10" height="19" rx="2.5" /><path d="M11 18.5h2" /></>,
  lock: <><rect x="5" y="10" width="14" height="11" rx="2" /><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4.5v2" /></>,
  device: <><rect x="3" y="4" width="18" height="13" rx="2" /><path d="M12 17v4m-4 0h8" /></>,
  eye: <><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z" /><circle cx="12" cy="12" r="2.5" /></>,
  eyeOff: <path d="m3 3 18 18M10.7 6.1 12 6c6.5 0 10 6 10 6a16 16 0 0 1-2.6 3.1M6.1 7.9A16 16 0 0 0 2 12s3.5 6 10 6c1.5 0 2.9-.3 4.1-.9" />,
  spark: <path d="M12 2.5 14.6 9l6.9 3-6.9 2.8L12 21.5l-2.7-6.7L2.5 12l6.8-3L12 2.5Z" />,
  logout: <path d="M10 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h4m-1-9h11m-4-4 4 4-4 4" />,
}

export function SecurityIcon({ name }: { name: IconName }) {
  return (
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.65" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      {icons[name]}
    </svg>
  )
}

export function SecurityPage({ title, description, back, children }: {
  title: string
  description?: string
  back?: { label: string; action: () => void }
  children: ReactNode
}) {
  const heading = useId()
  return (
    <section className="react-security" aria-labelledby={heading}>
      <header className="react-security__header">
        {back && (
          <GlassButton material="tinted" size="md" className="react-security__button react-security__back w-10 !px-0"
            aria-label={back.label} icon={<SecurityIcon name="back" />} onClick={back.action} />
        )}
        <div>
          <h1 id={heading}>{title}</h1>
          {description && <p>{description}</p>}
        </div>
      </header>
      {children}
    </section>
  )
}

type LoadState<T> =
  | { status: 'loading' }
  | { status: 'ready'; data: T }
  | { status: 'error'; problem: ReturnType<typeof readSettingsError> }

export function SettingsLoad<T>({ endpoint, t, onMissing, children }: {
  endpoint: string
  t: Translate
  onMissing?: () => void
  children: (data: T, reload: () => void) => ReactNode
}) {
  const [state, setState] = useState<LoadState<T>>({ status: 'loading' })
  const [version, setVersion] = useState(0)
  const reload = () => {
    setState({ status: 'loading' })
    setVersion(current => current + 1)
  }

  useEffect(() => {
    let ignore = false
    async function load() {
      try {
        const response = await colibriAPI().userSettings().getFrom(endpoint)
        if (!ignore) setState({ status: 'ready', data: response.data.data })
      } catch (error) {
        if (!ignore) setState({ status: 'error', problem: readSettingsError(error) })
      }
    }
    void load()
    return () => { ignore = true }
  }, [endpoint, version])

  const isMissing = state.status === 'error' && state.problem.status === 404
  useEffect(() => {
    if (isMissing) onMissing?.()
  }, [isMissing, onMissing])

  if (state.status === 'loading' || (isMissing && onMissing)) {
    return <div className="react-security__state" role="status">{t('labels.loading')}</div>
  }
  if (state.status === 'error') {
    return (
      <div className="react-security__state">
        <p role="alert">{state.problem.message || t('pages.error')}</p>
        <GlassButton material="tinted" className="react-security__button" onClick={reload}>{t('pages.retry')}</GlassButton>
      </div>
    )
  }
  return children(state.data, reload)
}

// Mutations may finish after the visitor has already navigated away.
export function usePageActive() {
  const active = useRef(true)
  useEffect(() => {
    active.current = true
    return () => { active.current = false }
  }, [])
  return active
}

export function SecurityLink({ title, caption, icon, onClick }: {
  title: string
  caption: string
  icon: IconName
  onClick: () => void
}) {
  return (
    <button type="button" className="react-security__row react-security__link" onClick={onClick}>
      <span className="react-security__glyph"><SecurityIcon name={icon} /></span>
      <span className="react-security__row-text"><strong>{title}</strong>{caption && <small>{caption}</small>}</span>
      <span className="react-security__chevron"><SecurityIcon name="forward" /></span>
    </button>
  )
}

export function SecurityToggle(props: Pick<ComponentProps<typeof Switch>, 'label' | 'description' | 'checked' | 'onChange' | 'disabled' | 'name'>) {
  return (
    <div className="react-security__toggle">
      <Switch {...props} size="md" labelSide="left" />
    </div>
  )
}

type FieldProps = Pick<ComponentProps<typeof GlassInput>,
  'name' | 'type' | 'placeholder' | 'autoComplete' | 'inputMode' | 'disabled' | 'minLength'>
  & {
    label: string
    value: string
    onValueChange: (value: string) => void
    helper?: string
    errors?: string[]
    limit?: number
    code?: boolean
    passwordLabels?: { show: string; hide: string }
  }

export function SecurityField({ label, value, onValueChange, helper, errors, limit, code, passwordLabels, ...input }: FieldProps) {
  const id = useId()
  const [visible, setVisible] = useState(false)
  const invalid = Boolean(errors?.length)
  const describedBy = [helper && `${id}-help`, invalid && `${id}-error`].filter(Boolean).join(' ') || undefined
  const inputClassName = [
    code && 'react-security__code',
    (passwordLabels || input.type === 'password') && 'react-settings-password-autofill',
  ].filter(Boolean).join(' ')

  return (
    <div className="react-security__field">
      <label htmlFor={id}>{label}</label>
      <GlassInput
        {...input}
        id={id}
        type={passwordLabels ? (visible ? 'text' : 'password') : input.type}
        aria-invalid={invalid || undefined}
        aria-describedby={describedBy}
        value={value}
        onValueChange={onValueChange}
        clearable={false}
        material="tinted"
        size="lg"
        className={`react-security__input w-full${invalid ? ' is-invalid' : ''}`}
        inputClassName={inputClassName}
        end={passwordLabels && (
          <button type="button" className="react-security__reveal" aria-controls={id}
            aria-label={visible ? passwordLabels.hide : passwordLabels.show} onClick={() => setVisible(current => !current)}>
            <SecurityIcon name={visible ? 'eyeOff' : 'eye'} />
          </button>
        )}
      />
      {invalid && <p className="react-security__error" id={`${id}-error`} role="alert">{errors?.join(' ')}</p>}
      {(helper || limit !== undefined) && (
        <div className="react-security__field-note">
          {helper && <span id={`${id}-help`}>{helper}</span>}
          {limit !== undefined && (
            <small className={value.length > limit ? 'react-security__error' : undefined}>{value.length}/{limit}</small>
          )}
        </div>
      )}
    </div>
  )
}

export function SaveButton({ t, busy, disabled }: { t: Translate; busy: boolean; disabled?: boolean }) {
  return (
    <GlassButton type="submit" material="tinted" size="md" className="react-security__primary" disabled={busy || disabled}>
      {busy ? t('labels.loading') : t('labels.save_changes')}
    </GlassButton>
  )
}
