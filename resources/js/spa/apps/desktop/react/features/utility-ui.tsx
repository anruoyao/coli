import type { ReactNode } from 'react'
import { commonLabel } from './utility-labels'

export function UtilityHeader({ title, eyebrow, back }: {
  title: string
  eyebrow?: string
  back: () => void
}) {
  return <header className="ru-heading">
    <button type="button" className="ru-back" aria-label={commonLabel('back')} onClick={back}>‹</button>
    <div><p>{eyebrow || 'COLIBRIPLUS'}</p><h1>{title}</h1></div>
  </header>
}

export function UtilityState({ loading, error, retry, children }: {
  loading: boolean
  error: string
  retry: () => void
  children: ReactNode
}) {
  if (loading) {
    return <div className="ru-state ru-state--loading" role="status" aria-busy="true">
      <span className="ru-spinner" aria-hidden="true" />
      <span>{commonLabel('loading')}</span>
    </div>
  }
  if (error) {
    return <div className="ru-state ru-state--error" role="alert">
      <p>{error}</p>
      <button type="button" className="ru-plain-action" onClick={retry}>{commonLabel('retry')}</button>
    </div>
  }
  return <>{children}</>
}

export function Feedback({ children, tone = 'error' }: { children: ReactNode; tone?: 'error' | 'success' | 'neutral' }) {
  return <p className={`ru-feedback ru-feedback--${tone}`} role={tone === 'error' ? 'alert' : 'status'}>{children}</p>
}
