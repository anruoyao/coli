import { useRef, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import {
  GlassDialog, GlassDialogClose, GlassDialogContent, GlassDialogDescription,
  GlassDialogFooter, GlassDialogTitle, GlassDialogTrigger,
} from '@glass/glass-dialog'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import type { SettingsPageProps } from '../types'
import { reportSettingsError } from './api'
import { SecurityIcon, SecurityPage, SettingsLoad, usePageActive } from './ui'
import './styles.css'

type Session = {
  is_current: boolean
  ip_address: string
  browser: { name: string; version: string }
  os: { name: string; version: string }
  location: { city: string; region: string; country: string; timezone?: string } | null
  is_desktop: boolean
  last_online: string
  is_online: boolean
}

export function SessionsSettingsPage({ t }: SettingsPageProps) {
  return (
    <SecurityPage title={t('settings.active_sessions')} description={t('settings.forms.active_sessions.page_desc')}>
      <SettingsLoad<{ sessions: Session[] }> endpoint="sessions" t={t}>
        {data => <SessionsPanel initialSessions={data.sessions} t={t} />}
      </SettingsLoad>
    </SecurityPage>
  )
}

function SessionsPanel({ initialSessions, t }: { initialSessions: Session[]; t: SettingsPageProps['t'] }) {
  const [sessions, setSessions] = useState(initialSessions)
  const [terminating, setTerminating] = useState(false)
  const [refreshFailed, setRefreshFailed] = useState(false)
  const busy = useRef(false)
  const active = usePageActive()
  const copy = (key: string) => t(`settings.forms.active_sessions.${key}`)
  const current = sessions.find(session => session.is_current)
  const hasOtherSessions = sessions.some(session => !session.is_current)

  async function refreshSessions() {
    try {
      const response = await colibriAPI().userSettings().getFrom('sessions')
      if (active.current) {
        setSessions(response.data.data.sessions)
        setRefreshFailed(false)
      }
    } catch (error) {
      reportSettingsError(t, error)
      if (active.current) setRefreshFailed(true)
    }
  }

  async function terminateOtherSessions() {
    if (busy.current) return
    busy.current = true
    setTerminating(true)
    try {
      await colibriAPI().userSettings().delete('sessions/terminate/other')
      toast.success({ title: t('toast.forms.changes_saved') })
      if (active.current) {
        setSessions(currentSessions => currentSessions.filter(session => session.is_current))
        await refreshSessions()
      }
    } catch (error) {
      reportSettingsError(t, error)
    } finally {
      busy.current = false
      if (active.current) setTerminating(false)
    }
  }

  return (
    <div className="react-security__stack" aria-busy={terminating}>
      {current && (
        <section className="react-security__group">
          <h2>{copy('current_session')}</h2>
          <ul className="react-security__panel react-security__sessions"><SessionItem session={current} t={t} /></ul>
        </section>
      )}
      <section className="react-security__group">
        <h2>{copy('all_sessions')}</h2>
        {sessions.length ? (
          <ul className="react-security__panel react-security__sessions">
            {sessions.map((session, index) => <SessionItem key={`${session.ip_address}-${index}`} session={session} t={t} />)}
          </ul>
        ) : <p className="react-security__description">{t('labels.nothing_found')}</p>}
      </section>
      <GlassDialog alert>
        {hasOtherSessions && (
          <GlassDialogTrigger asChild>
            <GlassButton material="tinted" className="react-security__button react-security__terminate" disabled={terminating}
              icon={<SecurityIcon name="logout" />} iconPosition="start">{copy('terminate_other_sessions')}</GlassButton>
          </GlassDialogTrigger>
        )}
        <GlassDialogContent>
          <GlassDialogTitle>{copy('terminate_other_sessions')}</GlassDialogTitle>
          <GlassDialogDescription>{copy('terminate_other_sessions_helper')}</GlassDialogDescription>
          <GlassDialogFooter>
            <GlassDialogClose disabled={terminating}>{t('labels.cancel')}</GlassDialogClose>
            <GlassDialogClose variant="solid" className="ios-glass-primary" disabled={terminating} action={terminateOtherSessions}>
              {terminating ? t('labels.loading') : copy('terminate_other_sessions')}
            </GlassDialogClose>
          </GlassDialogFooter>
        </GlassDialogContent>
      </GlassDialog>
      {refreshFailed && (
        <div className="react-security__inline-actions">
          <GlassButton material="tinted" className="react-security__button" disabled={terminating} onClick={() => void refreshSessions()}>
            {t('pages.retry')}
          </GlassButton>
        </div>
      )}
    </div>
  )
}

function SessionItem({ session, t }: { session: Session; t: SettingsPageProps['t'] }) {
  const device = [session.os?.name, session.os?.version].filter(Boolean).join(' ')
  const browser = [session.browser?.name, session.browser?.version].filter(Boolean).join(' ')
  const location = session.location && [session.location.city, session.location.region, session.location.country].filter(Boolean).join(', ')
  return (
    <li className="react-security__row react-security__session">
      <span className="react-security__glyph"><SecurityIcon name={session.is_desktop ? 'device' : 'phone'} /></span>
      <div className="react-security__row-text">
        <strong>{[device, browser].filter(Boolean).join(' · ')}</strong>
        <small className="react-security__ip">{session.ip_address}</small>
        <small>{location || t('settings.forms.active_sessions.location_unknown')}</small>
      </div>
      <span className={`react-security__session-status${session.is_online ? ' is-online' : ''}`}>
        {session.is_online ? t('labels.online') : session.last_online}
      </span>
    </li>
  )
}
