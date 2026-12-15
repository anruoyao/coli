import { useCallback, useEffect, useRef, useState } from 'react'
import type { AxiosRequestConfig } from 'axios'
import { AxiosAuth } from '@/kernel/services/axios/index.js'
import { requestSignIn } from './utility-labels'

export type ApiResult<T> = { data: T; more?: boolean }
export type PagedState<T> = {
  path: string
  items: T[]
  page: number
  more: boolean
  loading: boolean
  refreshing: boolean
  error: string
}

export function requestError(error: unknown, fallback: string) {
  const response = (error as { response?: { data?: { message?: string } } })?.response
  return response?.data?.message || fallback
}

export function responseStatus(error: unknown) {
  return (error as { response?: { status?: number } })?.response?.status
}

export async function eventRequest<T>(path: string, config: AxiosRequestConfig = {}) {
  const response = await AxiosAuth.request<ApiResult<T>>({ url: `v1/${path}`, ...config })
  return response.data
}

function emptyPage<T>(path: string): PagedState<T> {
  return { path, items: [], page: 0, more: false, loading: false, refreshing: false, error: '' }
}

export function useUtilityPages<T>(path: string, fallback: string, enabled = true) {
  const [state, setState] = useState<PagedState<T>>(() => emptyPage<T>(path))
  const stateRef = useRef(state)
  const request = useRef<AbortController | null>(null)
  const generation = useRef(0)
  const currentPath = useRef(path)
  currentPath.current = path
  stateRef.current = state

  const load = useCallback(async (mode: 'next' | 'refresh' = 'next') => {
    const current = stateRef.current
    if (!enabled || (request.current && !request.current.signal.aborted)) return
    if (current.loading || current.refreshing) return
    if (mode === 'next' && current.page > 0 && !current.more) return
    request.current?.abort()
    const controller = new AbortController()
    request.current = controller
    const version = ++generation.current
    const isCurrent = () => !controller.signal.aborted
      && generation.current === version
      && currentPath.current === path
    const refreshing = mode === 'refresh'
    const finalPage = refreshing ? Math.max(1, current.page) : current.page + 1
    const firstPage = refreshing ? 1 : finalPage
    const baseItems = refreshing ? [] : current.items

    setState(previous => ({
      ...(previous.page ? previous : emptyPage<T>(path)),
      path,
      items: refreshing ? previous.items : baseItems,
      loading: !refreshing,
      refreshing,
      error: '',
    }))

    let items = baseItems
    let page = firstPage - 1
    let more = false
    try {
      for (let requestedPage = firstPage; requestedPage <= finalPage; requestedPage += 1) {
        const response = await AxiosAuth.get<ApiResult<T[]>>(path, {
          params: { page: requestedPage },
          signal: controller.signal,
        })
        if (!isCurrent()) return
        items = items.concat(response.data.data || [])
        page = requestedPage
        more = Boolean(response.data.more)
        if (requestedPage === finalPage || !more) break
      }
      if (!isCurrent()) return
      stateRef.current = { path, items, page, more, loading: false, refreshing: false, error: '' }
      setState(stateRef.current)
    } catch (error) {
      if (!isCurrent()) return
      stateRef.current = {
        ...current,
        path,
        items: refreshing ? current.items : items,
        loading: false,
        refreshing: false,
        error: requestError(error, fallback),
      }
      setState(stateRef.current)
    }
  }, [enabled, fallback, path])

  useEffect(() => {
    stateRef.current = emptyPage(path)
    setState(stateRef.current)
    if (enabled) void load('refresh')
    return () => {
      request.current?.abort()
      generation.current += 1
    }
  }, [enabled, load, path])

  return { state: state.path === path ? state : emptyPage<T>(path), load }
}

type ResourceState<T> = {
  path: string
  data: T | null
  loading: boolean
  refreshing: boolean
  error: string
}

export function useUtilityResource<T>(path: string, fallback: string) {
  const [state, setState] = useState<ResourceState<T>>({
    path, data: null, loading: true, refreshing: false, error: '',
  })
  const currentPath = useRef(path)
  const request = useRef<AbortController | null>(null)
  const generation = useRef(0)
  currentPath.current = path

  const load = useCallback(async (background = false) => {
    if (request.current && !request.current.signal.aborted) return null
    request.current?.abort()
    const controller = new AbortController()
    request.current = controller
    const version = ++generation.current
    const isCurrent = () => !controller.signal.aborted && generation.current === version && currentPath.current === path

    setState(previous => ({
      path,
      data: previous.path === path ? previous.data : null,
      loading: !background,
      refreshing: background,
      error: '',
    }))
    try {
      const response = await AxiosAuth.get<ApiResult<T>>(path, { signal: controller.signal })
      if (!isCurrent()) return null
      setState({ path, data: response.data.data, loading: false, refreshing: false, error: '' })
      return response.data.data
    } catch (error) {
      if (!isCurrent()) return null
      setState(previous => ({
        ...previous,
        data: responseStatus(error) === 404 ? null : previous.data,
        loading: false,
        refreshing: false,
        error: requestError(error, fallback),
      }))
      return null
    }
  }, [path, fallback])

  useEffect(() => {
    void load()
    return () => {
      request.current?.abort()
      generation.current += 1
    }
  }, [load])

  const visible = state.path === path
    ? state
    : { path, data: null, loading: true, refreshing: false, error: '' }

  return { ...visible, load }
}

export function useUtilityAction(fallback: string) {
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const active = useRef<AbortController | null>(null)
  const mounted = useRef(true)

  useEffect(() => {
    mounted.current = true
    return () => {
      mounted.current = false
      active.current?.abort()
    }
  }, [])

  const run = useCallback(async <T,>(work: (signal: AbortSignal) => Promise<T>) => {
    if (active.current || !mounted.current) return { ok: false as const }
    const controller = new AbortController()
    active.current = controller
    setBusy(true)
    setError('')
    try {
      const data = await work(controller.signal)
      return controller.signal.aborted || !mounted.current
        ? { ok: false as const }
        : { ok: true as const, data }
    } catch (exception) {
      if (!controller.signal.aborted && mounted.current) {
        if ([401, 419].includes(responseStatus(exception) || 0)) requestSignIn()
        setError(requestError(exception, exception instanceof Error ? exception.message || fallback : fallback))
      }
      return { ok: false as const }
    } finally {
      if (active.current === controller) active.current = null
      if (mounted.current) setBusy(false)
    }
  }, [fallback])

  return { busy, error, run, clearError: () => setError('') }
}

export function useCsvExport(path: string, filename: string) {
  const action = useUtilityAction('CSV export could not be completed.')
  const [message, setMessage] = useState('')
  const downloads = useRef(new Map<string, ReturnType<typeof setTimeout>>())
  const currentPath = useRef(path)
  currentPath.current = path

  useEffect(() => {
    setMessage('')
    action.clearError()
  }, [path])

  useEffect(() => () => {
    for (const [url, timer] of downloads.current) {
      clearTimeout(timer)
      URL.revokeObjectURL(url)
    }
    downloads.current.clear()
  }, [])

  const download = async () => {
    setMessage('')
    const result = await action.run(async signal => {
      const response = await AxiosAuth.get<Blob>(path, { responseType: 'blob', signal })
      if (signal.aborted || currentPath.current !== path) return false
      const url = URL.createObjectURL(response.data)
      const link = document.createElement('a')
      link.href = url
      link.download = filename
      document.body.append(link)
      try {
        link.click()
      } finally {
        link.remove()
        const timer = setTimeout(() => {
          URL.revokeObjectURL(url)
          downloads.current.delete(url)
        }, 1000)
        downloads.current.set(url, timer)
      }
      return true
    })
    if (result.ok && result.data && currentPath.current === path) setMessage('CSV export is ready.')
  }

  return { busy: action.busy, error: action.error, message, download }
}
