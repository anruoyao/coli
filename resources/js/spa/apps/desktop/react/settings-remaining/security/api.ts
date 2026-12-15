import { isAxiosError } from 'axios'
import { toast } from '@/kernel/services/liquid-glass/toast.js'
import type { SettingsPageProps } from '../types'

export type FieldErrors = Partial<Record<string, string[]>>

type ErrorBody = {
  errors?: FieldErrors
  message?: string
}

export function readSettingsError(error: unknown) {
  const response = isAxiosError<ErrorBody>(error) ? error.response : undefined
  return {
    status: response?.status,
    message: response?.data?.message,
    fields: response?.data?.errors ?? {},
  }
}

export function reportSettingsError(t: SettingsPageProps['t'], error: unknown) {
  const problem = readSettingsError(error)
  toast.error({ title: problem.message || t('pages.error') })
  return problem
}
