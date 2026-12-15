import { useRef, useState } from 'react'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import type { SettingsPageProps } from '../types'
import { reportSettingsError } from './api'
import { SecurityLink, SecurityPage, SecurityToggle, SettingsLoad, usePageActive } from './ui'
import './styles.css'

type Credentials = {
  email: string | null
  phone: string | null
  security_settings: { login_notification: boolean }
}

export function CredentialsPage({ t, navigate }: SettingsPageProps) {
  return (
    <SecurityPage title={t('settings.account_credentials')} description={t('settings.forms.account_credentials.page_desc')}>
      <SettingsLoad<Credentials> endpoint="account/credentials/settings" t={t}>
        {data => <CredentialsPanel data={data} t={t} navigate={navigate} />}
      </SettingsLoad>
    </SecurityPage>
  )
}

function CredentialsPanel({ data, t, navigate }: Pick<SettingsPageProps, 't' | 'navigate'> & { data: Credentials }) {
  const [notification, setNotification] = useState(Boolean(data.security_settings.login_notification))
  const [saving, setSaving] = useState(false)
  const busy = useRef(false)
  const active = usePageActive()
  const nav = (key: string) => t(`settings.navigators.${key}`)

  async function updateLoginNotification(value: boolean) {
    if (busy.current) return
    busy.current = true
    setNotification(value)
    setSaving(true)
    try {
      await colibriAPI().userSettings().with({ login_notification: value }).putTo('notifications/login/update')
      toast.success({ title: t('toast.forms.changes_saved') })
    } catch (error) {
      if (active.current) setNotification(notification)
      reportSettingsError(t, error)
    } finally {
      busy.current = false
      if (active.current) setSaving(false)
    }
  }

  return (
    <div className="react-security__stack">
      <div className="react-security__panel">
        <SecurityLink icon="mail" title={nav('email')} caption={data.email ?? ''} onClick={() => navigate('settings_email')} />
        <SecurityLink icon="phone" title={nav('phone')} caption={data.phone || nav('phone_caption')} onClick={() => navigate('settings_phone')} />
        <SecurityLink icon="lock" title={nav('password')} caption={nav('password_caption')} onClick={() => navigate('settings_password')} />
      </div>
      <section className="react-security__group">
        <h2>{nav('security_check')}</h2>
        <div className="react-security__panel">
          <SecurityLink icon="device" title={nav('active_sessions')} caption={nav('active_sessions_caption')} onClick={() => navigate('settings_sessions')} />
          <SecurityToggle checked={notification} onChange={updateLoginNotification} disabled={saving}
            label={nav('login_notification')} description={nav('login_notification_caption')} />
        </div>
      </section>
    </div>
  )
}
