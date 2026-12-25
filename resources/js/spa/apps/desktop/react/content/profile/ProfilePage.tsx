import { useCallback, useEffect, useMemo, useRef, useState, type ChangeEvent, type ReactNode } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassButtonGroup, GlassButtonGroupItem } from '@glass/glass-button-group'
import { GlassMenu, GlassMenuContent, GlassMenuItem, GlassMenuTrigger } from '@glass/glass-menu'
import { GlassTabs } from '@glass/glass-tabs'
import { colibriEventBus } from '@/kernel/events/bus/index.js'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { colibriFollow } from '@/kernel/services/follows/index.js'
import { colibriTranslator } from '@/kernel/services/translator/index.js'
import { mdInlineRenderer } from '@/kernel/helpers/md/index.js'
import { confirmAction, type ConfirmationOptions } from '@D/react/confirmation/confirm-action'
import { confirmUserBlock, type BlockConfirmationCopy } from '@D/react/confirmation/user-block'
import ProfilePostCard, { type PostData, type PostLabels } from './ProfilePostCard'
import CreatorMembershipPlans from './CreatorMembershipPlans'

type RouteLocation = {
  name: string
  params?: Record<string, string | number | string[]>
  query?: Record<string, string | number | string[] | undefined>
  hash?: string
}

type CountValue = { raw?: number; formatted?: string | number }

type ProfileData = {
  id: number | string
  name: string
  first_name?: string
  last_name?: string
  username: string
  caption?: string | null
  avatar_url?: string
  cover_url?: string
  profile_url?: string
  bio?: string | null
  website?: string | null
  country?: string | null
  country_name?: string | null
  city?: string | null
  join_date?: { raw?: number; formatted?: string } | null
  verified?: boolean
  membership_badge?: boolean
  followers_count?: CountValue | null
  following_count?: CountValue | null
  publications_count?: CountValue | null
  commission_reviews?: {
    reviews_count?: number
    average_rating?: number
    reviews?: Array<{ created_at?: string; rating?: number; comment?: string; client?: { name?: string } }>
  }
  meta?: {
    is_owner?: boolean
    permissions?: Record<string, boolean>
    relationship?: {
      follow?: { following?: boolean; requested?: boolean; followed_by?: boolean }
      block?: { blocking?: boolean; blocked_by?: boolean }
      muting?: { muting?: boolean }
    }
  }
}

type ProfileLabels = {
  tabs: { posts: string; media: string; info: string; collections: string }
  back: string
  error: string
  retry: string
  loading: string
  loadMore: string
  viewAvatar: string
  viewCover: string
  information: string
  contacts: string
  joinDate: string
  location: string
  birthDate: string
  age: string
  gender: string
  phone: string
  profileUnavailable: string
  profilePrivateInfo: string
  lastSeen: (time: string) => string
  yearsOld: (age: number) => string
  joinedAt: (date: string) => string
  followersCount: (count: number) => string
  followingCount: (count: number) => string
  postsCount: (count: number) => string
  editProfile: string
  follow: string
  unfollow: string
  requested: string
  sendMessage: string
  profileActions: string
  copyLink: string
  copied: string
  about: string
  mention: (username: string) => string
  mute: (username: string) => string
  unmute: (username: string) => string
  block: (username: string) => string
  unblock: (username: string) => string
  blockConfirmation: (blocking: boolean, username: string) => BlockConfirmationCopy
  report: (username: string) => string
  sanction: string
  sanctionConfirmation: (username: string) => ConfirmationOptions
  settings: string
  uploadAvatar: string
  uploadCover: string
  accountSettings: string
  uploadFailed: string
  onlyVerified: string
  noFollowers: (name: string) => string
  noVerifiedFollowers: (name: string) => string
  noFollowing: (name: string) => string
  noVerifiedFollowing: (name: string) => string
  noPosts: string
  noMedia: string
  noCollections: string
  collectionsLoadFailed: string
  collectionRetry: string
  collectionPosts: string
  collectionFollowers: string
  collectionFollowing: string
  collectionVisibility: (value: string) => string
  reviews: string
  member: string
  translating: string
  translatedFrom: (language: string) => string
  showUntranslated: string
  post: PostLabels
}

export type ProfilePageProps = {
  profileId: string
  routeName: string
  routePath: string
  routeQuery: Record<string, string | string[] | undefined>
  routeHash: string
  isGuest: boolean
  locale: string
  labels: ProfileLabels
  navigate: (destination: RouteLocation) => void
  back: () => void
  requestGate: (payload?: { returnTo?: string }) => void
  openLightbox: (data: { albumName: string; date?: string; images: string[] }) => void
  updateUser: (key: string, value: string) => void
}

function notify(kind: 'success' | 'error', message: string) {
  const target = globalThis as typeof globalThis & {
    toastSuccess?: (value: string) => void
    toastError?: (value: string) => void
  }
  if (kind === 'success') target.toastSuccess?.(message)
  else target.toastError?.(message)
}

function errorMessage(error: any, fallback: string) {
  return error?.response?.data?.message || fallback
}

function Icon({ name }: { name: 'back' | 'calendar' | 'location' | 'mail' | 'phone' | 'more' | 'camera' | 'pencil' | 'close' | 'users' | 'link' }) {
  const paths = {
    back: <><path d="m14.5 5-7 7 7 7" /><path d="M8 12h12" /></>,
    calendar: <><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M7 3v4M17 3v4M3 10h18" /></>,
    location: <><path d="M19 10c0 5-7 10-7 10S5 15 5 10a7 7 0 1 1 14 0Z" /><circle cx="12" cy="10" r="2.2" /></>,
    mail: <><rect x="3" y="5" width="18" height="14" rx="2" /><path d="m4 7 8 6 8-6" /></>,
    phone: <path d="M7 4h3l1.5 4-2 1.5a13 13 0 0 0 5 5l1.5-2 4 1.5v3a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 5 6.2 2 2 0 0 1 7 4Z" />,
    more: <><circle cx="5" cy="12" r="1" /><circle cx="12" cy="12" r="1" /><circle cx="19" cy="12" r="1" /></>,
    camera: <><path d="M4 8h3l1.5-2h7L17 8h3v11H4V8Z" /><circle cx="12" cy="13" r="3" /></>,
    pencil: <><path d="m4 16-.8 4.8L8 20l11-11-4-4L4 16Z" /><path d="m13 6 4 4" /></>,
    close: <><path d="m6 6 12 12M18 6 6 18" /></>,
    users: <><circle cx="9" cy="8" r="3" /><path d="M3.5 19a5.5 5.5 0 0 1 11 0M16 5.5a3 3 0 0 1 0 5.8M16 14a5 5 0 0 1 4.5 5" /></>,
    link: <><path d="M10 13a5 5 0 0 0 7.1 0l1.4-1.4a5 5 0 0 0-7.1-7.1L10.2 5.7" /><path d="M14 11a5 5 0 0 0-7.1 0l-1.4 1.4a5 5 0 0 0 7.1 7.1l1.2-1.2" /></>,
  }
  return (
    <svg className="react-profile-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      {paths[name]}
    </svg>
  )
}

function formatDate(value: unknown, locale: string) {
  if (!value) return ''
  const date = new Date(String(value))
  if (Number.isNaN(date.getTime())) return String(value)
  return date.toLocaleDateString(locale, { dateStyle: 'medium' })
}

function ProfileSkeleton() {
  return (
    <div className="react-profile-skeletons" role="status" aria-busy="true">
      <span className="react-profile-skeletons__cover" />
      <div className="react-profile-skeletons__copy"><i /><i /><i /></div>
      <i className="react-profile-skeletons__line" />
      <i className="react-profile-skeletons__line" />
      <i className="react-profile-skeletons__line" />
    </div>
  )
}

function EmptyState({ children, action, actionLabel }: { children: ReactNode; action?: () => void; actionLabel?: string }) {
  return (
    <div className="react-profile-state">
      <p>{children}</p>
      {action && <GlassButton size="md" material="tinted" onClick={action}>{actionLabel}</GlassButton>}
    </div>
  )
}

function ProfileActions({
  profile,
  isGuest,
  labels,
  navigate,
  requestGate,
  onEdit,
  onProfilePatch,
  onBlockChanged,
}: {
  profile: ProfileData
  isGuest: boolean
  labels: ProfileLabels
  navigate: ProfilePageProps['navigate']
  requestGate: ProfilePageProps['requestGate']
  onEdit: () => void
  onProfilePatch: (patch: Partial<ProfileData>) => void
  onBlockChanged: () => Promise<void>
}) {
  const [relationship, setRelationship] = useState(profile.meta?.relationship?.follow || {})
  const [muted, setMuted] = useState(Boolean(profile.meta?.relationship?.muting?.muting))
  const [pending, setPending] = useState('')
  const blocking = Boolean(profile.meta?.relationship?.block?.blocking)
  const confirmationPending = useRef(false)
  const menu = useRef<HTMLDivElement>(null)
  const mounted = useRef(true)

  useEffect(() => {
    mounted.current = true
    return () => { mounted.current = false }
  }, [])

  useEffect(() => {
    setRelationship(profile.meta?.relationship?.follow || {})
    setMuted(Boolean(profile.meta?.relationship?.muting?.muting))
  }, [profile.id, profile.meta?.relationship])

  const guard = () => {
    if (!isGuest) return true
    requestGate({})
    return false
  }

  const follow = async () => {
    if (!guard() || pending === 'follow') return
    setPending('follow')
    try {
      const response = await colibriFollow().user(profile.id).follow()
      const next = response?.relationship?.follow
      if (!next) {
        notify('error', response?.message || 'Unable to update follow status.')
        return
      }
      setRelationship(next)
      onProfilePatch({ meta: { ...profile.meta, relationship: { ...profile.meta?.relationship, follow: next } } })
    } catch (error) {
      notify('error', errorMessage(error, labels.error))
    } finally {
      setPending('')
    }
  }

  const mute = async () => {
    if (!guard() || pending === 'mute') return
    setPending('mute')
    try {
      const response = await colibriAPI().relations().with({ muted_id: profile.id }).sendTo('mute/user')
      const next = Boolean(response.data.data?.meta?.relationship?.muting?.muting ?? response.data.data?.relationship?.muting?.muting)
      setMuted(next)
      notify('success', next ? labels.mute(profile.username) : labels.unmute(profile.username))
    } catch (error) {
      notify('error', errorMessage(error, labels.error))
    } finally {
      setPending('')
    }
  }

  const block = async () => {
    if (!profile.meta?.permissions?.can_block || !guard() || pending || confirmationPending.current) return

    confirmationPending.current = true
    setPending('block')
    try {
      const changed = await confirmUserBlock(profile.id, !blocking, {
        ...labels.blockConfirmation(!blocking, profile.username),
        returnFocus: menu.current?.querySelector('button'),
      })
      if (changed && mounted.current) await onBlockChanged()
    } finally {
      confirmationPending.current = false
      if (mounted.current) setPending('')
    }
  }

  const sanction = async () => {
    if (!profile.meta?.permissions?.can_sanction || !guard() || pending || confirmationPending.current) return

    confirmationPending.current = true
    setPending('sanction')
    try {
      const answer = await confirmAction({
        ...labels.sanctionConfirmation(profile.username),
        returnFocus: menu.current?.querySelector('button'),
      })
      if (answer !== 'confirm') return
      await colibriAPI().admin().with({ user_id: profile.id }).delete('profile/delete')
      if (mounted.current) navigate({ name: 'home_index' })
    } catch (error) {
      notify('error', errorMessage(error, labels.error))
    } finally {
      confirmationPending.current = false
      if (mounted.current) setPending('')
    }
  }

  const select = async (action: string) => {
    if (action === 'edit') return onEdit()
    if (action === 'message') {
      if (!guard() || pending === 'message') return
      setPending('message')
      try {
        const response = await colibriAPI().messenger().with({ user_id: profile.id }).sendTo('chats/create')
        navigate({ name: 'messenger_chat', params: { chat_id: String(response.data.data.chat_id) } })
      } catch (error) {
        notify('error', errorMessage(error, labels.error))
      } finally {
        setPending('')
      }
      return
    }
    if (action === 'sanction') return void sanction()
    if (action === 'about') return navigate({ name: 'profile_info', params: { id: profile.username } })
    if (action === 'settings') return navigate({ name: 'settings_account' })
    if (action === 'mention') {
      if (guard()) colibriEventBus.emit('post-editor:open', { mentionName: profile.username })
      return
    }
    if (action === 'copy') {
      try {
        await navigator.clipboard.writeText(profile.profile_url || `${window.location.origin}/@${profile.username}`)
        notify('success', labels.copied)
      } catch {
        notify('error', labels.error)
      }
      return
    }
    if (action === 'mute') return void mute()
    if (action === 'block') return void block()
    if (action === 'report') {
      if (guard()) colibriEventBus.emit('report:open', { type: 'user', reportableId: profile.id })
    }
  }

  const canFollow = Boolean(profile.meta?.permissions?.can_follow)
  const followLabel = relationship.following ? labels.unfollow : relationship.requested ? labels.requested : labels.follow

  return (
    <div className="react-profile-actions">
      <div className="react-profile-actions__menu" ref={menu}>
        <GlassMenu tempo="default">
          <GlassButtonGroup aria-label={labels.profileActions} size="lg" className="react-profile-actions__menu-group">
            <GlassMenuTrigger asChild>
              <GlassButtonGroupItem aria-label={labels.profileActions} className="react-profile-actions__menu-trigger"><Icon name="more" /></GlassButtonGroupItem>
            </GlassMenuTrigger>
          </GlassButtonGroup>
          <GlassMenuContent align="end" aria-label={labels.profileActions} className="react-profile-actions__glass-menu">
            {profile.meta?.permissions?.can_sanction && <GlassMenuItem destructive disabled={Boolean(pending)} onSelect={() => void select('sanction')}>{labels.sanction}</GlassMenuItem>}
            {profile.meta?.permissions?.can_message && <GlassMenuItem disabled={pending === 'message'} onSelect={() => void select('message')}>{labels.sendMessage}</GlassMenuItem>}
            {profile.meta?.permissions?.can_mention && <GlassMenuItem onSelect={() => void select('mention')}>{labels.mention(profile.username)}</GlassMenuItem>}
            <GlassMenuItem onSelect={() => void select('copy')}>{labels.copyLink}</GlassMenuItem>
            {!isGuest && <GlassMenuItem onSelect={() => void select('about')}>{labels.about}</GlassMenuItem>}
            {profile.meta?.is_owner && <GlassMenuItem onSelect={() => void select('settings')}>{labels.settings}</GlassMenuItem>}
            {profile.meta?.permissions?.can_mute && <GlassMenuItem disabled={Boolean(pending)} onSelect={() => void select('mute')}>{muted ? labels.unmute(profile.username) : labels.mute(profile.username)}</GlassMenuItem>}
            {profile.meta?.permissions?.can_block && <GlassMenuItem destructive={!blocking} disabled={Boolean(pending)} onSelect={() => void select('block')}>{blocking ? labels.unblock(profile.username) : labels.block(profile.username)}</GlassMenuItem>}
            {profile.meta?.permissions?.can_report && <GlassMenuItem destructive onSelect={() => void select('report')}>{labels.report(profile.username)}</GlassMenuItem>}
          </GlassMenuContent>
        </GlassMenu>
        <span className="react-profile-actions__menu-mark" aria-hidden="true"><Icon name="more" /></span>
      </div>
      {canFollow && <GlassButton size="lg" material="tinted" className={`react-profile-follow${relationship.following ? ' is-following' : ''}`} disabled={Boolean(pending)} aria-pressed={Boolean(relationship.following)} onClick={() => void follow()}>{followLabel}</GlassButton>}
      {profile.meta?.is_owner && <GlassButton size="lg" material="tinted" className="react-profile-edit" onClick={onEdit}>{labels.editProfile}</GlassButton>}
    </div>
  )
}

function ProfileHeader({
  profile,
  isGuest,
  labels,
  locale,
  navigate,
  requestGate,
  openLightbox,
  onEdit,
  onProfilePatch,
  onBlockChanged,
}: {
  profile: ProfileData
  isGuest: boolean
  labels: ProfileLabels
  locale: string
  navigate: ProfilePageProps['navigate']
  requestGate: ProfilePageProps['requestGate']
  openLightbox: ProfilePageProps['openLightbox']
  onEdit: () => void
  onProfilePatch: (patch: Partial<ProfileData>) => void
  onBlockChanged: () => Promise<void>
}) {
  const profileName = profile.name || profile.username
  const bioHtml = useMemo(() => mdInlineRenderer(profile.bio || ''), [profile.bio])
  const [translatedBio, setTranslatedBio] = useState('')
  const [bioLanguage, setBioLanguage] = useState('')
  const [translatingBio, setTranslatingBio] = useState(false)
  const [connectionType, setConnectionType] = useState<'followers' | 'following' | null>(null)
  const overview = [
    profile.caption ? <span key="caption"><b>✦</b>{profile.caption}</span> : null,
    profile.country_name ? <span key="location"><Icon name="location" />{profile.country_name}{profile.city ? `, ${profile.city}` : ''}</span> : null,
    profile.join_date?.formatted ? <span key="joined"><Icon name="calendar" />{labels.joinedAt(profile.join_date.formatted)}</span> : null,
  ].filter(Boolean)

  const openConnections = (type: 'followers' | 'following') => {
    if (isGuest) {
      requestGate({})
      return
    }
    setConnectionType(type)
  }

  const translateBio = async () => {
    if (!profile.bio || translatingBio) return
    if (translatedBio) {
      setTranslatedBio('')
      setBioLanguage('')
      return
    }
    if (isGuest) {
      requestGate({})
      return
    }
    setTranslatingBio(true)
    try {
      const result = await colibriTranslator().translate(
        profile.bio,
        'auto',
        (window as any).BackendEmbeds?.locale || 'en',
        null,
        profile.id,
      )
      if (result) {
        setTranslatedBio(result.text || '')
        setBioLanguage(result.sourceLanguage || '')
      }
    } finally {
      setTranslatingBio(false)
    }
  }

  return (
    <>
      <section className="react-profile-header">
        <div className="react-profile-cover">
          <button type="button" aria-label={labels.viewCover} onClick={() => profile.cover_url && openLightbox({ albumName: profileName, images: [profile.cover_url] })}>
            {profile.cover_url && <img src={profile.cover_url} alt="" loading="lazy" />}
          </button>
          <button type="button" className="react-profile-back" aria-label={labels.back} onClick={navigateBack(navigate)}><Icon name="back" /></button>
        </div>
        <div className="react-profile-header__content">
          <div className="react-profile-header__top">
            <button type="button" className="react-profile-avatar" aria-label={labels.viewAvatar} onClick={() => profile.avatar_url && openLightbox({ albumName: profileName, images: [profile.avatar_url] })}>
              {profile.avatar_url && <img src={profile.avatar_url} alt="" loading="lazy" />}
            </button>
            <ProfileActions
              key={`${profile.id}:${isGuest}`}
              profile={profile}
              isGuest={isGuest}
              labels={labels}
              navigate={navigate}
              requestGate={requestGate}
              onEdit={onEdit}
              onProfilePatch={onProfilePatch}
              onBlockChanged={onBlockChanged}
            />
          </div>
          <div className="react-profile-identity">
            <h1>{profileName}{profile.verified && <span className="react-profile-verified">✓</span>}{profile.membership_badge && <span className="react-profile-member">{labels.member}</span>}</h1>
            <p>@{profile.username}</p>
          </div>
          {profile.bio && <div className="react-profile-bio" dangerouslySetInnerHTML={{ __html: translatedBio ? mdInlineRenderer(translatedBio) : bioHtml }} />}
          {profile.bio && <button type="button" className="react-profile-translate" disabled={translatingBio} onClick={() => void translateBio()}>
            {translatingBio ? labels.translating : translatedBio ? (bioLanguage ? labels.translatedFrom(bioLanguage) : labels.showUntranslated) : labels.post.translate}
          </button>}
          {profile.website && <a className="react-profile-website" href={profile.website} target="_blank" rel="noreferrer"><Icon name="link" />{profile.website}</a>}
          {overview.length > 0 && <div className="react-profile-overview">{overview}</div>}
          <div className="react-profile-metrics">
            {profile.followers_count && <button type="button" onClick={() => openConnections('followers')}><b>{profile.followers_count.formatted}</b>{labels.followersCount(profile.followers_count.raw || 0)}</button>}
            {profile.following_count && <button type="button" onClick={() => openConnections('following')}><b>{profile.following_count.formatted}</b>{labels.followingCount(profile.following_count.raw || 0)}</button>}
            {profile.publications_count && <span><b>{profile.publications_count.formatted}</b>{labels.postsCount(profile.publications_count.raw || 0)}</span>}
          </div>
          {profile.commission_reviews?.reviews_count ? (
            <section className="react-profile-reviews">
              <div><strong>{profile.commission_reviews.average_rating}</strong><span className="react-profile-stars">{'★'.repeat(Math.round(profile.commission_reviews.average_rating || 0))}</span><span>{labels.reviews} · {profile.commission_reviews.reviews_count}</span></div>
              {profile.commission_reviews.reviews?.slice(0, 3).map(review => (
                <article key={`${review.created_at}-${review.client?.name}`}>
                  <div><strong>{review.client?.name}</strong><span className="react-profile-stars">{'★'.repeat(review.rating || 0)}</span></div>
                  <p>{review.comment}</p>
                </article>
              ))}
            </section>
          ) : null}
        </div>
      </section>
      <CreatorMembershipPlans key={profile.username} username={profile.username} isOwner={Boolean(profile.meta?.is_owner)} isGuest={isGuest} locale={locale} requestGate={() => requestGate({ returnTo: window.location.pathname })} />
      {connectionType && <ConnectionsModal type={connectionType} profile={profile} locale={locale} labels={labels} close={() => setConnectionType(null)} navigate={navigate} />}
    </>
  )
}

function navigateBack(navigate: ProfilePageProps['navigate']) {
  return () => {
    if (window.history.length > 1) window.history.back()
    else navigate({ name: 'home_index' })
  }
}

function EditProfileModal({
  profile,
  labels,
  close,
  updateUser,
  onProfilePatch,
  navigate,
}: {
  profile: ProfileData
  labels: ProfileLabels
  close: () => void
  updateUser: ProfilePageProps['updateUser']
  onProfilePatch: (patch: Partial<ProfileData>) => void
  navigate: ProfilePageProps['navigate']
}) {
  const [uploading, setUploading] = useState<'avatar' | 'cover' | ''>('')
  const [progress, setProgress] = useState(0)
  const avatarInput = useRef<HTMLInputElement>(null)
  const coverInput = useRef<HTMLInputElement>(null)

  useEffect(() => {
    const onKeyDown = (event: KeyboardEvent) => { if (event.key === 'Escape' && !uploading) close() }
    window.addEventListener('keydown', onKeyDown)
    return () => window.removeEventListener('keydown', onKeyDown)
  }, [close, uploading])

  const upload = async (kind: 'avatar' | 'cover', event: ChangeEvent<HTMLInputElement>) => {
    const file = event.target.files?.[0]
    event.target.value = ''
    if (!file) return
    setUploading(kind)
    setProgress(0)
    const formData = new FormData()
    formData.append(kind, file)
    try {
      const response = await colibriAPI().userSettings().with(formData).uploadProgress(progressEvent => {
        setProgress(progressEvent.total ? Math.round((progressEvent.loaded / progressEvent.total) * 100) : 0)
      }).sendTo(`account/${kind}/update`)
      const key = `${kind}_url`
      const value = response.data.data?.[key]
      if (value) {
        onProfilePatch({ [key]: value })
        updateUser(key, value)
      }
    } catch (error) {
      notify('error', errorMessage(error, labels.uploadFailed))
    } finally {
      setUploading('')
      setProgress(0)
    }
  }

  return (
    <div className="react-profile-dialog__scrim" role="presentation" onMouseDown={event => { if (event.target === event.currentTarget && !uploading) close() }}>
      <section className="react-profile-dialog react-profile-edit-dialog" role="dialog" aria-modal="true" aria-labelledby="react-profile-edit-title">
        <header>
          <h2 id="react-profile-edit-title">{labels.editProfile}</h2>
          <button type="button" aria-label={labels.back} disabled={Boolean(uploading)} onClick={close}><Icon name="close" /></button>
        </header>
        <div className="react-profile-edit-preview">
          <div className="react-profile-edit-cover">
            {profile.cover_url && <img src={profile.cover_url} alt="" />}
            <button type="button" aria-label={labels.uploadCover} disabled={Boolean(uploading)} onClick={() => coverInput.current?.click()}><Icon name="pencil" /></button>
          </div>
          <div className="react-profile-edit-avatar">
            {profile.avatar_url && <img src={profile.avatar_url} alt="" />}
            <button type="button" aria-label={labels.uploadAvatar} disabled={Boolean(uploading)} onClick={() => avatarInput.current?.click()}><Icon name="camera" /></button>
          </div>
        </div>
        <p className="react-profile-edit-help">{labels.uploadCover}<br />{labels.uploadAvatar}</p>
        {uploading && <div className="react-profile-upload-progress"><span style={{ width: `${progress}%` }} /></div>}
        <GlassButton size="lg" material="tinted" onClick={() => navigate({ name: 'settings_account' })}>{labels.accountSettings}</GlassButton>
        <input ref={avatarInput} type="file" accept="image/*" hidden onChange={event => void upload('avatar', event)} />
        <input ref={coverInput} type="file" accept="image/*" hidden onChange={event => void upload('cover', event)} />
      </section>
    </div>
  )
}

type ConnectionUser = {
  id: number | string
  name?: string
  username?: string
  avatar_url?: string
  verified?: boolean
  caption?: string
  bio?: string
  followers_count?: CountValue
  meta?: { permissions?: { can_follow?: boolean }; relationship?: { follow?: { following?: boolean; requested?: boolean } } }
  cursor_id?: number
}

function ConnectionsModal({
  type,
  profile,
  labels,
  locale,
  close,
  navigate,
}: {
  type: 'followers' | 'following'
  profile: ProfileData
  labels: ProfileLabels
  locale: string
  close: () => void
  navigate: ProfilePageProps['navigate']
}) {
  const [people, setPeople] = useState<ConnectionUser[]>([])
  const [onlyVerified, setOnlyVerified] = useState(false)
  const [loading, setLoading] = useState(true)
  const [loadingMore, setLoadingMore] = useState(false)
  const [hasMore, setHasMore] = useState(false)
  const [error, setError] = useState(false)
  const cursor = people.at(-1)?.cursor_id || 0

  const fetchPeople = useCallback(async (reset: boolean) => {
    if (!reset && (loadingMore || !hasMore)) return
    if (reset) setLoading(true)
    else setLoadingMore(true)
    setError(false)
    const currentCursor = reset ? 0 : cursor
    try {
      const response = await colibriAPI().userProfile().params({
        id: profile.id,
        only_verified: onlyVerified,
        cursor: currentCursor,
      }).getFrom(type === 'followers' ? 'profile/followers' : 'profile/followings')
      const next = response.data.data || []
      setPeople(current => reset ? next : [...current, ...next])
      setHasMore(next.length >= 30)
    } catch {
      setError(true)
    } finally {
      setLoading(false)
      setLoadingMore(false)
    }
  }, [cursor, hasMore, loadingMore, onlyVerified, profile.id, type])

  useEffect(() => { void fetchPeople(true) }, [onlyVerified, profile.id, type])

  return (
    <div className="react-profile-dialog__scrim" role="presentation" onMouseDown={event => { if (event.target === event.currentTarget) close() }}>
      <section className="react-profile-dialog react-profile-connections" role="dialog" aria-modal="true" aria-labelledby="react-connections-title">
        <header>
          <h2 id="react-connections-title">{type === 'followers' ? labels.followersCount(profile.followers_count?.raw || 0) : labels.followingCount(profile.following_count?.raw || 0)}</h2>
          <button type="button" aria-label={labels.back} onClick={close}><Icon name="close" /></button>
        </header>
        <label className="react-profile-verified-toggle"><input type="checkbox" checked={onlyVerified} onChange={event => setOnlyVerified(event.target.checked)} />{labels.onlyVerified}</label>
        {loading ? <div className="react-profile-dialog__loading" role="status">{labels.loading}</div> : error ? <EmptyState action={() => void fetchPeople(true)} actionLabel={labels.retry}>{labels.error}</EmptyState> : !people.length ? (
          <EmptyState>{type === 'followers' ? (onlyVerified ? labels.noVerifiedFollowers(profile.name) : labels.noFollowers(profile.name)) : (onlyVerified ? labels.noVerifiedFollowing(profile.name) : labels.noFollowing(profile.name))}</EmptyState>
        ) : (
          <div className="react-profile-connections__list">
            {people.map(person => <ConnectionRow key={person.id} person={person} labels={labels} locale={locale} navigate={navigate} />)}
            {hasMore && <GlassButton size="md" material="tinted" disabled={loadingMore} onClick={() => void fetchPeople(false)}>{loadingMore ? labels.loading : labels.loadMore}</GlassButton>}
          </div>
        )}
      </section>
    </div>
  )
}

function ConnectionRow({
  person,
  labels,
  locale,
  navigate,
}: {
  person: ConnectionUser
  labels: ProfileLabels
  locale: string
  navigate: ProfilePageProps['navigate']
}) {
  const [relationship, setRelationship] = useState(person.meta?.relationship?.follow || {})
  const [pending, setPending] = useState(false)
  const canFollow = Boolean(person.meta?.permissions?.can_follow)
  const follow = async () => {
    if (pending || !canFollow) return
    setPending(true)
    try {
      const response = await colibriFollow().user(person.id).follow()
      if (response?.relationship?.follow) setRelationship(response.relationship.follow)
      else notify('error', response?.message || labels.error)
    } catch (error) {
      notify('error', errorMessage(error, labels.error))
    } finally {
      setPending(false)
    }
  }
  return (
    <article className="react-profile-connection">
      <button type="button" className="react-profile-connection__identity" onClick={() => person.username && navigate({ name: 'profile_index', params: { id: person.username } })}>
        {person.avatar_url ? <img src={person.avatar_url} alt="" loading="lazy" /> : <span />}
        <span><strong>{person.name || person.username}</strong><small>@{person.username}</small>{person.caption && <em>{person.caption}</em>}</span>
      </button>
      {canFollow && <button type="button" className="react-profile-connection__follow" disabled={pending} onClick={() => void follow()}>{relationship.following ? labels.unfollow : relationship.requested ? labels.requested : labels.follow}</button>}
    </article>
  )
}

function InfoPanel({
  profile,
  isGuest,
  labels,
  locale,
  requestGate,
}: {
  profile: ProfileData
  isGuest: boolean
  labels: ProfileLabels
  locale: string
  requestGate: ProfilePageProps['requestGate']
}) {
  const [details, setDetails] = useState<any>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState(false)
  const prompted = useRef(false)

  const load = useCallback(async () => {
    if (isGuest) {
      if (!prompted.current) {
        prompted.current = true
        requestGate({})
      }
      setLoading(false)
      return
    }
    setLoading(true)
    setError(false)
    try {
      const response = await colibriAPI().userProfile().params({ id: profile.id }).getFrom('profile/details')
      setDetails(response.data.data)
    } catch {
      setError(true)
    } finally {
      setLoading(false)
    }
  }, [isGuest, profile.id, requestGate])

  useEffect(() => { void load() }, [load])

  if (loading) return <div className="react-profile-panel-loading" role="status">{labels.loading}</div>
  if (error) return <EmptyState action={() => void load()} actionLabel={labels.retry}>{labels.error}</EmptyState>
  if (isGuest || !details) return <EmptyState>{labels.profileUnavailable}</EmptyState>

  const info = details.info || {}
  const contacts = details.contacts || {}
  return (
    <div className="react-profile-info">
      <InfoSection title={labels.information}>
        {info.join_date && <InfoItem icon="calendar" label={labels.joinDate} value={formatDate(info.join_date, locale)} />}
        {info.location && <InfoItem icon="location" label={labels.location} value={info.location} />}
        {info.birthdate && <InfoItem icon="calendar" label={labels.birthDate} value={info.birthdate} />}
        {info.age && <InfoItem icon="users" label={labels.age} value={labels.yearsOld(info.age)} />}
        {info.gender && <InfoItem icon="users" label={labels.gender} value={info.gender} />}
      </InfoSection>
      {contacts && <InfoSection title={labels.contacts}>
        {contacts.email && <InfoItem icon="mail" label="E-Mail" value={contacts.email} />}
        {contacts.phone && <InfoItem icon="phone" label={labels.phone} value={contacts.phone} />}
      </InfoSection>}
      {details.social_links?.length > 0 && <div className="react-profile-social-links">{details.social_links.map((link: any) => <a href={link.url} key={link.url} target="_blank" rel="noreferrer">{link.icon_url ? <img src={link.icon_url} alt={link.name || link.platform} /> : link.name || link.platform}</a>)}</div>}
      <p className="react-profile-info__privacy">{labels.profilePrivateInfo}</p>
      {info.last_active && <strong className="react-profile-info__last-seen">{labels.lastSeen(info.last_active)}</strong>}
    </div>
  )
}

function InfoSection({ title, children }: { title: string; children: ReactNode }) {
  return <section className="react-profile-info__section"><h2>{title}</h2><div>{children}</div></section>
}

function InfoItem({ icon, label, value }: { icon: 'calendar' | 'location' | 'mail' | 'phone' | 'users'; label: string; value: string }) {
  return <div className="react-profile-info__item"><Icon name={icon} /><span><small>{label}</small><strong>{value}</strong></span></div>
}

function CollectionsPanel({
  profile,
  labels,
  navigate,
}: {
  profile: ProfileData
  labels: ProfileLabels
  navigate: ProfilePageProps['navigate']
}) {
  const [collections, setCollections] = useState<any[]>([])
  const [loading, setLoading] = useState(true)
  const [loadingMore, setLoadingMore] = useState(false)
  const [hasMore, setHasMore] = useState(false)
  const [page, setPage] = useState(1)
  const [error, setError] = useState(false)

  const load = useCallback(async (nextPage = 1) => {
    if (nextPage > 1) setLoadingMore(true)
    else setLoading(true)
    setError(false)
    try {
      const response = await colibriAPI().collectionUsers().params({ page: nextPage, per_page: 20 }).getFrom(`${encodeURIComponent(profile.username)}/collections`)
      const next = response.data.data || []
      setCollections(current => nextPage === 1 ? next : [...current, ...next])
      setPage(nextPage)
      setHasMore(Boolean(response.data.meta?.has_more))
    } catch {
      setError(true)
    } finally {
      setLoading(false)
      setLoadingMore(false)
    }
  }, [profile.username])

  useEffect(() => { void load(1) }, [load])

  if (loading) return <div className="react-profile-panel-loading" role="status">{labels.loading}</div>
  if (error) return <EmptyState action={() => void load(1)} actionLabel={labels.collectionRetry}>{labels.collectionsLoadFailed}</EmptyState>
  if (!collections.length) return <EmptyState>{labels.noCollections}</EmptyState>

  return (
    <div className="react-profile-collections">
      <div className="react-profile-collection-grid">
        {collections.map(collection => (
          <article className="react-profile-collection-card" key={collection.id}>
            <button type="button" className="react-profile-collection-card__cover" onClick={() => navigate({ name: 'collection_show', params: { slug: collection.slug } })}>
              {collection.cover?.thumbnail_url || collection.cover?.source_url ? <img src={collection.cover.thumbnail_url || collection.cover.source_url} alt="" loading="lazy" /> : <span>▧</span>}
              <b>{labels.collectionVisibility(collection.visibility)}</b>
            </button>
            <div className="react-profile-collection-card__copy">
              <button type="button" onClick={() => navigate({ name: 'collection_show', params: { slug: collection.slug } })}><h3>{collection.title}</h3></button>
              {collection.description && <p>{collection.description}</p>}
              <div><button type="button" onClick={() => collection.owner?.username && navigate({ name: 'profile_index', params: { id: collection.owner.username } })}>{collection.owner?.name}</button><span>{collection.posts_count || 0} {labels.collectionPosts}</span></div>
              <small>{collection.followers_count || 0} {labels.collectionFollowers}{collection.is_following ? ` · ${labels.collectionFollowing}` : ''}</small>
            </div>
          </article>
        ))}
      </div>
      {hasMore && <GlassButton size="md" material="tinted" disabled={loadingMore} onClick={() => void load(page + 1)}>{loadingMore ? labels.loading : labels.loadMore}</GlassButton>}
    </div>
  )
}

function PostsPanel({
  profile,
  isGuest,
  contentType,
  locale,
  labels,
  navigate,
  requestGate,
  openLightbox,
}: {
  profile: ProfileData
  isGuest: boolean
  contentType: 'posts' | 'media'
  locale: string
  labels: ProfileLabels
  navigate: ProfilePageProps['navigate']
  requestGate: ProfilePageProps['requestGate']
  openLightbox: ProfilePageProps['openLightbox']
}) {
  const [posts, setPosts] = useState<PostData[]>([])
  const [pinned, setPinned] = useState<PostData[]>([])
  const [loading, setLoading] = useState(true)
  const [loadingMore, setLoadingMore] = useState(false)
  const [error, setError] = useState(false)
  const [hasMore, setHasMore] = useState(false)
  const [cursor, setCursor] = useState(0)
  const generation = useRef(0)
  const sentinel = useRef<HTMLDivElement>(null)

  const fetchPosts = useCallback(async (reset: boolean) => {
    if (!reset && (loadingMore || !hasMore)) return
    const currentGeneration = reset ? ++generation.current : generation.current
    const currentCursor = reset ? 0 : cursor
    if (reset) {
      setLoading(true)
      setError(false)
      setPosts([])
      setPinned([])
      setCursor(0)
    } else {
      setLoadingMore(true)
    }
    try {
      const request = isGuest
        ? colibriAPI().guest().params({ cursor: currentCursor, filter: { type: contentType } }).getFrom(`profile/${encodeURIComponent(profile.username)}/posts`)
        : colibriAPI().userProfile().params({ id: profile.id, filter: { type: contentType, cursor: currentCursor } }).getFrom('profile/posts')
      const response = await request
      if (currentGeneration !== generation.current) return
      const data = response.data.data || []
      if (reset) {
        setPosts(data)
        if (contentType === 'posts') setPinned(response.data.pinned || [])
      } else {
        setPosts(current => [...current, ...data])
      }
      const nextCursor = response.data.meta?.next_cursor || 0
      setCursor(nextCursor)
      setHasMore(Boolean(response.data.meta?.has_more))
    } catch (requestError: any) {
      if (currentGeneration === generation.current) {
        setError(true)
        notify('error', errorMessage(requestError, labels.error))
      }
    } finally {
      if (currentGeneration === generation.current) {
        setLoading(false)
        setLoadingMore(false)
      }
    }
  }, [contentType, cursor, hasMore, isGuest, labels.error, loadingMore, profile.id, profile.username])

  useEffect(() => { void fetchPosts(true) }, [profile.id, profile.username, isGuest, contentType])

  useEffect(() => {
    const onPinChanged = (payload: { user_id?: string | number }) => {
      if (contentType === 'posts' && Number(payload.user_id) === Number(profile.id)) void fetchPosts(true)
    }
    const onLoginSucceeded = () => void fetchPosts(true)
    colibriEventBus.on('profile:pin-changed', onPinChanged)
    colibriEventBus.on('auth:login-succeeded', onLoginSucceeded)
    return () => {
      colibriEventBus.off('profile:pin-changed', onPinChanged)
      colibriEventBus.off('auth:login-succeeded', onLoginSucceeded)
    }
  }, [contentType, fetchPosts, profile.id])

  useEffect(() => {
    if (!sentinel.current || !hasMore || loading || loadingMore || error || typeof IntersectionObserver === 'undefined') return
    const observer = new IntersectionObserver(entries => {
      if (entries.some(entry => entry.isIntersecting)) void fetchPosts(false)
    }, { rootMargin: '320px 0px' })
    observer.observe(sentinel.current)
    return () => observer.disconnect()
  }, [error, fetchPosts, hasMore, loading, loadingMore])

  const removePost = (post: PostData) => {
    setPosts(current => current.filter(item => item.id !== post.id))
    setPinned(current => current.filter(item => item.id !== post.id))
  }

  if (loading) return <div className="react-profile-post-list"><div className="react-profile-post-skeleton" /><div className="react-profile-post-skeleton" /><div className="react-profile-post-skeleton" /></div>
  if (error) return <EmptyState action={() => void fetchPosts(true)} actionLabel={labels.retry}>{labels.error}</EmptyState>

  const allPosts = [...pinned.map(post => ({ post, pinned: true })), ...posts.map(post => ({ post, pinned: contentType === 'media' && Boolean(post.meta?.profile_pinned) }))]
  if (!allPosts.length) return <EmptyState>{contentType === 'posts' ? labels.noPosts : labels.noMedia}</EmptyState>

  return (
    <div className="react-profile-post-list">
      {allPosts.map(({ post, pinned: postPinned }) => (
        <ProfilePostCard
          key={`${post.id}-${postPinned ? 'pinned' : 'regular'}`}
          post={post}
          isGuest={isGuest}
          isPinned={postPinned}
          labels={labels.post}
          locale={locale}
          navigate={navigate}
          requestGate={() => requestGate({})}
          openLightbox={openLightbox}
          onDeleted={removePost}
        />
      ))}
      {hasMore && <div ref={sentinel} className="react-profile-load-more"><GlassButton size="md" material="tinted" disabled={loadingMore} onClick={() => void fetchPosts(false)}>{loadingMore ? labels.loading : labels.loadMore}</GlassButton></div>}
    </div>
  )
}

function ProfileTabs({
  routeName,
  isGuest,
  labels,
  navigate,
  username,
}: {
  routeName: string
  isGuest: boolean
  labels: ProfileLabels
  navigate: ProfilePageProps['navigate']
  username: string
}) {
  const options = [
    { value: 'profile_posts', label: labels.tabs.posts },
    { value: 'profile_collections', label: labels.tabs.collections },
    { value: 'profile_media', label: labels.tabs.media },
    ...(!isGuest ? [{ value: 'profile_info', label: labels.tabs.info }] : []),
  ]
  const value = options.some(option => option.value === routeName) ? routeName : options[0].value
  return (
    <div className="react-profile-tabs">
      <GlassTabs
        aria-label={labels.tabs.posts}
        value={value}
        onValueChange={next => navigate({ name: next, params: { id: username } })}
        options={options}
        size="lg"
      />
    </div>
  )
}

export default function ProfilePage(props: ProfilePageProps) {
  const [profile, setProfile] = useState<ProfileData | null>(null)
  const [loading, setLoading] = useState(true)
  const [refreshing, setRefreshing] = useState(false)
  const [contentRevision, setContentRevision] = useState(0)
  const [error, setError] = useState(false)
  const [editing, setEditing] = useState(false)
  const generation = useRef(0)

  const fetchProfile = useCallback(async (preserveHeader = false) => {
    const current = ++generation.current
    if (preserveHeader) setRefreshing(true)
    else setLoading(true)
    setError(false)
    try {
      const request = props.isGuest
        ? colibriAPI().guest().getFrom(`profile/${encodeURIComponent(props.profileId)}`)
        : colibriAPI().userProfile().params({ id: props.profileId }).getFrom('profile')
      const response = await request
      if (current === generation.current) {
        setProfile(response.data.data)
        if (preserveHeader) setContentRevision(current)
      }
    } catch (requestError: any) {
      if (current !== generation.current) return
      setError(true)
      if (requestError?.response?.status === 404) {
        props.navigate({
          name: 'error_404',
          params: { pathMatch: props.routePath.substring(1).split('/') },
          query: props.routeQuery as Record<string, string | number | string[] | undefined>,
          hash: props.routeHash,
        })
      }
    } finally {
      if (current === generation.current) {
        setLoading(false)
        setRefreshing(false)
      }
    }
  }, [props.isGuest, props.profileId, props.routeHash, props.routePath, props.routeQuery, props.navigate])

  useEffect(() => {
    setProfile(null)
    void fetchProfile()
    return () => { generation.current += 1 }
  }, [props.profileId, props.isGuest])

  const patchProfile = useCallback((patch: Partial<ProfileData>) => {
    setProfile(current => current ? { ...current, ...patch, meta: patch.meta ? { ...current.meta, ...patch.meta } : current.meta } : current)
  }, [])

  if (loading) return <section className="react-profile-page"><ProfileSkeleton /></section>
  if (error || !profile) return <section className="react-profile-page"><EmptyState action={() => void fetchProfile()} actionLabel={props.labels.retry}>{props.labels.error}</EmptyState></section>

  const contentType = props.routeName === 'profile_media' ? 'media' : 'posts'
  return (
    <section className="react-profile-page">
      <ProfileHeader
        profile={profile}
        isGuest={props.isGuest}
        labels={props.labels}
        locale={props.locale}
        navigate={props.navigate}
        requestGate={payload => props.requestGate({ ...payload, returnTo: props.routePath })}
        openLightbox={props.openLightbox}
        onEdit={() => setEditing(true)}
        onProfilePatch={patchProfile}
        onBlockChanged={() => fetchProfile(true)}
      />
      <ProfileTabs routeName={props.routeName} isGuest={props.isGuest} labels={props.labels} navigate={props.navigate} username={profile.username} />
      <div className="react-profile-panel" key={contentRevision} aria-busy={refreshing || undefined}>
        {refreshing ? <div className="react-profile-panel-loading" role="status">{props.labels.loading}</div> : props.routeName === 'profile_info'
          ? <InfoPanel profile={profile} isGuest={props.isGuest} labels={props.labels} locale={props.locale} requestGate={props.requestGate} />
          : props.routeName === 'profile_collections'
            ? <CollectionsPanel profile={profile} labels={props.labels} navigate={props.navigate} />
            : <PostsPanel profile={profile} isGuest={props.isGuest} contentType={contentType} locale={props.locale} labels={props.labels} navigate={props.navigate} requestGate={props.requestGate} openLightbox={props.openLightbox} />}
      </div>
      <footer className="react-profile-footer">{profile.name} @{profile.username}</footer>
      {editing && <EditProfileModal profile={profile} labels={props.labels} close={() => setEditing(false)} updateUser={props.updateUser} onProfilePatch={patchProfile} navigate={props.navigate} />}
    </section>
  )
}
