import { useEffect, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassInput } from '@glass/glass-input'
import { GlassTabs } from '@glass/glass-tabs'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { toast } from '@/kernel/services/liquid-glass/toast.js'

type AccountForm = {
  username: string
  caption: string
  first_name: string
  last_name: string
  bio: string
  website: string
  gender: string
}

type Props = {
  labels: Record<string, string>
  baseUrl: string
  updateUser: (key: string, value: string) => void
  back: () => void
  navigate: (name: string) => void
  navigation: { name: string; label: string }[]
}

const fieldNames: (keyof AccountForm)[] = ['username', 'caption', 'first_name', 'last_name', 'bio', 'website', 'gender']

export default function AccountSettingsPage({ labels, baseUrl, updateUser, back, navigate, navigation }: Props) {
  const [form, setForm] = useState<AccountForm | null>(null)
  const [maxLengths, setMaxLengths] = useState<Partial<Record<keyof AccountForm, number>>>({})
  const [errors, setErrors] = useState<Partial<Record<keyof AccountForm, string[]>>>({})
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [loadError, setLoadError] = useState(false)

  const load = async () => {
    setLoading(true)
    setLoadError(false)
    try {
      const response = await colibriAPI().userSettings().getFrom('account/settings')
      const data = response.data.data
      setForm({
        username: data.user_data.username || '',
        caption: data.user_data.caption || '',
        first_name: data.user_data.first_name || '',
        last_name: data.user_data.last_name || '',
        bio: data.user_data.bio || '',
        website: data.user_data.website || '',
        gender: data.user_data.gender || 'not-specified',
      })
      setMaxLengths(Object.fromEntries(fieldNames.map(field => [field, data.validation_rules[field]?.max])))
    } catch {
      setLoadError(true)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => { void load() }, [])

  const update = (key: keyof AccountForm, value: string) => {
    setForm(current => current ? { ...current, [key]: value } : current)
    setErrors(current => ({ ...current, [key]: [] }))
  }

  const save = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (!form || saving) return
    setSaving(true)
    setErrors({})
    try {
      await colibriAPI().userSettings().with(form).putTo('account/update')
      updateUser('first_name', form.first_name)
      updateUser('last_name', form.last_name)
      updateUser('username', form.username)
      toast.success({ title: labels.saved })
    } catch (error: any) {
      toast.error({ title: error?.response?.data?.message || labels.error })
      const validationErrors = error?.response?.data?.errors
      if (validationErrors) setErrors(validationErrors)
    } finally {
      setSaving(false)
    }
  }

  const renderTextField = (
    key: keyof AccountForm,
    label: string,
    placeholder: string,
    helper: string,
    multiline = false,
  ) => {
    if (!form) return null
    const maxLength = maxLengths[key]
    const fieldErrors = errors[key] || []
    return (
      <label className={`react-account-field${multiline ? ' is-wide' : ''}`}>
        <span className="react-account-field__label">{label}</span>
        <span className={`react-account-field__control${fieldErrors.length ? ' has-error' : ''}`}>
          {multiline ? (
            <textarea
              value={form[key]}
              placeholder={placeholder}
              maxLength={maxLength}
              rows={5}
              onChange={event => update(key, event.target.value)}
            />
          ) : (
            <GlassInput
              value={form[key]}
              onValueChange={value => update(key, value)}
              placeholder={placeholder}
              maxLength={maxLength}
              clearable={false}
              size="md"
              material="tinted"
              className="react-account-glass-input w-full"
              inputClassName="react-account-native-input"
            />
          )}
        </span>
        <span className="react-account-field__foot">
          {fieldErrors.length ? <span className="react-account-field__error">{fieldErrors.join(' ')}</span> : <span>{helper}</span>}
          {typeof maxLength === 'number' && <small>{form[key].length}/{maxLength}</small>}
        </span>
      </label>
    )
  }

  return (
    <div className="react-account-settings-layout">
      <aside className="react-account-settings-nav">
        <h2>{labels.settingsNavigation}</h2>
        <nav aria-label={labels.settingsNavigation}>
          {navigation.map(item => (
            <button
              type="button"
              key={item.name}
              className={`react-account-settings-nav__item${item.name === 'settings_account' ? ' is-active' : ''}`}
              aria-current={item.name === 'settings_account' ? 'page' : undefined}
              onClick={() => navigate(item.name)}
            >
              {item.label}
            </button>
          ))}
        </nav>
      </aside>
      <main className="react-account-settings-content">
    <section className="react-account-settings">
      <header className="react-account-settings__header">
        <button type="button" className="react-account-settings__back" aria-label={labels.back} onClick={back}>‹</button>
        <div>
          <span className="react-account-settings__eyebrow">{labels.eyebrow}</span>
          <h1>{labels.title}</h1>
          <p>{labels.description}</p>
        </div>
      </header>

      {loading ? (
        <div className="react-account-settings__loading" role="status">{labels.loading}</div>
      ) : loadError ? (
        <div className="react-account-settings__state" role="alert">
          <strong>{labels.loadError}</strong>
          <GlassButton size="md" material="tinted" onClick={() => void load()}>{labels.retry}</GlassButton>
        </div>
      ) : form ? (
        <form className="react-account-form" onSubmit={save} noValidate>
          {renderTextField('username', labels.username, labels.usernamePlaceholder, labels.usernameHelper)}
          {renderTextField('caption', labels.caption, labels.captionPlaceholder, labels.captionHelper)}
          {renderTextField('first_name', labels.firstName, labels.firstNamePlaceholder, labels.firstNameHelper)}
          {renderTextField('last_name', labels.lastName, labels.lastNamePlaceholder, labels.lastNameHelper)}
          {renderTextField('bio', labels.bio, labels.bioPlaceholder, labels.bioHelper, true)}
          {renderTextField('website', labels.website, labels.websitePlaceholder, labels.websiteHelper, true)}

          <fieldset className="react-account-gender">
            <legend>{labels.gender}</legend>
            <p>{labels.genderHelper}</p>
            <GlassTabs
              aria-label={labels.gender}
              value={form.gender}
              onValueChange={value => update('gender', value)}
              options={[
                { value: 'male', label: labels.male },
                { value: 'female', label: labels.female },
                { value: 'not-specified', label: labels.notSpecified },
              ]}
              size="md"
              className="react-account-gender-tabs"
            />
            {!!errors.gender?.length && <span className="react-account-field__error">{errors.gender.join(' ')}</span>}
          </fieldset>

          <div className="react-account-username-preview">
            <span>{labels.profileUrl}</span>
            <strong>{baseUrl}@{form.username}</strong>
          </div>

          <footer className="react-account-form__footer">
            <GlassButton type="submit" size="md" material="tinted" disabled={saving} className="react-account-save">
              {saving ? labels.saving : labels.save}
            </GlassButton>
          </footer>
        </form>
      ) : null}
    </section>
      </main>
    </div>
  )
}
