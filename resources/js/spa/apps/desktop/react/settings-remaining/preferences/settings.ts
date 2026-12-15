import { useRef, useState } from 'react'
import { isAxiosError } from 'axios'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import { reloadAfterSave } from '@/kernel/vue/components/settings/settings-feedback.js'
import type { SettingsPageProps } from '../types'

type Translate = SettingsPageProps['t']
type SettingsResponse<T> = { data: { data: T } }

function settingsClient() {
  const client = colibriAPI()
  client.userSettings()
  return client
}

export async function readSettings<T>(endpoint: string): Promise<T> {
  const { data } = (await settingsClient().getFrom(endpoint)) as SettingsResponse<T>
  if (data.data == null) throw new Error(`Missing settings: ${endpoint}`)
  return data.data
}

export async function writeSettings<T = unknown>(endpoint: string, payload: object): Promise<T> {
  const client = settingsClient()
  client.with(payload)
  const { data } = (await client.putTo(endpoint)) as SettingsResponse<T>
  return data.data
}

function reportSaveError(t: Translate, error: unknown) {
  const message = isAxiosError(error) ? error.response?.data?.message : undefined
  toast.error({ title: typeof message === 'string' && message ? message : t('pages.error') })
}

function useSaveLock() {
  const active = useRef(false)
  const [saving, setSaving] = useState(false)

  function start() {
    if (active.current) return false
    active.current = true
    setSaving(true)
    return true
  }

  function finish() {
    active.current = false
    setSaving(false)
  }

  return { saving, start, finish }
}

export function useOptimisticSetting<T>(
  initial: T,
  persist: (next: T) => Promise<T | void>,
  t: Translate,
  inlineError = false,
) {
  const [value, setValue] = useState(initial)
  const [failed, setFailed] = useState(false)
  const { saving, start, finish } = useSaveLock()

  async function save(next: T) {
    if (Object.is(value, next) || !start()) return
    setValue(next)
    setFailed(false)

    try {
      const confirmed = await persist(next)
      if (confirmed !== undefined) setValue(confirmed)
    } catch (error) {
      setValue(value)
      setFailed(true)
      if (!inlineError) reportSaveError(t, error)
      return
    } finally {
      finish()
    }

    toast.success({ title: t('toast.forms.changes_saved') })
  }

  return { value, saving, failed, save }
}

export function useReloadingSave(t: Translate) {
  const { saving, start, finish } = useSaveLock()

  async function save(persist: () => Promise<unknown>) {
    if (!start()) return
    try {
      await persist()
    } catch (error) {
      finish()
      reportSaveError(t, error)
      return
    }

    reloadAfterSave()
  }

  return { saving, save }
}
