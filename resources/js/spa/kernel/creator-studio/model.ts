import { useEffect, useState } from 'react'
import { AxiosAuth } from '@/kernel/services/axios/index.js'

export const studioApi = '/v1/creator/studio'
export type Section = 'overview' | 'content' | 'calendar' | 'analytics' | 'earnings' | 'wallet' | 'business'
export type Stage = 'all' | 'published' | 'scheduled' | 'drafts'

export type Item = {
  id: number | string
  kind: 'published' | 'scheduled' | 'draft'
  title: string | null
  excerpt: string | null
  type: string | null
  date: string | null
  timestamp: string | null
  scheduled_at: string | null
  media_count: number
  views: number
  likes: number
  comments: number
  url: string | null
  due: boolean
  can_resume: boolean
  can_edit: boolean
  can_publish: boolean
  can_cancel: boolean
  can_reschedule: boolean
  publication_rejection?: { message: string; created_at?: string } | null
}

export type Summary = {
  account: { name: string; username: string; avatar_url: string | null }
  counts: { published: number; scheduled: number; drafts: number; followers: number }
  upcoming: Item[]
  business_enabled: boolean
}
export type PageMeta = { current_page: number; last_page: number; total: number }
export type CalendarMeta = PageMeta & { month: string; timezone: string; date: string | null; day_counts: Record<string, number> }
export type BusinessTool = {
  key: string
  href: string
  create_href: string | null
  counts: null | { total: number; active: number }
  recent: Array<{ id: number; title: string; status: string; href: string }>
}
export type Business = {
  enabled: boolean
  account: { name: string; status: string } | null
  settings_href: string | null
  tools: BusinessTool[]
}

export type Envelope<T, M = PageMeta> = { data: T; meta?: M }
export type Resource<T> = { result: T | null; pending: boolean; error: string }

export function errorMessage(error: unknown, fallback: string) {
  const api = (error as { response?: { data?: { message?: unknown; errors?: Record<string, string[]> } } } | null)?.response?.data
  const fieldError = Object.values(api?.errors ?? {}).flat().find(message => typeof message === 'string')
  const message = fieldError || api?.message
  return typeof message === 'string' && message.length <= 260 ? message : fallback
}

export function useStudioResource<T, M = PageMeta>(endpoint: string, revision: number): Resource<Envelope<T, M>> {
  const [state, setState] = useState<Resource<Envelope<T, M>> & { endpoint: string; revision: number }>({
    endpoint, revision, result: null, pending: true, error: '',
  })
  useEffect(() => {
    const controller = new AbortController()
    setState(previous => ({ endpoint, revision, result: previous.endpoint === endpoint ? previous.result : null, pending: true, error: '' }))
    AxiosAuth.get<Envelope<T, M>>(`${studioApi}${endpoint}`, { signal: controller.signal }).then(response => {
      if (!response.data || typeof response.data !== 'object' || !Object.hasOwn(response.data, 'data')) throw new Error('Unexpected studio response')
      if (!controller.signal.aborted) setState({ endpoint, revision, result: response.data, pending: false, error: '' })
    }).catch(error => {
      if (!controller.signal.aborted) setState(previous => ({ ...previous, pending: false, error: errorMessage(error, 'unavailable') }))
    })
    return () => controller.abort()
  }, [endpoint, revision])

  if (endpoint !== state.endpoint) return { result: null, pending: true, error: '' }
  if (revision !== state.revision) return { result: state.result, pending: true, error: '' }
  return state
}

export function safeHref(href?: string | null) {
  if (!href) return undefined
  try {
    const url = new URL(href, window.location.origin)
    if (url.origin === window.location.origin && /^https?:$/.test(url.protocol)) return `${url.pathname}${url.search}${url.hash}`
  } catch { /* An invalid or external link is not a workspace navigation target. */ }
  return undefined
}
export const postKey = (item: Item) => `${item.kind}:${item.id}`
export const deviceZone = () => Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC'

export function isoDay(date: Date, timeZone = deviceZone()) {
  const formatter = new Intl.DateTimeFormat('en-CA', { timeZone, calendar: 'gregory', numberingSystem: 'latn', year: 'numeric', month: '2-digit', day: '2-digit' })
  const parts = formatter.formatToParts(date)
  return ['year', 'month', 'day'].map(part => parts.find(value => value.type === part)?.value).join('-')
}

export function dateLabel(date: string, locale: string, options: Intl.DateTimeFormatOptions = { month: 'short', day: 'numeric' }) {
  return new Intl.DateTimeFormat(locale, { ...options, timeZone: 'UTC' }).format(new Date(`${date}T12:00:00Z`))
}

export function datetimeField(iso: string | null) {
  const date = iso ? new Date(iso) : new Date(Date.now() + 60 * 60 * 1000)
  if (!Number.isFinite(date.getTime())) return ''
  const pad = (value: number) => String(value).padStart(2, '0')
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`
}

export function zonedTime(iso: string, locale: string, timeZone?: string) {
  return new Intl.DateTimeFormat(locale, { hour: '2-digit', minute: '2-digit', timeZone }).format(new Date(iso))
}
