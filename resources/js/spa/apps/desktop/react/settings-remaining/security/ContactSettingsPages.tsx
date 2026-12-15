import { useCallback, useEffect, useRef, useState, type FormEvent } from 'react'
import { GlassButton } from '@glass/glass-button'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import type { SettingsPageProps, SettingsUser } from '../types'
import { reportSettingsError, type FieldErrors } from './api'
import { SaveButton, SecurityField, SecurityPage, SecurityToggle, SettingsLoad, usePageActive } from './ui'
import './styles.css'

type Contact = 'email' | 'phone'
type ContactSettings = {
  email?: string | null
  phone?: string | null
  privacy_settings: { email_privacy?: boolean; phone_privacy?: boolean }
  validation_rules: { email?: { max?: number }; phone?: { max?: number; required?: boolean } }
}
type Confirmation = { email?: string; phone?: string; time_left: number }

const contactCopy = {
  email: { title: 'settings.email_settings', form: 'settings.forms.email_address', field: 'email_address' },
  phone: { title: 'settings.phone_settings', form: 'settings.forms.phone_number', field: 'phone_number' },
}

export function EmailSettingsPage(props: SettingsPageProps) {
  return <ContactSettingsPage {...props} contact="email" />
}

export function PhoneSettingsPage(props: SettingsPageProps) {
  return <ContactSettingsPage {...props} contact="phone" />
}

function ContactSettingsPage({ contact, t, navigate, userData, updateAuthUserProperty }: SettingsPageProps & { contact: Contact }) {
  const copy = contactCopy[contact]
  return (
    <SecurityPage title={t(copy.title)} description={t(`${copy.form}.page_desc`)}
      back={{ label: t('pages.back'), action: () => navigate('settings_credentials') }}>
      <SettingsLoad<ContactSettings> endpoint={`${contact}/settings`} t={t}>
        {data => (
          <ContactForm
            key={contact}
            contact={contact}
            data={data}
            t={t}
            navigate={navigate}
            userId={userData?.id}
            updateAuthUserProperty={updateAuthUserProperty}
          />
        )}
      </SettingsLoad>
    </SecurityPage>
  )
}

function ContactForm({
  contact,
  data,
  t,
  navigate,
  userId,
  updateAuthUserProperty,
}: Pick<SettingsPageProps, 't' | 'navigate' | 'updateAuthUserProperty'> & {
  contact: Contact
  data: ContactSettings
  userId: SettingsUser['id']
}) {
  const copy = contactCopy[contact]
  const privacyField = `${contact}_privacy` as const
  const [value, setValue] = useState(data[contact] ?? '')
  const [privacy, setPrivacy] = useState(Boolean(data.privacy_settings[privacyField]))
  const [errors, setErrors] = useState<FieldErrors>({})
  const [saving, setSaving] = useState(false)
  const active = usePageActive()
  const savingRef = useRef(false)

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (savingRef.current) return
    savingRef.current = true
    setSaving(true)
    setErrors({})
    try {
      const response = await colibriAPI().userSettings().with({
        [contact]: value,
        [privacyField]: privacy,
      }).putTo(`${contact}/update`)
      const result = response.data.data
      if (result.confirmation_required) {
        if (active.current) navigate(`settings_${contact}_confirm`)
      } else {
        updateAuthUserProperty(contact, result[contact] ?? '', userId)
        toast.success({ title: t('toast.forms.changes_saved') })
      }
    } catch (error) {
      const problem = reportSettingsError(t, error)
      if (active.current) setErrors(problem.fields)
    } finally {
      savingRef.current = false
      if (active.current) setSaving(false)
    }
  }

  return (
    <form className="react-security__form" onSubmit={save} noValidate aria-busy={saving}>
      <SecurityField name={contact} type={contact === 'email' ? 'email' : 'tel'}
        autoComplete={contact === 'email' ? 'email' : 'tel'}
        label={t(`${copy.form}.${copy.field}`)} placeholder={t(`${copy.form}.${copy.field}_placeholder`)}
        helper={t(`${copy.form}.${copy.field}_helper`)} limit={data.validation_rules[contact]?.max}
        value={value} onValueChange={next => { setValue(next); setErrors({}) }} errors={errors[contact]} disabled={saving} />
      <SecurityToggle name={privacyField} label={t('labels.privacy')} description={t(`${copy.form}.privacy_helper`)}
        checked={privacy} onChange={setPrivacy} disabled={saving} />
      {!!errors[privacyField]?.length && <p className="react-security__error" role="alert">{errors[privacyField]?.join(' ')}</p>}
      <footer className="react-security__actions"><SaveButton t={t} busy={saving} /></footer>
    </form>
  )
}

export function EmailConfirmationPage(props: SettingsPageProps) {
  return <ContactConfirmationPage {...props} contact="email" />
}

export function PhoneConfirmationPage(props: SettingsPageProps) {
  return <ContactConfirmationPage {...props} contact="phone" />
}

function ContactConfirmationPage({
  contact,
  t,
  navigate,
  userData,
  updateAuthUserProperty,
}: SettingsPageProps & { contact: Contact }) {
  const back = useCallback(() => navigate(`settings_${contact}`), [contact, navigate])
  return (
    <SecurityPage title={t(`settings.${contact}_confirmation`)} back={{ label: t('pages.back'), action: back }}>
      <SettingsLoad<Confirmation> endpoint={`${contact}/check`} t={t} onMissing={back}>
        {data => (
          <ConfirmationForm
            key={contact}
            contact={contact}
            data={data}
            t={t}
            navigate={navigate}
            userId={userData?.id}
            updateAuthUserProperty={updateAuthUserProperty}
          />
        )}
      </SettingsLoad>
    </SecurityPage>
  )
}

function ConfirmationForm({
  contact,
  data,
  t,
  navigate,
  userId,
  updateAuthUserProperty,
}: Pick<SettingsPageProps, 't' | 'navigate' | 'updateAuthUserProperty'> & {
  contact: Contact
  data: Confirmation
  userId: SettingsUser['id']
}) {
  const copy = `settings.forms.${contact}_confirmation`
  const [destination, setDestination] = useState(data[contact] ?? '')
  const [deadline, setDeadline] = useState(() => Date.now() + Math.max(0, Number(data.time_left) || 0) * 1000)
  const [seconds, setSeconds] = useState(() => Math.max(0, Number(data.time_left) || 0))
  const [code, setCode] = useState('')
  const [errors, setErrors] = useState<FieldErrors>({})
  const [busy, setBusy] = useState(false)
  const active = usePageActive()
  const busyRef = useRef(false)
  const expired = seconds <= 0
  const time = `${Math.floor(seconds / 60).toString().padStart(2, '0')}:${(seconds % 60).toString().padStart(2, '0')}`

  useEffect(() => {
    const update = () => setSeconds(Math.max(0, Math.ceil((deadline - Date.now()) / 1000)))
    update()
    if (deadline <= Date.now()) return
    const timer = window.setInterval(() => {
      update()
      if (Date.now() >= deadline) window.clearInterval(timer)
    }, 1000)
    document.addEventListener('visibilitychange', update)
    return () => {
      window.clearInterval(timer)
      document.removeEventListener('visibilitychange', update)
    }
  }, [deadline])

  async function confirm(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (busyRef.current || code.length !== 6 || Date.now() >= deadline) return
    busyRef.current = true
    setBusy(true)
    setErrors({})
    try {
      const response = await colibriAPI().userSettings().with({ code }).sendTo(`${contact}/update/confirm`)
      updateAuthUserProperty(contact, response.data.data[contact], userId)
      toast.success({ title: t(`toast.${contact}_updated`) })
      if (active.current) navigate(`settings_${contact}`)
    } catch (error) {
      const problem = reportSettingsError(t, error)
      if (active.current) setErrors(problem.fields)
    } finally {
      busyRef.current = false
      if (active.current) setBusy(false)
    }
  }

  async function resend() {
    if (busyRef.current || !expired) return
    busyRef.current = true
    setBusy(true)
    setErrors({})
    try {
      const response = await colibriAPI().userSettings().sendTo(`${contact}/update/resend`)
      toast.success({ title: t('toast.confirmation_code_resent') })
      if (active.current) {
        const result: Confirmation = response.data.data
        const duration = Math.max(0, Number(result.time_left) || 0)
        setDestination(result[contact] ?? destination)
        setDeadline(Date.now() + duration * 1000)
        setSeconds(duration)
        setCode('')
      }
    } catch (error) {
      reportSettingsError(t, error)
    } finally {
      busyRef.current = false
      if (active.current) setBusy(false)
    }
  }

  return (
    <form className="react-security__form" onSubmit={confirm} noValidate aria-busy={busy}>
      <p className="react-security__description">{t(`${copy}.page_desc`, { [`new_${contact}`]: destination })}</p>
      <SecurityField name="code" type="text" inputMode="numeric" autoComplete="one-time-code" code
        label={t(`${copy}.confirmation_code`)} value={code} errors={errors.code} disabled={busy || expired}
        onValueChange={next => { setCode(next.replace(/\D/g, '').slice(0, 6)); setErrors({}) }} />
      <p className={`react-security__countdown${expired ? ' is-expired' : ''}`} role={expired ? 'status' : undefined}>
        {expired ? t(`${copy}.confirmation_code_expired`) : t(`${copy}.confirmation_code_helper`, { time })}
      </p>
      <footer className="react-security__actions">
        {expired ? (
          <GlassButton type="button" material="tinted" className="react-security__primary" disabled={busy} onClick={() => void resend()}>
            {busy ? t('labels.loading') : t('settings.resend_code')}
          </GlassButton>
        ) : (
          <GlassButton type="submit" material="tinted" className="react-security__primary" disabled={busy || code.length !== 6}>
            {busy ? t('labels.loading') : t(`${copy}.confirm_${contact}`)}
          </GlassButton>
        )}
      </footer>
    </form>
  )
}
