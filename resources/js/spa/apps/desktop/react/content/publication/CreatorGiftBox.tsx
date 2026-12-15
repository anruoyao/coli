import { useEffect, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'

type Gift = {
  id: number | string
  name: string
  icon?: string
  price_cents: number
  currency: string
}

type RecentGift = {
  uuid: string
  message?: string
  sender?: { username?: string }
  gift?: { icon?: string }
}

type Props = {
  postId: number | string
  isGuest: boolean
  requestGate: () => void
}

function formatAmount(cents: number, currency = 'USD') {
  try {
    return new Intl.NumberFormat(undefined, { style: 'currency', currency }).format(cents / 100)
  } catch {
    return `${(cents / 100).toFixed(2)} ${currency}`
  }
}

export default function CreatorGiftBox({ postId, isGuest, requestGate }: Props) {
  const [summary, setSummary] = useState({ count: 0, amountCents: 0, currency: 'USD' })
  const [recent, setRecent] = useState<RecentGift[]>([])
  const [gifts, setGifts] = useState<Gift[]>([])
  const [selected, setSelected] = useState<Gift | null>(null)
  const [message, setMessage] = useState('')
  const [open, setOpen] = useState(false)
  const [loading, setLoading] = useState(false)
  const [sending, setSending] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState(false)

  useEffect(() => {
    let active = true
    void colibriAPI().creatorEconomy().getFrom(`posts/${postId}/gifts`).then(response => {
      if (!active) return
      const items: RecentGift[] = response.data.data || []
      const total = response.data.summary || {}
      setRecent(items)
      setSummary({
        count: Number(total.count ?? items.length),
        amountCents: Number(total.amount_cents || 0),
        currency: total.currency || 'USD',
      })
    }).catch(() => {
      if (active) setRecent([])
    })
    return () => { active = false }
  }, [postId])

  async function openGiftDialog() {
    if (isGuest) {
      requestGate()
      return
    }
    setOpen(true)
    setError('')
    setSuccess(false)
    if (gifts.length) return
    setLoading(true)
    try {
      const response = await colibriAPI().creatorEconomy().getFrom('gifts')
      const available: Gift[] = response.data.data || []
      setGifts(available)
      setSelected(available[0] || null)
    } catch (requestError: any) {
      setError(requestError.response?.data?.message || 'Gifts could not be loaded.')
    } finally {
      setLoading(false)
    }
  }

  async function sendGift() {
    if (!selected || sending) return
    setSending(true)
    setError('')
    setSuccess(false)
    try {
      await colibriAPI().creatorEconomy().with({
        gift_id: selected.id,
        message: message.trim() || null,
      }).sendTo(`posts/${postId}/gifts`)
      setSuccess(true)
      setMessage('')
      const response = await colibriAPI().creatorEconomy().getFrom(`posts/${postId}/gifts`)
      const items: RecentGift[] = response.data.data || []
      const total = response.data.summary || {}
      setRecent(items)
      setSummary({
        count: Number(total.count ?? items.length),
        amountCents: Number(total.amount_cents || 0),
        currency: total.currency || 'USD',
      })
    } catch (requestError: any) {
      setError(requestError.response?.data?.message || 'The gift could not be sent.')
    } finally {
      setSending(false)
    }
  }

  return (
    <section className="rp-gifts" aria-label="Post gifts">
      <div className="rp-gifts-summary">
        <span>{summary.count
          ? `${summary.count} gifts · ${formatAmount(summary.amountCents, summary.currency)}`
          : 'Send this creator a gift'}</span>
        <GlassButton size="md" material="tinted" className="rp-gifts-button" onClick={() => void openGiftDialog()}>
          Send a gift
        </GlassButton>
      </div>
      {recent.length > 0 && <div className="rp-gifts-recent">
        {recent.slice(0, 8).map(item => (
          <span key={item.uuid} title={item.sender?.username || ''}>
            {item.gift?.icon} {item.message}
          </span>
        ))}
      </div>}

      {open && <div className="rp-gift-scrim" role="presentation" onMouseDown={event => {
        if (event.target === event.currentTarget && !sending) setOpen(false)
      }}>
        <section className="rp-gift-dialog" role="dialog" aria-modal="true" aria-labelledby="rp-gift-title">
          <header>
            <h2 id="rp-gift-title">Send a gift</h2>
            <button type="button" aria-label="Close" disabled={sending} onClick={() => setOpen(false)}>×</button>
          </header>
          {error && <p className="rp-gift-error" role="alert">{error}</p>}
          {loading ? <p className="rp-gift-loading" role="status">Loading gifts…</p> : (
            <div className="rp-gift-options">
              {gifts.map(gift => <button type="button" key={gift.id} disabled={sending}
                aria-pressed={selected?.id === gift.id}
                className={selected?.id === gift.id ? 'is-selected' : ''}
                onClick={() => setSelected(gift)}>
                <span>{gift.icon || '🎁'}</span>
                <strong>{gift.name}</strong>
                <small>{formatAmount(gift.price_cents, gift.currency)}</small>
              </button>)}
            </div>
          )}
          <textarea rows={2} maxLength={500} value={message} disabled={sending}
            onChange={event => setMessage(event.target.value)} placeholder="Add a message" />
          <GlassButton size="lg" material="tinted" className="rp-gift-submit" disabled={!selected || sending || loading}
            onClick={() => void sendGift()}>
            {sending ? 'Sending…' : selected ? `Send ${selected.name}` : 'Choose a gift'}
          </GlassButton>
          {success && <p className="rp-gift-success" role="status">Gift sent successfully.</p>}
        </section>
      </div>}
    </section>
  )
}
