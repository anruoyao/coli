import { useEffect, useState } from 'react'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import type { SettingsPageProps } from '../types'
import './styles.css'
import {
  ConfirmDialog,
  EmptyState,
  ErrorState,
  LoadingState,
  SettingsButton,
  SettingsPageFrame,
  UserAvatar,
  messageOf,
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
  const [selectedUser, setSelectedUser] = useState<BlockedUser | null>(null)
  const [loading, setLoading] = useState(true)
  const [failed, setFailed] = useState(false)
  const [pending, setPending] = useState(false)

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

  const unblock = async () => {
    if (!selectedUser || pending) return

    const user = selectedUser
    setPending(true)
    try {
      await colibriAPI().relations().with({ blocked_id: user.id }).sendTo('block/user')
      setBlockedUsers(current => current.filter(item => item.id !== user.id))
      toast.success({ title: t('toast.forms.changes_saved') })
    } catch (error) {
      toast.error({ title: messageOf(error, t('pages.error')) })
    } finally {
      setPending(false)
      setSelectedUser(null)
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
                disabled={pending}
                onClick={() => setSelectedUser(user)}
              >
                {t('labels.unblock')}
              </SettingsButton>
            </div>
          ))}
        </div>
      ) : (
        <EmptyState icon="♢">{t('settings.forms.blocked.no_blocked_users')}</EmptyState>
      )}
      <ConfirmDialog
        open={Boolean(selectedUser)}
        title={t('prompt.unblock_user.title')}
        description={t('prompt.unblock_user.description')}
        confirmLabel={t('prompt.unblock_user.confirm')}
        cancelLabel={t('labels.cancel')}
        pending={pending}
        onClose={() => setSelectedUser(null)}
        onConfirm={() => void unblock()}
      />
    </SettingsPageFrame>
  )
}
