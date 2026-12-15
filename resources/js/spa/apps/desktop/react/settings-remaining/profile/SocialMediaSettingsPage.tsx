import { useEffect, useState } from 'react'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import type { SettingsPageProps } from '../types'
import './styles.css'
import {
  EmptyState,
  ErrorState,
  FieldMessage,
  LoadingState,
  SettingsButton,
  SettingsPageFrame,
  applicationName,
  messageOf,
  validationErrors,
} from './shared'

type SocialLink = {
  url: string
  platform: string
  name: string
}

export function SocialMediaSettingsPage({ t, navigate }: SettingsPageProps) {
  const [links, setLinks] = useState<SocialLink[]>([])
  const [loading, setLoading] = useState(true)
  const [failed, setFailed] = useState(false)
  const [saving, setSaving] = useState(false)
  const [errors, setErrors] = useState<Record<string, string[]>>({})

  const load = async () => {
    setLoading(true)
    setFailed(false)

    try {
      const response = await colibriAPI().userSettings().getFrom('social/settings')
      setLinks((response.data.data?.links || []).map((link: SocialLink) => ({
        url: link.url || '',
        platform: link.platform,
        name: link.name,
      })))
    } catch {
      setFailed(true)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    void load()
  }, [])

  const save = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (saving) return

    setSaving(true)
    setErrors({})
    try {
      await colibriAPI().userSettings().with({ links }).putTo('social/update')
      toast.success({ title: t('toast.forms.changes_saved') })
    } catch (error) {
      setErrors(validationErrors(error))
      toast.error({ title: messageOf(error, t('pages.error')) })
    } finally {
      setSaving(false)
    }
  }

  return (
    <SettingsPageFrame
      title={t('settings.social_media_settings')}
      description={t('settings.forms.social_media.page_desc', { app_name: applicationName() })}
      t={t}
      navigate={navigate}
    >
      {loading ? (
        <LoadingState label={t('labels.loading')} />
      ) : failed ? (
        <ErrorState message={t('pages.error')} retryLabel={t('pages.retry')} onRetry={() => void load()} />
      ) : links.length ? (
        <form className="react-settings-form" onSubmit={save} noValidate>
          <div className="react-settings-form__section-heading">
            <span>{t('settings.forms.social_media.social_media')}</span>
            <small>{t('settings.forms.social_media.not_specified')}</small>
          </div>
          <div className="react-settings-social-list">
            {links.map((link, index) => {
              const linkErrors = errors[`links.${index}.url`] || errors.links
              return (
                <label className="react-settings-field" key={link.platform}>
                  <span className="react-settings-field__label">{link.name}</span>
                  <input
                    type="url"
                    value={link.url}
                    placeholder={t('settings.forms.social_media.not_specified')}
                    disabled={saving}
                    aria-invalid={Boolean(linkErrors?.length)}
                    onChange={event => {
                      const url = event.target.value
                      setLinks(current => current.map((currentLink, currentIndex) => currentIndex === index ? { ...currentLink, url } : currentLink))
                      setErrors(current => {
                        const next = { ...current }
                        delete next[`links.${index}.url`]
                        delete next.links
                        return next
                      })
                    }}
                  />
                  <span className="react-settings-field__hint">
                    {t('settings.forms.social_media.social_media_helper', { platform_name: link.name })}
                  </span>
                  <FieldMessage errors={linkErrors} />
                </label>
              )
            })}
          </div>
          <div className="react-settings-form__footer">
            <SettingsButton type="submit" disabled={saving}>
              {saving ? `${t('labels.save_changes')}…` : t('labels.save_changes')}
            </SettingsButton>
          </div>
        </form>
      ) : (
        <EmptyState icon="◎">{t('empty_state.settings.social_media')}</EmptyState>
      )}
    </SettingsPageFrame>
  )
}
