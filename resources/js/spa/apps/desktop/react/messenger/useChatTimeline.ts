import { useCallback, useEffect, useRef, useState } from 'react'
import { apiErrorMessage, fetchMessagePage, type MessagePage } from './api'
import { mergeMessageHistory } from './realtime'
import type { MessageData } from './types'

export type Operation = 'latest' | 'older' | 'reconcile'

// Keep a contiguous, cursor-based window. A latest-page refresh replaces its
// covered range (including deletions), while older pages are fetched on demand.
// There is only one read lane per chat, so reconnect, send and history paging
// cannot overwrite each other's results. A permission failure drops cached data.
export function useChatTimeline(chatId: string, fallback: string, beforeCommit: (operation: Operation) => void) {
  const [page, setPage] = useState<MessagePage | null>(null)
  const [operation, setOperation] = useState<Operation | null>('latest')
  const [error, setError] = useState('')
  const current = useRef<MessagePage | null>(null)
  const active = useRef(false)
  const generation = useRef(0)
  const queuedLatest = useRef(false)
  const queuedOlder = useRef(false)
  const queuedReconcile = useRef(false)
  const lane = useRef<Promise<void> | null>(null)
  const latest = useRef({ fallback, beforeCommit })
  latest.current = { fallback, beforeCommit }

  useEffect(() => {
    active.current = true
    return () => { active.current = false; generation.current += 1 }
  }, [])

  const commit = useCallback((value: MessagePage | null, kind: Operation) => {
    if (!active.current) return
    latest.current.beforeCommit(kind)
    current.current = value
    setPage(value)
  }, [])

  const schedule = useCallback((kind: Operation = 'latest') => {
    if (!active.current) return Promise.resolve()
    if (kind === 'reconcile') queuedReconcile.current = true
    else if (kind === 'latest') queuedLatest.current = true
    else if (current.current?.nextBeforeId) queuedOlder.current = true
    if (lane.current) return lane.current

    const drain = async () => {
      try {
        while (active.current && (queuedLatest.current || queuedOlder.current || queuedReconcile.current)) {
          const nextKind = queuedOlder.current && current.current?.nextBeforeId ? 'older' : queuedReconcile.current ? 'reconcile' : 'latest'
          if (nextKind === 'older') queuedOlder.current = false
          else {
            queuedLatest.current = false
            queuedOlder.current = false
            queuedReconcile.current = false
          }
          const version = generation.current
          const previous = current.current
          if (active.current) setOperation(nextKind)
          try {
            let incoming = await fetchMessagePage(chatId, nextKind === 'older' ? previous?.nextBeforeId ?? undefined : undefined)
            if (!active.current || version !== generation.current) continue
            if (nextKind === 'older' && previous) {
              commit({ messages: mergeMessageHistory(incoming.messages, previous.messages), nextBeforeId: incoming.nextBeforeId }, 'older')
            } else if (nextKind === 'reconcile') {
              // Socket outages can hide deletion events for messages outside the
              // latest 30. Revalidate previously loaded pages, never blindly
              // preserve their content. Bound work during very long histories.
              const oldest = previous?.messages[0]?.id
              const pageLimit = Math.min(30, Math.ceil((previous?.messages.length || 0) / 30) + 3)
              for (let pageNumber = 1; oldest && incoming.nextBeforeId && incoming.nextBeforeId > oldest && pageNumber < pageLimit; pageNumber += 1) {
                const older = await fetchMessagePage(chatId, incoming.nextBeforeId)
                if (!active.current || version !== generation.current) break
                incoming = { messages: mergeMessageHistory(older.messages, incoming.messages), nextBeforeId: older.nextBeforeId }
              }
              if (!active.current || version !== generation.current) continue
              commit(incoming, 'reconcile')
            } else {
              // Only retain older rows when the new page is contiguous with the
              // existing window. After a long absence, start from the newest
              // page again rather than hiding an unknown gap in the history.
              const firstId = incoming.messages[0]?.id
              const lastKnownId = previous?.messages.at(-1)?.id
              const prefix = incoming.nextBeforeId && firstId && lastKnownId && firstId <= lastKnownId
                ? previous!.messages.filter(message => message.id < firstId)
                : []
              commit(prefix.length
                ? { messages: mergeMessageHistory(prefix, incoming.messages), nextBeforeId: previous!.nextBeforeId }
                : incoming, 'latest')
            }
            setError('')
          } catch (failure: any) {
            if (!active.current || version !== generation.current) continue
            if ([401, 403, 404].includes(failure.response?.status)) commit(null, 'latest')
            setError(apiErrorMessage(failure, latest.current.fallback))
          }
        }
      } finally {
        lane.current = null
        if (active.current) setOperation(null)
      }
    }
    // A microtask also makes the lane visible to synchronous repeated calls.
    lane.current = Promise.resolve().then(drain)
    return lane.current
  }, [chatId, commit])

  // Mutations made by this client and server delete events also affect older
  // loaded pages. In-flight reads cannot resurrect the removed content.
  const change = useCallback((transform: (messages: MessageData[]) => MessageData[], reset = false) => {
    generation.current += 1
    if (current.current) {
      commit({ messages: transform(current.current.messages), nextBeforeId: reset ? null : current.current.nextBeforeId }, 'latest')
    }
    return schedule('latest')
  }, [commit, schedule])

  const reload = useCallback(() => {
    generation.current += 1
    return schedule('reconcile')
  }, [schedule])

  return { page, operation, error, refresh: schedule, change, reload }
}

export function removeMessageFromHistory(messages: MessageData[], messageId: number, globally: boolean) {
  const scrub = (message: MessageData): MessageData => ({
    ...message, content: '', meta: { ...message.meta, is_deleted: true, is_translatable: false },
    relations: { ...message.relations, media: null, link_snapshot: undefined, reactions: [] },
  })
  return messages.flatMap(message => {
    if (message.id === messageId) return globally ? [scrub(message)] : []
    if (message.relations.parent?.id !== messageId) return [message]
    return [{ ...message, relations: { ...message.relations, parent: globally
      ? { ...message.relations.parent, content: '', relations: {}, meta: { is_deleted: true } }
      : null } }]
  })
}
