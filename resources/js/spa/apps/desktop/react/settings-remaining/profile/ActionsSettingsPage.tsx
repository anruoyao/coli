import { useState } from 'react'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import type { SettingsPageProps } from '../types'
import './styles.css'
import {
  ConfirmDialog,
  FieldMessage,
  SettingsButton,
  SettingsPageFrame,
  messageOf,
  runtimeEmbed,
  validationErrors,
} from './shared'

export function ActionsSettingsPage({ t, navigate }: SettingsPageProps) {
  const [password, setPassword] = useState('')
  const [message, setMessage] = useState('')
  const [errors, setErrors] = useState<Record<string, string[]>>({})
  const [confirmOpen, setConfirmOpen] = useState(false)
  const [pending, setPending] = useState(false)

  const deleteAccount = async () => {
    if (pending) return

    setPending(true)
    setErrors({})
    try {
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
          setConfirmOpen(true)
        }}
        noValidate
      >
        <label className="react-settings-field">
          <span className="react-settings-field__label">{t('settings.forms.actions.password')}</span>
          <input
            type="password"
            value={password}
            maxLength={120}
            autoComplete="current-password"
            placeholder={t('settings.forms.actions.password_placeholder')}
            aria-invalid={Boolean(errors.password?.length)}
            disabled={pending}
            onChange={event => {
              setPassword(event.target.value)
              setErrors(current => ({ ...current, password: [] }))
            }}
          />
          <span className="react-settings-field__hint">{t('settings.forms.actions.password_helper')}</span>
          <FieldMessage errors={errors.password} />
        </label>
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
      <ConfirmDialog
        open={confirmOpen}
        title={t('settings.forms.actions.delete_account')}
        description={t('settings.confirm_delete_account')}
        confirmLabel={t('settings.forms.actions.delete_account')}
        cancelLabel={t('labels.cancel')}
        pending={pending}
        onClose={() => setConfirmOpen(false)}
        onConfirm={() => void deleteAccount()}
      />
    </SettingsPageFrame>
  )
}
