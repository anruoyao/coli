import { useEffect, useState } from 'react'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import type { SettingsPageProps } from '../types'
import './styles.css'
import {
  ErrorState,
  LoadingState,
  SettingsButton,
  SettingsPageFrame,
  UserAvatar,
  applicationName,
  messageOf,
  runtimeEmbed,
} from './shared'

type AuthorshipStatus = 'authorized' | 'not_requested' | 'pending' | 'rejected'

export function AuthorshipSettingsPage({ t, navigate, userData }: SettingsPageProps) {
  const [status, setStatus] = useState<AuthorshipStatus>('not_requested')
  const [loading, setLoading] = useState(true)
  const [failed, setFailed] = useState(false)
  const [submitting, setSubmitting] = useState(false)

  const load = async () => {
    setLoading(true)
    setFailed(false)

    try {
      const response = await colibriAPI().userSettings().getFrom('authorship/settings')
      const nextStatus = response.data.data?.status as AuthorshipStatus | undefined
      setStatus(nextStatus || 'not_requested')
    } catch {
      setFailed(true)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    void load()
  }, [])

  const requestAuthorship = async () => {
    if (submitting) return

    setSubmitting(true)
    try {
      await colibriAPI().userSettings().sendTo('authorship/request')
      setStatus('pending')
      toast.success({ title: t('toast.authorship.request_sent') })
    } catch (error) {
      toast.error({ title: messageOf(error, t('pages.error')) })
    } finally {
      setSubmitting(false)
    }
  }

  const authorUrl = runtimeEmbed('routes.become_author', '#')

  return (
    <SettingsPageFrame
      title={t('settings.authorship')}
      description={t('settings.forms.authorship.page_desc')}
      t={t}
      navigate={navigate}
    >
      {loading ? (
        <LoadingState label={t('labels.loading')} />
      ) : failed ? (
        <ErrorState message={t('pages.error')} retryLabel={t('pages.retry')} onRetry={() => void load()} />
      ) : (
        <div className="react-settings-card react-settings-authorship">
          <div className="react-settings-profile">
            <UserAvatar user={userData} size="lg" verified={Boolean(userData?.verified)} />
            <div>
              <strong>{userData?.name || userData?.username || applicationName()}</strong>
              <small>{userData?.username ? `@${userData.username}` : ''}{userData?.caption ? ` · ${userData.caption}` : ''}</small>
            </div>
          </div>
          <div className="react-settings-card__copy">
            <h2>{t('settings.forms.authorship.about_authorship.title')}</h2>
            <p>{t('settings.forms.authorship.about_authorship.line_one')}</p>
            <p>
              <strong>{t('settings.forms.authorship.about_authorship.line_two')}</strong>{' '}
              <a href={String(authorUrl)} target="_blank" rel="noopener noreferrer">{t('labels.learn_more')}</a>
            </p>
          </div>
          <div className="react-settings-divider" />
          {status === 'authorized' ? (
            <div className="react-settings-status-panel react-settings-status-panel--success" role="status">
              <span aria-hidden="true">★</span>
              <div>
                <strong>{t('settings.forms.authorship.authorized.title')}</strong>
                <p>{t('settings.forms.authorship.authorized.desc')}</p>
              </div>
            </div>
          ) : status === 'pending' ? (
            <p className="react-settings-status-copy" role="status">{t('settings.forms.authorship.request_pending')}</p>
          ) : status === 'rejected' ? (
            <p className="react-settings-status-copy react-settings-status-copy--danger" role="status">
              {t('settings.forms.authorship.request_rejected')}
            </p>
          ) : (
            <SettingsButton type="button" disabled={submitting} onClick={() => void requestAuthorship()}>
              {submitting ? `${t('settings.forms.authorship.switch_to_author')}…` : t('settings.forms.authorship.switch_to_author')}
              <span aria-hidden="true">→</span>
            </SettingsButton>
          )}
        </div>
      )}
    </SettingsPageFrame>
  )
}
