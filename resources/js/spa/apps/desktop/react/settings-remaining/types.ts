export type SettingsUser = Record<string, any> & {
  id?: number | string
  username?: string
  name?: string
  email?: string | null
  phone?: string | null
  avatar_url?: string
  caption?: string
  verified?: boolean
  verification?: {
    status?: boolean
    date?: string | null
  }
}

export type SettingsPageProps = {
  t: (key: string, params?: Record<string, string | number>) => string
  navigate: (name: string, params?: Record<string, unknown>) => void
  userData: SettingsUser | null
  updateAuthUserProperty: (
    property: 'email' | 'phone',
    value: string | null,
    sourceUserId: number | string | undefined,
  ) => void
}
