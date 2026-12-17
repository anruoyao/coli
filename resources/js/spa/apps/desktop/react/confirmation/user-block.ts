import { colibriEventBus } from '@/kernel/events/bus/index.js'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import { useAuthStore } from '@D/store/auth/auth.store.js'
import { useExplorePostsStore } from '@D/store/explore/posts.store.js'
import { usePinsStore } from '@D/store/timeline/pins.store.js'
import { useTimelineStore } from '@D/store/timeline/timeline.store.js'
import { confirmAction, type ConfirmationOptions } from './confirm-action'

type Translate = (key: string, params?: Record<string, string>) => string

export type BlockConfirmationCopy = ConfirmationOptions & {
  successMessage: string
  errorMessage: string
}

export function blockConfirmationCopy(t: Translate, blocking: boolean, username: string): BlockConfirmationCopy {
  const key = blocking ? 'block_user' : 'unblock_user'
  return {
    title: t(`prompt.${key}.title`, { user: `@${username}` }),
    description: t(`prompt.${key}.description`),
    confirmLabel: t(`prompt.${key}.confirm`),
    cancelLabel: t('labels.cancel'),
    successMessage: t(blocking ? 'toast.user_blocked' : 'toast.user_unblocked'),
    errorMessage: t(`toast.${key}_failed`),
  }
}

export async function confirmUserBlock(
  userId: number | string,
  blocking: boolean,
  { successMessage, errorMessage, ...question }: BlockConfirmationCopy,
) {
  if (await confirmAction(question) !== 'confirm') return false

  const auth = useAuthStore()
  const viewerId = auth.userData?.id
  try {
    const response = await colibriAPI().relations().with({ blocked_id: userId, blocking }).sendTo('block/user')
    if (response.data?.data?.relationship?.block?.blocking !== blocking) {
      toast.error({ title: errorMessage })
      return false
    }

  } catch (error) {
    const message = (error as { response?: { data?: { message?: string } } })?.response?.data?.message
    toast.error({ title: message || errorMessage })
    return false
  }

  if (auth.userData?.id !== viewerId) return false

  // These stores outlive the profile route and otherwise reuse pre-block results on Home.
  const explore = useExplorePostsStore()
  explore.setSource(explore.filter.source, true)
  useTimelineStore().invalidateFeed()
  usePinsStore().invalidatePins()
  toast.success({ title: successMessage })
  colibriEventBus.emit('relations:block-changed', { userId, blocking })
  return true
}
