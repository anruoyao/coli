import { useEffect, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import { beginIntentCheckout, formatCny } from '@/kernel/payments/fan-checkout.js'
import { checkoutCopy } from '@/kernel/payments/checkout-copy.js'

type Plan = { id: number | string; name: string; description?: string | null; price_cents: number; interval: 'month' | 'year'; perks?: unknown; is_featured?: boolean }

export default function CreatorMembershipPlans({ username, isOwner, isGuest, locale, requestGate }: { username: string; isOwner: boolean; isGuest: boolean; locale: string; requestGate: () => void }) {
  const copy = checkoutCopy(locale).membership
  const [plans, setPlans] = useState<Plan[]>([])
  const [loading, setLoading] = useState(true)
  const [loadVersion, setLoadVersion] = useState(0)
  const [busy, setBusy] = useState<string | number | null>(null)
  const [error, setError] = useState('')

  useEffect(() => {
    if (isOwner || !username) return
    let active = true
    setLoading(true)
    setError('')
    void colibriAPI().contentTools().getFrom(`creators/${encodeURIComponent(username)}/plans`).then(response => {
      if (active) setPlans(response.data.data || [])
    }).catch((requestError: any) => {
      if (active) setError(requestError.response?.data?.message || copy.loadFailed)
    }).finally(() => { if (active) setLoading(false) })
    return () => { active = false }
  }, [username, isOwner, loadVersion, copy.loadFailed])

  const subscribe = async (plan: Plan) => {
    if (busy !== null) return
    if (isGuest) { requestGate(); return }
    setBusy(plan.id)
    setError('')
    try {
      const response = await colibriAPI().contentTools().with({ plan_id: plan.id }).sendTo(`creators/${encodeURIComponent(username)}/subscribe`)
      if (!beginIntentCheckout(response.data.data?.payment_intent)) setError(copy.createFailed)
    } catch (requestError: any) {
      setError(requestError.response?.data?.message || copy.createFailed)
    } finally { setBusy(null) }
  }

  if (isOwner) return null
  return <section className="react-memberships" aria-labelledby="react-memberships-title">
    <div className="react-memberships__intro"><div><small>{copy.label}</small><h2 id="react-memberships-title">{copy.title}</h2><p>{copy.intro}</p></div><span aria-hidden="true">✦</span></div>
    {error && <p className="react-memberships__error" role="alert">{error}</p>}
    {loading ? <p className="react-memberships__state" role="status">{copy.loading}</p> : plans.length === 0
      ? error ? <GlassButton size="md" onClick={() => setLoadVersion(value => value + 1)}>{copy.retry}</GlassButton> : <p className="react-memberships__state">{copy.empty}</p>
      : <div className="react-memberships__grid">{plans.map(plan => {
      const perks = Array.isArray(plan.perks) ? plan.perks.map((item: any) => typeof item === 'string' ? item : item?.name || item?.label || '').filter(Boolean) : []
      return <article key={plan.id} className={plan.is_featured ? 'react-memberships__plan is-featured' : 'react-memberships__plan'}>
        {plan.is_featured && <span className="react-memberships__featured">{copy.featured}</span>}
        <h3>{plan.name}</h3><p className="react-memberships__price">{formatCny(plan.price_cents)}<span> / {plan.interval === 'year' ? copy.year : copy.month}</span></p>
        {plan.description && <p className="react-memberships__description">{plan.description}</p>}
        {perks.length > 0 && <ul>{perks.map((perk: string, index: number) => <li key={index}><span>✓</span>{perk}</li>)}</ul>}
        <GlassButton size="md" material="tinted" disabled={busy !== null} onClick={() => void subscribe(plan)}>{busy === plan.id ? copy.pending : copy.buy}</GlassButton>
      </article>
    })}</div>}
  </section>
}
