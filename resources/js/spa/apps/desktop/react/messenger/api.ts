import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { useEffect, useState } from 'react'

export function messengerApi() {
  return colibriAPI().messenger()
}

export function apiErrorMessage(error: any, fallback = '操作失败，请稍后重试。') {
  return error?.response?.data?.message || error?.message || fallback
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
      value = translator(key, values)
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

export function usePiniaRevision(store: any) {
  // This hook is intentionally kept in the React bridge rather than creating
  // a second store. Pinia remains the source of truth used by the Vue app.
  const [, setRevision] = useState(0)

  useEffect(() => {
    if (!store?.$subscribe) return undefined
    return store.$subscribe(() => setRevision((revision: number) => revision + 1))
  }, [store])

  return store
}
