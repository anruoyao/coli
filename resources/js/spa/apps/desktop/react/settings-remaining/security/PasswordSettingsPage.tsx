import { useRef, useState, type FormEvent } from 'react'
import { GlassButton } from '@glass/glass-button'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import type { SettingsPageProps } from '../types'
import { reportSettingsError, type FieldErrors } from './api'
import { SaveButton, SecurityField, SecurityIcon, SecurityPage, SecurityToggle, SettingsLoad, usePageActive } from './ui'
import './styles.css'

type PasswordSettings = { validation_rules: { password: { min?: number; max?: number } } }
type PasswordForm = { password: string; new_password: string; logout_other_devices: boolean }

export function PasswordSettingsPage({ t, navigate }: SettingsPageProps) {
  return (
    <SecurityPage title={t('settings.password_settings')} description={t('settings.forms.password_settings.page_desc')}
      back={{ label: t('pages.back'), action: () => navigate('settings_credentials') }}>
      <SettingsLoad<PasswordSettings> endpoint="password/settings" t={t}>
        {data => <PasswordFormPanel data={data} t={t} />}
      </SettingsLoad>
    </SecurityPage>
  )
}

function PasswordFormPanel({ data, t }: { data: PasswordSettings; t: SettingsPageProps['t'] }) {
  const copy = (key: string) => t(`settings.forms.password_settings.${key}`)
  const [form, setForm] = useState<PasswordForm>({ password: '', new_password: '', logout_other_devices: false })
  const [errors, setErrors] = useState<FieldErrors>({})
  const [saving, setSaving] = useState(false)
  const [generating, setGenerating] = useState(false)
  const busy = useRef(false)
  const active = usePageActive()
  const passwordLabels = { show: t('labels.show_password'), hide: t('labels.hide_password') }

  function update(field: 'password' | 'new_password', value: string) {
    setForm(current => ({ ...current, [field]: value }))
    setErrors(current => ({ ...current, [field]: [] }))
  }

  async function generate() {
    if (busy.current) return
    busy.current = true
    setGenerating(true)
    try {
      const response = await colibriAPI().userSettings().getFrom('password/generate')
      if (active.current) {
        const password: string = response.data.data.password
        update('new_password', password)
        await navigator.clipboard.writeText(password)
        toast.success({ title: copy('new_password_copied') })
      }
    } catch (error) {
      reportSettingsError(t, error)
    } finally {
      busy.current = false
      if (active.current) setGenerating(false)
    }
  }

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (busy.current) return
    busy.current = true
    setSaving(true)
    setErrors({})
    try {
      await colibriAPI().userSettings().with(form).putTo('password/update')
      toast.success({ title: t('toast.forms.changes_saved') })
      if (active.current) setForm(current => ({ ...current, password: '', new_password: '' }))
    } catch (error) {
      const problem = reportSettingsError(t, error)
      if (active.current) setErrors(problem.fields)
    } finally {
      busy.current = false
      if (active.current) setSaving(false)
    }
  }

  return (
    <form className="react-security__form" onSubmit={save} noValidate aria-busy={saving || generating}>
      <SecurityField name="password" autoComplete="current-password" passwordLabels={passwordLabels}
        label={copy('current_password')} placeholder={copy('password_placeholder')} helper={copy('current_password_helper')}
        value={form.password} onValueChange={value => update('password', value)} errors={errors.password} disabled={saving || generating} />
      <SecurityField name="new_password" autoComplete="new-password" passwordLabels={passwordLabels}
        label={copy('new_password')} placeholder={copy('password_placeholder')} helper={copy('new_password_helper')}
        minLength={data.validation_rules.password.min} limit={data.validation_rules.password.max}
        value={form.new_password} onValueChange={value => update('new_password', value)} errors={errors.new_password} disabled={saving || generating} />
      <div className="react-security__inline-actions">
        <GlassButton material="tinted" className="react-security__button" icon={<SecurityIcon name="spark" />} iconPosition="start"
          onClick={() => void generate()} disabled={saving || generating}>
          {generating ? t('labels.loading') : copy('generate_password')}
        </GlassButton>
      </div>
      <SecurityToggle name="logout_other_devices" label={t('labels.security')} description={copy('security_helper')}
        checked={form.logout_other_devices} onChange={value => setForm(current => ({ ...current, logout_other_devices: value }))}
        disabled={saving || generating} />
      {!!errors.logout_other_devices?.length && <p className="react-security__error" role="alert">{errors.logout_other_devices?.join(' ')}</p>}
      <footer className="react-security__actions"><SaveButton t={t} busy={saving} disabled={generating} /></footer>
    </form>
  )
}
