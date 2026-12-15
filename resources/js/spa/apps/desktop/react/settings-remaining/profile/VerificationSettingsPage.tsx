import type { SettingsPageProps } from '../types'
import './styles.css'
import {
  SettingsButton,
  SettingsPageFrame,
  UserAvatar,
  runtimeConfig,
  runtimeEmbed,
} from './shared'

export function VerificationSettingsPage({ t, navigate, userData }: SettingsPageProps) {
  const verified = Boolean(userData?.verification?.status)
  const verificationDate = userData?.verification?.date || t('labels.not_selected')
  const verificationRulesUrl = runtimeEmbed('routes.verification_rules', '#')
  const verificationServiceUrl = runtimeConfig('verification.service_url', '')

  return (
    <SettingsPageFrame
      title={t('settings.account_verification')}
      t={t}
      navigate={navigate}
    >
      {verified ? (
        <div className="react-settings-card react-settings-verification">
          <div className="react-settings-verification__intro">
            <UserAvatar user={userData} size="lg" verified />
            <h2>{t('settings.forms.verification_complete.title')}</h2>
            <p>{t('settings.forms.verification_complete.desc')}</p>
          </div>
          <div className="react-settings-divider" />
          <dl className="react-settings-detail-list">
            <div>
              <dt><span aria-hidden="true">@</span>{t('settings.forms.verification_complete.username')}</dt>
              <dd>{t('settings.forms.verification_complete.username_helper', { username: userData?.username || '' })}</dd>
            </div>
            <div>
              <dt><span aria-hidden="true">✓</span>{t('settings.forms.verification_complete.verification_date')}</dt>
              <dd>{t('settings.forms.verification_complete.verification_date_helper', { date: verificationDate })}</dd>
            </div>
          </dl>
          <div className="react-settings-card__actions">
            <SettingsButton type="button" onClick={() => navigate('home_index')}>
              {t('labels.return_home')}
            </SettingsButton>
          </div>
        </div>
      ) : (
        <div className="react-settings-card react-settings-verification">
          <div className="react-settings-verification__intro">
            <UserAvatar user={userData} size="lg" />
            <h2>{t('settings.forms.verification_settings.title')}</h2>
            <p>{t('settings.forms.verification_settings.desc')}</p>
          </div>
          <div className="react-settings-note">
            <h3>{t('settings.forms.verification_settings.requirements_note.title')}</h3>
            <p>{t('settings.forms.verification_settings.requirements_note.desc')}</p>
            <a href={verificationRulesUrl} target="_blank" rel="noopener noreferrer">
              {t('settings.forms.verification_settings.requirements_note.link')} <span aria-hidden="true">↗</span>
            </a>
          </div>
          <div className="react-settings-card__actions">
            {verificationServiceUrl && (
              <a className="react-settings-button react-settings-button--primary" href={verificationServiceUrl} target="_blank" rel="noopener noreferrer">
                {t('settings.forms.verification_settings.apply_verification_button')}
              </a>
            )}
            <SettingsButton type="button" variant="quiet" onClick={() => navigate('home_index')}>
              {t('labels.cancel')}
            </SettingsButton>
          </div>
        </div>
      )}
    </SettingsPageFrame>
  )
}
