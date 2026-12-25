import { useEffect, useMemo, useRef, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassInput } from '@glass/glass-input'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'
import './features.css'

type WalletData = any
type Transaction = any
type Receiver = any
type Provider = any
type Props = {
  locale: string
  walletData: WalletData | null
  transactions: Record<string, Transaction[]>
  paymentProviders: Provider[]
  receiverHistory: Receiver[]
  back: () => void
  labels: Record<string, string>
}

const blankTransactions = { today: [], thisWeek: [], thisMonth: [], other: [] }

function messageOf(error: any, fallback: string) {
  return error?.response?.data?.message || fallback
}

function GlassModal({ title, close, children }: { title: string; close: () => void; children: React.ReactNode }) {
  useEffect(() => {
    const onKeyDown = (event: KeyboardEvent) => { if (event.key === 'Escape') close() }
    const previous = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    window.addEventListener('keydown', onKeyDown)
    return () => {
      document.body.style.overflow = previous
      window.removeEventListener('keydown', onKeyDown)
    }
  }, [close])

  return (
    <div className="react-wallet-modal-backdrop" role="presentation" onMouseDown={event => { if (event.target === event.currentTarget) close() }}>
      <section className="react-wallet-modal" role="dialog" aria-modal="true" aria-label={title}>
        <header className="react-wallet-modal__header">
          <h2>{title}</h2>
          <button type="button" className="react-wallet-icon-button" aria-label="Close" onClick={close}>×</button>
        </header>
        {children}
      </section>
    </div>
  )
}

export default function WalletPage({ locale, walletData, transactions, paymentProviders, receiverHistory, back, labels }: Props) {
  const [wallet, setWallet] = useState<WalletData | null>(walletData)
  const [history, setHistory] = useState(transactions || blankTransactions)
  const [providers, setProviders] = useState(paymentProviders || [])
  const [loading, setLoading] = useState(!walletData)
  const [historyLoading, setHistoryLoading] = useState(false)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [visibleBalance, setVisibleBalance] = useState(() => localStorage.getItem('hide_wallet_balance') !== '1')
  const [modal, setModal] = useState<'deposit' | 'transfer' | 'info' | null>(null)
  const [transaction, setTransaction] = useState<Transaction | null>(null)
  const [depositAmount, setDepositAmount] = useState('')
  const [providerId, setProviderId] = useState<number | string | ''>('')
  const [depositLoading, setDepositLoading] = useState(false)
  const [depositErrors, setDepositErrors] = useState<string[]>([])
  const [receiverQuery, setReceiverQuery] = useState('')
  const [receivers, setReceivers] = useState<Receiver[]>([])
  const [recentReceivers, setRecentReceivers] = useState<Receiver[]>(receiverHistory || [])
  const [receiverBusy, setReceiverBusy] = useState(false)
  const [receiver, setReceiver] = useState<Receiver | null>(null)
  const [transferAmount, setTransferAmount] = useState('')
  const [transferMessage, setTransferMessage] = useState('')
  const [transferError, setTransferError] = useState('')
  const [transferLoading, setTransferLoading] = useState(false)
  const receiverRequest = useRef(0)
  const receiverSearchTimer = useRef<number | null>(null)
  const currency = wallet?.currency
  const isCnyWallet = currency?.alpha_3_code === 'CNY' && wallet?.can_transact !== false
  const sections = [
    ['today', labels.today],
    ['thisWeek', labels.thisWeek],
    ['thisMonth', labels.thisMonth],
    ['other', labels.other],
  ] as const
  const hasTransactions = sections.some(([key]) => (history?.[key] || []).length)
  const commissionRate = Number(window.config('wallet.transfer.commission', 0))
  const commissionAmount = useMemo(() => {
    const amount = Number(transferAmount)
    return Number.isFinite(amount) ? amount * commissionRate / 100 : 0
  }, [commissionRate, transferAmount])
  const formatMoney = (value: number, code = currency?.alpha_3_code || 'CNY') => {
    try { return new Intl.NumberFormat(locale, { style: 'currency', currency: code }).format(value) }
    catch { return `${value.toFixed(2)} ${code}` }
  }

  const loadWalletAndTransactions = async ({ showLoading = true } = {}) => {
    if (showLoading) setLoading(true)
    setError('')
    try {
      const [walletResponse, transactionResponse] = await Promise.all([
        colibriAPI().wallet().getFrom('data'),
        colibriAPI().wallet().getFrom('transactions'),
      ])
      setWallet(walletResponse.data.data)
      const data = transactionResponse.data.data || {}
      setHistory({ today: data.today || [], thisWeek: data.this_week || [], thisMonth: data.this_month || [], other: data.other || [] })
    } catch (requestError) {
      setError(messageOf(requestError, labels.error))
      throw requestError
    } finally {
      if (showLoading) setLoading(false)
    }
  }

  useEffect(() => {
    void loadWalletAndTransactions().catch(() => {})
  }, [])

  useEffect(() => {
    if (modal !== 'deposit') return
    let active = true
    colibriAPI().wallet().getFrom('payment/providers')
      .then(response => { if (active) setProviders(response.data.data || []) })
      .catch(error => { if (active) setDepositErrors([messageOf(error, labels.error)]) })
    return () => { active = false }
  }, [modal])

  useEffect(() => {
    if (modal !== 'transfer' || recentReceivers.length) return
    let active = true
    colibriAPI().wallet().getFrom('receiver/history')
      .then(response => { if (active) setRecentReceivers(response.data.data || []) })
      .catch(() => {})
    return () => { active = false }
  }, [modal, recentReceivers.length])

  const reloadTransactions = async () => {
    setHistoryLoading(true)
    try {
      await loadWalletAndTransactions({ showLoading: false })
    } catch (requestError) {
      setError(messageOf(requestError, labels.error))
    } finally { setHistoryLoading(false) }
  }

  const searchReceivers = async (value: string) => {
    setReceiverQuery(value)
    setReceivers([])
    receiverRequest.current += 1
    const requestId = receiverRequest.current
    if (receiverSearchTimer.current !== null) window.clearTimeout(receiverSearchTimer.current)
    if (!value.trim()) {
      setReceiverBusy(false)
      return
    }
    setReceiverBusy(true)
    receiverSearchTimer.current = window.setTimeout(async () => {
      try {
        const response = await colibriAPI().wallet().params({ wallet_number: value.trim() }).getFrom('receiver/find')
        if (requestId === receiverRequest.current) setReceivers(response.data.data ? [response.data.data] : [])
      } catch {
        if (requestId === receiverRequest.current) setReceivers([])
      } finally {
        if (requestId === receiverRequest.current) setReceiverBusy(false)
      }
    }, 220)
  }

  const submitDeposit = async (event: React.FormEvent) => {
    event.preventDefault()
    const amount = Number(depositAmount)
    if (!isCnyWallet || !Number.isFinite(amount) || amount <= 0 || !providerId || depositLoading) return
    setDepositLoading(true)
    setDepositErrors([])
    try {
      const response = await colibriAPI().wallet().with({ amount: depositAmount, provider: providerId }).sendTo('deposit')
      const result = response.data.data
      if (result?.is_hosted_checkout && result.checkout_url) window.location.assign(result.checkout_url)
      else if (result?.checkout_url) window.location.assign(result.checkout_url)
      else setDepositErrors([labels.error])
    } catch (requestError: any) {
      const errors = requestError?.response?.data?.errors || {}
      setDepositErrors([...(errors.amount || []), ...(errors.provider || [])].filter(Boolean))
      if (!Object.keys(errors).length) setDepositErrors([messageOf(requestError, labels.error)])
    } finally { setDepositLoading(false) }
  }

  const submitTransfer = async (event: React.FormEvent) => {
    event.preventDefault()
    const amount = Number(transferAmount)
    if (!isCnyWallet || !receiver || !Number.isFinite(amount) || amount <= 0 || transferMessage.length > 140 || transferLoading) return
    setTransferLoading(true)
    setTransferError('')
    try {
      await colibriAPI().wallet().with({
        amount: transferAmount,
        wallet_number: receiver.wallet_number,
        message: transferMessage,
      }).sendTo('transfer')
      setNotice(labels.saved)
      setModal(null)
      setReceiver(null)
      setTransferAmount('')
      setTransferMessage('')
      await loadWalletAndTransactions({ showLoading: false })
    } catch (requestError: any) {
      setTransferError(requestError?.response?.data?.errors?.amount?.[0] || messageOf(requestError, labels.error))
    } finally { setTransferLoading(false) }
  }

  const closeModal = () => {
    setModal(null)
    setDepositAmount('')
    setProviderId('')
    setDepositErrors([])
    setReceiver(null)
    setReceiverQuery('')
    setReceivers([])
    setTransferAmount('')
    setTransferMessage('')
    setTransferError('')
    receiverRequest.current += 1
    if (receiverSearchTimer.current !== null) {
      window.clearTimeout(receiverSearchTimer.current)
      receiverSearchTimer.current = null
    }
    setReceiverBusy(false)
  }
  const copyWallet = async () => {
    if (!wallet?.wallet_number) return
    try {
      await navigator.clipboard.writeText(String(wallet.wallet_number))
      setNotice(labels.copied)
      window.setTimeout(() => setNotice(''), 2200)
    } catch { setError(labels.error) }
  }

  return (
    <main className="react-wallet-page">
      <header className="react-wallet-heading">
        <button className="react-wallet-back" type="button" aria-label={labels.back} onClick={back}>‹</button>
        <div><p className="react-wallet-eyebrow">COLIBRIPLUS · FINANCE</p><h1>{labels.title}</h1></div>
        {wallet && <button className="react-wallet-address" type="button" onClick={() => setModal('info')}>{wallet.wallet_number}</button>}
      </header>
      {notice && <p className="react-wallet-notice" role="status">{notice}</p>}
      {error && <p className="react-wallet-error" role="alert">{error}<button type="button" onClick={() => { setError(''); void reloadTransactions() }}>{labels.retry}</button></p>}
      {loading ? (
        <div className="react-wallet-skeleton" role="status">{labels.loading}</div>
      ) : wallet ? (
        <div className="react-wallet-layout">
          <section className="react-wallet-overview">
            <div className="react-wallet-balance">
              <div>
                <span>{labels.currentBalance}</span>
                <strong>{visibleBalance ? wallet.balance.formatted : '•'.repeat(Math.max(6, String(wallet.balance.formatted).length))}</strong>
                <span>{currency?.name} · {currency?.alpha_3_code}</span>
              </div>
              <div className="react-wallet-balance-actions">
                <button type="button" className="react-wallet-icon-button" aria-label={visibleBalance ? 'Hide balance' : 'Show balance'} onClick={() => {
                  const next = !visibleBalance
                  setVisibleBalance(next)
                  if (next) localStorage.removeItem('hide_wallet_balance')
                  else localStorage.setItem('hide_wallet_balance', '1')
                }}>{visibleBalance ? '◉' : '◎'}</button>
                <button type="button" className="react-wallet-icon-button" aria-label={labels.walletInfo} onClick={() => setModal('info')}>ⓘ</button>
              </div>
            </div>
            <div className="react-wallet-actions">
              {isCnyWallet && <button type="button" onClick={() => setModal('deposit')}><span className="react-wallet-action-icon">＋</span><strong>{labels.deposit}</strong><small>{labels.addMoney}</small></button>}
              {isCnyWallet && <button type="button" onClick={() => setModal('transfer')}><span className="react-wallet-action-icon">↗</span><strong>{labels.transfer}</strong><small>{labels.sendToAnother}</small></button>}
              <a href={window.embedder('routes.business_wallet_cashouts', '#')}><span className="react-wallet-action-icon">↥</span><strong>{labels.withdrawal}</strong><small>{labels.requestWithdrawal}</small></a>
            </div>
            {!isCnyWallet && <p className="react-wallet-helper">此钱包为历史外币钱包，余额和流水按原始币种保留；不支持人民币充值或币种兑换。</p>}
          </section>

          <section className="react-wallet-history">
            <header><h2>{labels.transactions}</h2>{historyLoading && <span>{labels.loading}</span>}</header>
            {sections.map(([key, title]) => (history?.[key] || []).length > 0 && (
              <section className="react-wallet-period" key={key}>
                <h3>{title}</h3>
                {history[key].map((item: Transaction) => (
                  <button type="button" className="react-wallet-transaction" key={item.id || item.tnx_id} onClick={() => setTransaction(item)}>
                    <span className="react-wallet-transaction-icon">{item.type?.key === 'deposit' ? '＋' : item.is_incoming ? '↙' : '↗'}</span>
                    <span className="react-wallet-transaction-copy"><strong>{item.source?.name}</strong><small>{item.type?.label}{Number(item.commission?.rate) > 0 ? ` · ${labels.commission} ${item.commission.amount.formatted}` : ''}</small></span>
                    <span className={`react-wallet-transaction-amount${item.is_incoming ? ' is-incoming' : ''}`}><strong>{item.is_incoming ? '+' : '−'}{item.amount.formatted}</strong><small>{item.date?.time_ago}</small></span>
                  </button>
                ))}
              </section>
            ))}
            {!historyLoading && !hasTransactions && <div className="react-wallet-empty"><strong>{labels.empty}</strong><button type="button" onClick={() => void reloadTransactions()}>{labels.retry}</button></div>}
          </section>
        </div>
      ) : (
        <div className="react-wallet-empty"><strong>{labels.error}</strong><GlassButton size="md" material="tinted" onClick={() => window.location.reload()}>{labels.retry}</GlassButton></div>
      )}

      {isCnyWallet && modal === 'deposit' && (
        <GlassModal title={labels.depositMoney} close={closeModal}>
          <form className="react-wallet-form" onSubmit={submitDeposit}>
            <label><span>{labels.depositAmount}</span><GlassInput value={depositAmount} onValueChange={setDepositAmount} placeholder={`0.00 ${currency?.symbol || ''}`} type="number" min="0.01" step="0.01" size="lg" material="tinted" className="w-full" /></label>
            <p className="react-wallet-helper">{labels.depositAmountHelper}</p>
            {!!depositErrors.length && <p className="react-wallet-error" role="alert">{depositErrors.join(' ')}</p>}
            <fieldset><legend>Payment method</legend><div className="react-wallet-providers">
              {providers.map((provider: Provider) => <button type="button" key={provider.id} aria-pressed={providerId === provider.id} className={providerId === provider.id ? 'is-selected' : ''} onClick={() => setProviderId(provider.id)}><img src={provider.logo} alt="" /><span>{provider.name}</span></button>)}
            </div></fieldset>
            <p className="react-wallet-helper" dangerouslySetInnerHTML={{ __html: labels.termsAgreement }} />
            <GlassButton type="submit" size="lg" material="tinted" disabled={!Number(depositAmount) || Number(depositAmount) <= 0 || !providerId || depositLoading} className="react-wallet-submit">{depositLoading ? labels.loading : labels.continue}</GlassButton>
          </form>
        </GlassModal>
      )}

      {isCnyWallet && modal === 'transfer' && (
        <GlassModal title={labels.transferMoney} close={closeModal}>
          {!receiver ? (
            <div className="react-wallet-form">
              <label><span>{labels.receiver}</span><GlassInput value={receiverQuery} onValueChange={value => void searchReceivers(value)} placeholder={labels.receiverPlaceholder} size="lg" material="tinted" className="w-full" /></label>
              <p className="react-wallet-helper">{labels.receiverHelper}</p>
              {receiverBusy && <p className="react-wallet-helper">{labels.loading}</p>}
              <div className="react-wallet-receivers">
                {(receivers.length ? receivers : recentReceivers).map((item: Receiver) => <button type="button" key={item.id} onClick={() => setReceiver(item)}><img src={item.relations?.user?.avatar_url} alt="" /><span><strong>{item.relations?.user?.name}</strong><small>{item.wallet_number}</small></span></button>)}
                {!receiverBusy && receiverQuery && !receivers.length && <p>{labels.noReceiver}</p>}
              </div>
            </div>
          ) : (
            <form className="react-wallet-form" onSubmit={submitTransfer}>
              <div className="react-wallet-selected-receiver"><img src={receiver.relations?.user?.avatar_url} alt="" /><div><strong>{receiver.relations?.user?.name}</strong><small>{receiver.wallet_number}</small></div><button type="button" onClick={() => setReceiver(null)}>{labels.reselectReceiver}</button></div>
              <label><span>{labels.transferAmount}</span><GlassInput value={transferAmount} onValueChange={setTransferAmount} type="number" min="0.01" step="0.01" placeholder={`0.00 ${currency?.symbol || ''}`} size="lg" material="tinted" className="w-full" /></label>
              <p className="react-wallet-helper">{transferAmount ? labels.commissionAmount.replace('{amount}', formatMoney(commissionAmount)) : labels.commissionHelper}</p>
              <label><span>{labels.transferMessage}</span><textarea maxLength={140} rows={3} value={transferMessage} onChange={event => setTransferMessage(event.target.value)} /><small>{transferMessage.length}/140</small></label>
              {transferError && <p className="react-wallet-error" role="alert">{transferError}</p>}
              <GlassButton type="submit" size="lg" material="tinted" disabled={!Number(transferAmount) || Number(transferAmount) <= 0 || transferMessage.length > 140 || transferLoading} className="react-wallet-submit">{transferLoading ? labels.loading : labels.makeTransfer}</GlassButton>
            </form>
          )}
        </GlassModal>
      )}

      {modal === 'info' && wallet && (
        <GlassModal title={labels.walletInfo} close={closeModal}>
          <div className="react-wallet-info">
            <span>{labels.walletAddress}</span><strong>{wallet.wallet_number}</strong><GlassButton size="sm" material="tinted" onClick={() => void copyWallet()}>{labels.copyWallet}</GlassButton>
            <span>{labels.currency}</span><strong>{currency?.name} ({currency?.symbol})</strong>
          </div>
        </GlassModal>
      )}
      {transaction && <GlassModal title={labels.transactionDetails} close={() => setTransaction(null)}>
        <div className="react-wallet-transaction-detail">
          <strong className={transaction.is_incoming ? 'is-incoming' : ''}>{transaction.is_incoming ? '+' : '−'}{transaction.amount.formatted}</strong>
          <p>{transaction.source?.name} · {transaction.type?.label}</p>
          <dl>
            <div><dt>{labels.date}</dt><dd>{transaction.date?.formatted}</dd></div>
            <div><dt>{labels.status}</dt><dd>{transaction.status?.label}</dd></div>
            <div><dt>{labels.commission}</dt><dd>{transaction.commission?.amount?.formatted}</dd></div>
            <div><dt>{labels.transactionId}</dt><dd>{transaction.tnx_id}</dd></div>
            <div><dt>{labels.currency}</dt><dd>{transaction.currency?.name}</dd></div>
            <div><dt>{labels.total}</dt><dd>{transaction.total?.formatted}</dd></div>
          </dl>
          {transaction.message && <p>{transaction.message}</p>}
          <p className="react-wallet-helper">{labels.helper}</p>
          <a href={window.embedder('routes.help_center', '#')} target="_blank" rel="noopener noreferrer">{labels.help}</a>
        </div>
      </GlassModal>}
    </main>
  )
}
