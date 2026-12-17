import { useSyncExternalStore } from 'react'
import { setUserFollow } from '@/kernel/services/follows/index.js'

export type FollowRelationship = { following?: boolean; requested?: boolean }
type FollowStatus = 'idle' | 'following' | 'requested'
type FollowError = 'failed' | 'unavailable'
type FollowMutation = {
  confirmed?: { status: FollowStatus; version: number }
  pending: boolean
  error?: FollowError
}

const mutations = new Map<string, FollowMutation>()
const listeners = new Set<() => void>()
let version = 0

// Capture before fetching a list, so a response already in flight can't undo a follow.
export const getFollowReadVersion = () => version

function subscribe(listener: () => void) {
  listeners.add(listener)
  return () => { listeners.delete(listener) }
}

function publish(key: string, mutation: FollowMutation) {
  mutations.set(key, mutation)
  listeners.forEach(listener => listener())
}

function getStatus(relationship?: FollowRelationship): FollowStatus {
  return relationship?.following ? 'following' : relationship?.requested ? 'requested' : 'idle'
}

export function useUserFollow(viewerId: number | string, userId: number | string, relationship: FollowRelationship | undefined, readVersion: number) {
  const key = `${viewerId}:${userId}`
  const snapshot = useSyncExternalStore(subscribe, () => mutations.get(key))
  const serverStatus = getStatus(relationship)
  const statusFrom = (mutation?: FollowMutation) => mutation?.confirmed && mutation.confirmed.version > readVersion
    ? mutation.confirmed.status
    : serverStatus

  const toggle = async () => {
    const current = mutations.get(key)
    if (current?.pending) return

    const follow = statusFrom(current) === 'idle'
    publish(key, { confirmed: current?.confirmed, pending: true })

    try {
      const response = await setUserFollow(userId, follow)
      const relationship = response.data?.data?.relationship?.follow
      if (typeof relationship?.following !== 'boolean' || typeof relationship.requested !== 'boolean') {
        throw new Error('Missing follow relationship in API response')
      }

      const status = getStatus(relationship)
      const error = follow && status === 'idle' ? 'unavailable' : undefined
      publish(key, { confirmed: { status, version: ++version }, pending: false, error })
    } catch (error) {
      const unavailable = typeof error === 'object' && error !== null && 'response' in error
        && (error.response as { status?: number } | undefined)?.status === 403
      publish(key, { confirmed: current?.confirmed, pending: false, error: unavailable ? 'unavailable' : 'failed' })
    }
  }

  return { status: statusFrom(snapshot), pending: snapshot?.pending ?? false, error: snapshot?.error, toggle }
}
