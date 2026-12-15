import { useEffect, useRef } from 'react'
import { createApp } from 'vue'
import { Switch } from '@glass/controls/Switch'
import PushSubscriptionButton from '@/kernel/vue/components/notifications/PushSubscriptionButton.vue'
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
      {channel === 'push' && <PushSubscriptionControl />}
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

function PushSubscriptionControl() {
  const host = useRef<HTMLDivElement>(null)
  useEffect(() => {
    if (!host.current) return
    // Keep one implementation of device permissions and the subscription lifecycle.
    const app = createApp(PushSubscriptionButton)
    app.mount(host.current)
    return () => app.unmount()
  }, [])

  return <div className="react-preferences__subscription" ref={host} />
}
