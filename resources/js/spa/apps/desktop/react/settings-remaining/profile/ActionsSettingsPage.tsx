import { useId, useRef, useState } from 'react'
import { GlassInput } from '@glass/glass-input'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import { confirmAction } from '@D/react/confirmation/confirm-action'
import type { SettingsPageProps } from '../types'
import '../password-input.css'
import './styles.css'
import {
  FieldMessage,
  SettingsButton,
  SettingsPageFrame,
  messageOf,
  runtimeEmbed,
  validationErrors,
} from './shared'

export function ActionsSettingsPage({ t, navigate }: SettingsPageProps) {
  const passwordId = useId()
  const [password, setPassword] = useState('')
  const [message, setMessage] = useState('')
  const [errors, setErrors] = useState<Record<string, string[]>>({})
  const [pending, setPending] = useState(false)
  const busy = useRef(false)
  const passwordInvalid = Boolean(errors.password?.length)

  const deleteAccount = async () => {
    if (pending || busy.current) return

    busy.current = true
    try {
      const answer = await confirmAction({
        title: t('settings.forms.actions.delete_account'),
        description: t('settings.confirm_delete_account'),
        confirmLabel: t('settings.forms.actions.delete_account'),
        cancelLabel: t('labels.cancel'),
      })
      if (answer !== 'confirm') return

      setPending(true)
      setErrors({})
      const response = await colibriAPI().userSettings().with({
        password: password.trim(),
        message: message.trim(),
      }).delete('account/delete')
      toast.success({ title: response.data.message || t('toast.forms.changes_saved') })
      window.setTimeout(() => {
        window.location.assign(runtimeEmbed('routes.user_auth_index', '/'))
      }, 3000)
    } catch (error) {
      setErrors(validationErrors(error))
      toast.error({ title: messageOf(error, t('pages.error')) })
      setPending(false)
    } finally {
      busy.current = false
    }
  }

  return (
    <SettingsPageFrame
      title={t('settings.account_actions')}
      description={t('settings.forms.actions.page_desc')}
      t={t}
      navigate={navigate}
      className="react-settings-page--danger"
    >
      <form
        className="react-settings-form"
        onSubmit={event => {
          event.preventDefault()
          void deleteAccount()
        }}
        noValidate
      >
        <div className="react-settings-field">
          <label className="react-settings-field__label" htmlFor={passwordId}>{t('settings.forms.actions.password')}</label>
          <GlassInput
            id={passwordId}
            name="password"
            type="password"
            value={password}
            maxLength={120}
            autoComplete="current-password"
            placeholder={t('settings.forms.actions.password_placeholder')}
            aria-invalid={passwordInvalid || undefined}
            aria-describedby={passwordInvalid ? `${passwordId}-help ${passwordId}-error` : `${passwordId}-help`}
            disabled={pending}
            clearable={false}
            material="tinted"
            size="lg"
            className="react-settings-password-input w-full"
            inputClassName="react-settings-password-autofill"
            onValueChange={value => {
              setPassword(value)
              setErrors(current => ({ ...current, password: [] }))
            }}
          />
          <span id={`${passwordId}-help`} className="react-settings-field__hint">{t('settings.forms.actions.password_helper')}</span>
          <FieldMessage errors={errors.password} id={`${passwordId}-error`} />
        </div>
        <label className="react-settings-field">
          <span className="react-settings-field__label">{t('settings.forms.actions.message')}</span>
          <textarea
            value={message}
            maxLength={1200}
            rows={5}
            placeholder={t('settings.forms.actions.message_placeholder')}
            aria-invalid={Boolean(errors.message?.length)}
            disabled={pending}
            onChange={event => {
              setMessage(event.target.value)
              setErrors(current => ({ ...current, message: [] }))
            }}
          />
          <span className="react-settings-field__hint">{t('settings.forms.actions.message_helper')}</span>
          <FieldMessage errors={errors.message} />
        </label>
        <div className="react-settings-form__footer react-settings-form__footer--danger">
          <SettingsButton type="submit" variant="danger" disabled={pending}>
            {t('settings.forms.actions.delete_account')}
          </SettingsButton>
        </div>
      </form>
    </SettingsPageFrame>
  )
}
