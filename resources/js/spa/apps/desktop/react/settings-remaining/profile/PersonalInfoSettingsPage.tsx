import { useEffect, useState } from 'react'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import type { SettingsPageProps } from '../types'
import './styles.css'
import { ErrorState, LoadingState, SettingsButton, SettingsPageFrame, applicationName } from './shared'

type PersonalInfo = {
  country?: string | null
  birth_date?: string | null
  city?: string | null
}

type PersonalInfoLinkProps = {
  title: string
  caption: string
  icon: string
  onClick: () => void
}

function PersonalInfoLink({ title, caption, icon, onClick }: PersonalInfoLinkProps) {
  return (
    <button type="button" className="react-settings-link-row" onClick={onClick}>
      <span className="react-settings-link-row__icon" aria-hidden="true">{icon}</span>
      <span className="react-settings-link-row__copy">
        <strong>{title}</strong>
        <small>{caption}</small>
      </span>
      <span className="react-settings-link-row__arrow" aria-hidden="true">→</span>
    </button>
  )
}

export function PersonalInfoSettingsPage({ t, navigate }: SettingsPageProps) {
  const [personalInfo, setPersonalInfo] = useState<PersonalInfo | null>(null)
  const [loading, setLoading] = useState(true)
  const [failed, setFailed] = useState(false)

  const load = async () => {
    setLoading(true)
    setFailed(false)

    try {
      const response = await colibriAPI().userSettings().getFrom('personal/settings')
      setPersonalInfo(response.data.data || {})
    } catch {
      setFailed(true)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    void load()
  }, [])

  return (
    <SettingsPageFrame
      title={t('settings.personal_info_settings')}
      description={t('settings.forms.personal_info.page_desc')}
      t={t}
      navigate={navigate}
    >
      {loading ? (
        <LoadingState label={t('labels.loading')} />
      ) : failed ? (
        <ErrorState message={t('pages.error')} retryLabel={t('pages.retry')} onRetry={() => void load()} />
      ) : personalInfo ? (
        <div className="react-settings-link-list">
          <PersonalInfoLink
            icon="◷"
            title={t('labels.birth_date')}
            caption={personalInfo.birth_date || t('settings.forms.personal_info.birth_date_helper', { app_name: applicationName() })}
            onClick={() => navigate('settings_birthdate')}
          />
          <PersonalInfoLink
            icon="◎"
            title={t('settings.forms.personal_info.country')}
            caption={personalInfo.country || t('settings.forms.personal_info.country_helper')}
            onClick={() => navigate('settings_country')}
          />
          <PersonalInfoLink
            icon="⌂"
            title={t('settings.forms.personal_info.residence_city')}
            caption={personalInfo.city || t('settings.forms.personal_info.residence_city_helper')}
            onClick={() => navigate('settings_city')}
          />
        </div>
      ) : null}
      <div className="react-settings-page__footer">
        <SettingsButton type="button" variant="quiet" onClick={() => navigate('settings_account')}>
          {t('settings.your_account')}
        </SettingsButton>
      </div>
    </SettingsPageFrame>
  )
}
