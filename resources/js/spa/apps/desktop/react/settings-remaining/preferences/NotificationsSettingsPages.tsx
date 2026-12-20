import { useEffect, useState } from 'react'
import { isAxiosError } from 'axios'
import { Switch } from '@/kernel/services/liquid-glass/controls'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import type { SettingsPageProps } from '../types'
import { readSettings, useOptimisticSetting, writeSettings } from './settings'
import { PreferenceIcon, PreferenceLoad, PreferencePage } from './ui'

const channels = [
  { key: 'push', icon: 'bell' },
  { key: 'email', icon: 'mail' },
] as const
type Channel = typeof channels[number]['key']

const groups = [
  ['platform', ['platform_notifications']],
  ['messages', ['direct_messages']],
  ['feedback', ['reactions', 'comments']],
  ['events', ['shared_posts', 'mentions', 'followers', 'follow_request']],
] as const
type NotificationKey = typeof groups[number][1][number]
type NotificationSettings = Record<NotificationKey, boolean>

const loaders = {
  push: () => readSettings<NotificationSettings>('notifications/push/settings'),
  email: () => readSettings<NotificationSettings>('notifications/email/settings'),
}

export function NotificationsSettingsPage({ t, navigate }: SettingsPageProps) {
  return (
    <PreferencePage t={t} navigate={navigate} title={t('settings.notification_settings')} description={t('settings.forms.notif_settings.page_desc')}>
      <div className="react-preferences__panel">
        {channels.map(({ key, icon }) => (
          <button type="button" key={key} className="react-preferences__link" onClick={() => navigate(`settings_${key}_notifications`)}>
            <span className="react-preferences__link-icon"><PreferenceIcon name={icon} /></span>
            <span className="react-preferences__link-copy">
              <strong>{t(`settings.forms.notif_settings.${key}_notifications`)}</strong>
              <small>{t(`settings.forms.notif_settings.${key}_notifications_helper`)}</small>
            </span>
            <PreferenceIcon name="next" />
          </button>
        ))}
      </div>
    </PreferencePage>
  )
}

export function PushNotificationsSettingsPage(props: SettingsPageProps) {
  return <NotificationChannelPage {...props} channel="push" />
}

export function EmailNotificationsSettingsPage(props: SettingsPageProps) {
  return <NotificationChannelPage {...props} channel="email" />
}

function NotificationChannelPage({ channel, t, navigate }: SettingsPageProps & { channel: Channel }) {
  return (
    <PreferencePage t={t} navigate={navigate} backTo="settings_notifications" title={t(`settings.${channel}_notifications`)}
      description={t(`settings.forms.notif_settings.${channel}_notifications_helper`)}>
      <PreferenceLoad load={loaders[channel]} t={t}>
        {initial => <NotificationChoices initial={initial} channel={channel} t={t} />}
      </PreferenceLoad>
    </PreferencePage>
  )
}

function NotificationChoices({ channel, initial, t }: { channel: Channel; initial: NotificationSettings; t: SettingsPageProps['t'] }) {
  const { value, saving, save } = useOptimisticSetting(initial, async next => {
    await writeSettings(`notification/${channel}/update`, next)
  }, t)
  const label = (key: string) => t(`settings.forms.notif_settings.${key}`)

  return (
    <div className="react-preferences__stack" aria-busy={saving}>
      {channel === 'push' && <PushSubscriptionControl t={t} />}
      {groups.map(([group, keys]) => (
        <section className="react-preferences__group" key={group}>
          <h2>{label(group)}</h2>
          <div className="react-preferences__panel">
            {keys.map(key => (
              <div className="react-preferences__switch" key={key}>
                <Switch
                  label={label(key)}
                  description={label(`${key}_helper`)}
                  labelSide="left"
                  checked={Boolean(value[key])}
                  disabled={saving}
                  lensScale={1.2}
                  onChange={checked => {
                    if (checked !== Boolean(value[key])) void save({ ...value, [key]: checked })
                  }}
                />
              </div>
            ))}
          </div>
        </section>
      ))}
    </div>
  )
}

function PushSubscriptionControl({ t }: { t: SettingsPageProps['t'] }) {
  const [subscription, setSubscription] = useState<PushSubscription | null>(null)
  const [supported, setSupported] = useState(false)
  const [available, setAvailable] = useState(false)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    let active = true

    async function initialize() {
      const canUsePush = Boolean(
        window.isSecureContext
        && 'serviceWorker' in navigator
        && 'PushManager' in window
        && 'Notification' in window,
      )

      if (!canUsePush) {
        if (active) {
          setSupported(false)
          setLoading(false)
        }
        return
      }

      if (active) setSupported(true)

      try {
        await navigator.serviceWorker.register('/pwa/service-worker.js')
        const registration = await navigator.serviceWorker.ready
        const currentSubscription = await registration.pushManager.getSubscription()
        let pushAvailable = false

        try {
          const response = await colibriAPI().notifications().getFrom('push/key')
          pushAvailable = Boolean(response.data.data)
        } catch {
          pushAvailable = false
        }

        if (active) {
          setSubscription(currentSubscription)
          setAvailable(pushAvailable)
        }
      } catch {
        if (active) setAvailable(false)
      } finally {
        if (active) setLoading(false)
      }
    }

    void initialize()
    return () => {
      active = false
    }
  }, [])

  async function toggleSubscription() {
    if (loading || !supported) return
    setLoading(true)

    try {
      if (subscription) {
        await colibriAPI().notifications().with({ endpoint: subscription.endpoint }).delete('push/subscriptions')
        await subscription.unsubscribe()
        setSubscription(null)
        return
      }

      const permission = await Notification.requestPermission()
      if (permission !== 'granted') return

      const registration = await navigator.serviceWorker.ready
      const response = await colibriAPI().notifications().getFrom('push/key')
      const publicKey = response.data.data
      if (!publicKey) throw new Error('Web Push is not configured.')

      const created = await registration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: decodePushKey(publicKey),
      })

      try {
        await colibriAPI().notifications().with(created.toJSON()).sendTo('push/subscriptions')
        setSubscription(created)
      } catch (error) {
        await created.unsubscribe()
        throw error
      }
    } catch (error) {
      const message = isAxiosError(error) ? error.response?.data?.message : undefined
      toast.error({ title: typeof message === 'string' && message ? message : t('notifs.push_failed') })
    } finally {
      setLoading(false)
    }
  }

  const label = !supported || (!available && !subscription)
    ? t('notifs.push_unsupported')
    : subscription
      ? t('notifs.push_disable')
      : t('notifs.push_enable')

  return (
    <div className="react-preferences__subscription">
      <button
        type="button"
        className="react-preferences__button"
        disabled={loading || !supported || (!available && !subscription)}
        onClick={() => void toggleSubscription()}
      >
        {label}
      </button>
    </div>
  )
}

function decodePushKey(value: string) {
  const base64 = value.replace(/-/g, '+').replace(/_/g, '/')
  return Uint8Array.from(
    atob(base64.padEnd(Math.ceil(base64.length / 4) * 4, '=')),
    character => character.charCodeAt(0),
  )
}
