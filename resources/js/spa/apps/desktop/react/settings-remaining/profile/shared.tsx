import { type ButtonHTMLAttributes, type ReactNode } from 'react'
import { GlassButton } from '@glass/glass-button'
import { Switch } from '@/kernel/services/liquid-glass/controls'
import '../switch-fallback.css'

type RuntimeWindow = Window & {
  embedder?: (key: string, fallback?: string) => unknown
  config?: (key: string, fallback?: unknown) => unknown
}

export type SettingsError = {
  response?: {
    data?: {
      message?: string
      errors?: Record<string, string | string[]>
    }
  }
}

export function messageOf(error: unknown, fallback: string) {
  const requestError = error as SettingsError
  return requestError?.response?.data?.message || fallback
}

export function validationErrors(error: unknown): Record<string, string[]> {
  const requestError = error as SettingsError
  const errors = requestError?.response?.data?.errors || {}

  return Object.fromEntries(
    Object.entries(errors).map(([key, value]) => [key, Array.isArray(value) ? value.map(String) : [String(value)]]),
  )
}

export function fieldErrors(errors: Record<string, string[]>, field: string) {
  return errors[field] || []
}

export function runtimeEmbed(key: string, fallback = '') {
  if (typeof window === 'undefined') return fallback

  try {
    const value = (window as RuntimeWindow).embedder?.(key, fallback)
    return typeof value === 'string' && value ? value : fallback
  } catch {
    return fallback
  }
}

export function runtimeConfig(key: string, fallback = '') {
  if (typeof window === 'undefined') return fallback

  try {
    const value = (window as RuntimeWindow).config?.(key, fallback)
    return typeof value === 'string' && value ? value : fallback
  } catch {
    return fallback
  }
}

export function applicationName() {
  return runtimeEmbed('config.app.name', runtimeConfig('app.name', 'ColibriPlus'))
}

export function SettingsPageFrame({
  title,
  description,
  t,
  navigate,
  children,
  eyebrow,
  backTo = 'settings_index',
  glassBack = false,
  className = '',
}: {
  title: ReactNode
  description?: ReactNode
  t: (key: string, params?: Record<string, string | number>) => string
  navigate: (name: string, params?: Record<string, unknown>) => void
  children: ReactNode
  eyebrow?: ReactNode
  backTo?: string
  glassBack?: boolean
  className?: string
}) {
  return (
    <section className={`react-settings-page ${className}`.trim()}>
      <header className="react-settings-page__header">
        {glassBack ? (
          <GlassButton material="tinted" size="md" className="react-settings-glass-quiet react-settings-glass-back w-10 !px-0"
            aria-label={t('pages.back')} onClick={() => navigate(backTo)}>
            <span aria-hidden="true">←</span>
          </GlassButton>
        ) : (
          <button type="button" className="react-settings-page__back" aria-label={t('pages.back')} onClick={() => navigate(backTo)}>
            <span aria-hidden="true">←</span>
          </button>
        )}
        <div className="react-settings-page__heading">
          <span className="react-settings-page__eyebrow">{eyebrow || t('settings.settings_and_privacy')}</span>
          <h1>{title}</h1>
          {description && <p>{description}</p>}
        </div>
      </header>
      <div className="react-settings-page__body">{children}</div>
    </section>
  )
}

export function LoadingState({ label }: { label: string }) {
  return (
    <div className="react-settings-state react-settings-state--loading" role="status">
      <span className="react-settings-spinner" aria-hidden="true" />
      <span>{label}</span>
    </div>
  )
}

export function ErrorState({
  message,
  retryLabel,
  onRetry,
  glassRetry = false,
}: {
  message: string
  retryLabel: string
  onRetry: () => void
  glassRetry?: boolean
}) {
  return (
    <div className="react-settings-state react-settings-state--error" role="alert">
      <span className="react-settings-state__mark" aria-hidden="true">!</span>
      <strong>{message}</strong>
      {glassRetry ? (
        <GlassButton material="tinted" className="react-settings-glass-quiet" onClick={onRetry}>{retryLabel}</GlassButton>
      ) : (
        <button type="button" className="react-settings-button react-settings-button--quiet" onClick={onRetry}>
          {retryLabel}
        </button>
      )}
    </div>
  )
}

export function SettingsButton({
  variant = 'primary',
  className = '',
  children,
  ...props
}: ButtonHTMLAttributes<HTMLButtonElement> & {
  variant?: 'primary' | 'quiet' | 'danger' | 'outline'
}) {
  return (
    <button
      {...props}
      className={`react-settings-button react-settings-button--${variant} ${className}`.trim()}
    >
      {children}
    </button>
  )
}

export function FieldMessage({ errors, id }: { errors?: string[]; id?: string }) {
  if (!errors?.length) return null

  return (
    <span id={id} className="react-settings-field__errors" role="alert">
      {errors.join(' ')}
    </span>
  )
}

export function FieldHint({ children }: { children?: ReactNode }) {
  if (!children) return null
  return <span className="react-settings-field__hint">{children}</span>
}

export function ToggleField({
  label,
  description,
  checked,
  onChange,
  disabled = false,
}: {
  label: string
  description?: string
  checked: boolean
  onChange: (checked: boolean) => void
  disabled?: boolean
}) {
  return (
    <div className="react-settings-toggle react-settings-glass-switch">
      <Switch
        label={label}
        description={description}
        labelSide="left"
        size="md"
        checked={checked}
        disabled={disabled}
        onChange={onChange}
      />
    </div>
  )
}

export function UserAvatar({
  user,
  size = 'md',
  verified = false,
}: {
  user?: Record<string, any> | null
  size?: 'sm' | 'md' | 'lg'
  verified?: boolean
}) {
  const name = String(user?.name || user?.username || '?')
  const initials = name
    .split(/\s+/)
    .map(part => part[0])
    .join('')
    .slice(0, 2)
    .toUpperCase()

  return (
    <span className={`react-settings-avatar react-settings-avatar--${size}`}>
      {user?.avatar_url ? <img src={user.avatar_url} alt="" /> : <span aria-hidden="true">{initials}</span>}
      {verified && <b aria-label="Verified">✓</b>}
    </span>
  )
}

export function EmptyState({ icon = '·', children }: { icon?: string; children: ReactNode }) {
  return (
    <div className="react-settings-empty">
      <span className="react-settings-empty__icon" aria-hidden="true">{icon}</span>
      <p>{children}</p>
    </div>
  )
}
