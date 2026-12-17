import { useEffect, useRef, useState } from 'react'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { blockConfirmationCopy, confirmUserBlock } from '@D/react/confirmation/user-block'
import type { SettingsPageProps } from '../types'
import './styles.css'
import {
  EmptyState,
  ErrorState,
  LoadingState,
  SettingsButton,
  SettingsPageFrame,
  UserAvatar,
} from './shared'

type BlockedUser = {
  id: number | string
  name?: string
  username?: string
  avatar_url?: string
  caption?: string
  verified?: boolean
  date?: {
    formatted?: string
  }
}

export function BlockedSettingsPage({ t, navigate }: SettingsPageProps) {
  const [blockedUsers, setBlockedUsers] = useState<BlockedUser[]>([])
  const [loading, setLoading] = useState(true)
  const [failed, setFailed] = useState(false)
  const [pending, setPending] = useState(false)
  const busy = useRef(false)

  const load = async () => {
    setLoading(true)
    setFailed(false)

    try {
      const response = await colibriAPI().relations().getFrom('block/list')
      setBlockedUsers(response.data.data || [])
    } catch {
      setFailed(true)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    void load()
  }, [])

  const unblock = async (user: BlockedUser, returnFocus: HTMLButtonElement) => {
    if (busy.current) return

    busy.current = true
    setPending(true)
    try {
      const changed = await confirmUserBlock(user.id, false, {
        ...blockConfirmationCopy(t, false, user.username || ''),
        returnFocus,
      })
      if (changed) {
        const row = returnFocus.closest('.react-settings-blocked-row')
        const neighbor = row?.nextElementSibling ?? row?.previousElementSibling
        if (returnFocus.isConnected) {
          (neighbor?.querySelector('button') ?? returnFocus.closest('section')?.querySelector('header button'))?.focus()
        }
        setBlockedUsers(current => current.filter(item => item.id !== user.id))
      }
    } finally {
      busy.current = false
      setPending(false)
    }
  }

  return (
    <SettingsPageFrame
      title={t('settings.blocked_accounts')}
      description={t('settings.forms.blocked.page_desc')}
      t={t}
      navigate={navigate}
    >
      {loading ? (
        <LoadingState label={t('labels.loading')} />
      ) : failed ? (
        <ErrorState message={t('pages.error')} retryLabel={t('pages.retry')} onRetry={() => void load()} />
      ) : blockedUsers.length ? (
        <div className="react-settings-blocked-list" aria-busy={pending}>
          {blockedUsers.map(user => (
            <div className="react-settings-blocked-row" key={user.id}>
              <button
                type="button"
                className="react-settings-profile react-settings-profile--button"
                onClick={() => user.username && navigate('profile_index', { id: user.username })}
              >
                <UserAvatar user={user} size="md" verified={Boolean(user.verified)} />
                <span>
                  <strong>{user.name || user.username}</strong>
                  <small>
                    {user.username ? `@${user.username}` : ''}
                    {user.caption ? ` · ${user.caption}` : ''}
                    {user.date?.formatted ? ` · ${user.date.formatted}` : ''}
                  </small>
                </span>
              </button>
              <SettingsButton
                type="button"
                variant="outline"
                aria-disabled={pending || undefined}
                onClick={event => void unblock(user, event.currentTarget)}
              >
                {t('labels.unblock')}
              </SettingsButton>
            </div>
          ))}
        </div>
      ) : (
        <EmptyState icon="♢">{t('settings.forms.blocked.no_blocked_users')}</EmptyState>
      )}
    </SettingsPageFrame>
  )
}
