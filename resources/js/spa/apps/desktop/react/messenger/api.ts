import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { useCallback, useEffect, useRef, useState } from 'react'
import type { MessageData } from './types'

export function messengerApi() {
  return colibriAPI().messenger()
}

export function apiErrorMessage(error: any, fallback = '操作失败，请稍后重试。') {
  return typeof error === 'string' ? error : error?.response?.data?.message || fallback
}

export function notifySuccess(message: string) {
  if (typeof window !== 'undefined' && typeof (window as any).toastSuccess === 'function') {
    ;(window as any).toastSuccess(message)
  }
}

export function notifyError(message: string) {
  if (typeof window !== 'undefined' && typeof (window as any).toastError === 'function') {
    ;(window as any).toastError(message)
  }
}

export function t(key: string, fallback: string, values?: Record<string, string | number>) {
  const translator = (globalThis as any).__t
  let value = fallback

  if (typeof translator === 'function') {
    try {
      const translated = translator(key, values || {})
      if (translated && translated !== key) value = translated
    } catch {
      value = fallback
    }
  }

  if (!values) return value

  return Object.entries(values).reduce(
    (result, [name, replacement]) => result.replaceAll(`{${name}}`, String(replacement)),
    value,
  )
}

export function chatPath(chatId: string, suffix = '') {
  return `chat/${encodeURIComponent(chatId)}${suffix ? `/${suffix}` : ''}`
}

// The API stores user-authored message text and group names via Laravel e().
// Decode exactly that layer before rendering as React text or safe Markdown.
const entities: Record<string, string> = { '&amp;': '&', '&quot;': '"', '&#039;': "'", '&lt;': '<', '&gt;': '>' }
export function decodeChatText(value?: string | null) {
  return String(value ?? '').replace(/&(?:amp|quot|#039|lt|gt);/g, entity => entities[entity])
}

export function safeWebUrl(value?: string) {
  try {
    const url = new URL(value || '', window.location.origin)
    return value && (url.protocol === 'http:' || url.protocol === 'https:') ? url.href : undefined
  } catch {
    return undefined
  }
}

export type MessagePage = { messages: MessageData[]; nextBeforeId: number | null }

export async function fetchMessagePage(chatId: string, beforeId?: number): Promise<MessagePage> {
  const { data } = await messengerApi().params(beforeId ? { before_id: beforeId } : {}).getFrom(chatPath(chatId, 'messages'))
  return {
    messages: data.data || [],
    nextBeforeId: data.meta?.has_more ? data.meta.next_before_id : null,
  }
}

// Refresh only the visible workspace. Reconnecting and returning to a background
// tab also reconcile REST state; no realtime transport is required to use chat.
export function useVisibleRefresh(refresh: () => void, interval: number, connectionVersion: number) {
  const latest = useRef(refresh)
  latest.current = refresh
  useEffect(() => {
    const update = () => {
      if (document.visibilityState === 'visible') latest.current()
    }
    const timer = window.setInterval(update, interval)
    document.addEventListener('visibilitychange', update)
    window.addEventListener('online', update)
    update()
    return () => {
      window.clearInterval(timer)
      document.removeEventListener('visibilitychange', update)
      window.removeEventListener('online', update)
    }
  }, [interval, connectionVersion])
}

// Coalesce refreshes while an HTTP request is running, keeping the last valid
// result on transient failures. Each mounted pane owns its own request scope.
export function useRefreshingResource<T>(load: () => Promise<T>, fallback: string) {
  const latest = useRef({ load, fallback })
  latest.current = { load, fallback }
  const active = useRef(false)
  const running = useRef(false)
  const queued = useRef(false)
  const [data, setData] = useState<T | null>(null)
  const [pending, setPending] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    active.current = true
    return () => { active.current = false }
  }, [])

  const refresh = useCallback(async () => {
    if (!active.current) return
    if (running.current) { queued.current = true; return }
    running.current = true
    setPending(true)
    try {
      do {
        queued.current = false
        try {
          const result = await latest.current.load()
          if (!active.current) return
          setData(result)
          setError('')
        } catch (failure) {
          if (active.current) {
            if ([401, 403, 404].includes((failure as any)?.response?.status)) setData(null)
            setError(apiErrorMessage(failure, latest.current.fallback))
          }
        }
      } while (active.current && queued.current)
    } finally {
      running.current = false
      if (active.current) setPending(false)
    }
  }, [])

  return { data, pending, error, refresh }
}
