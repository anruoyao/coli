import { useEffect, useMemo, useState } from 'react'
import type { FormEvent } from 'react'
import { AxiosAuth } from '@/kernel/services/axios/index.js'
import { Icon } from './icons'
import './wallet.css'

type Method = 'wechat_qr' | 'alipay_qr' | 'alipay_account'
type Withdrawal = { id: number | string; amount: string; fee: string; to_pay: string; currency: string; method: Method | string; status: string; rejection_reason?: string | null; created_at: string; reviewed_at?: string | null; paid_at?: string | null }
type WalletData = { currency: string; balance: string; withdrawal: { available: boolean; unavailable_reason?: string | null; minimum: string; maximum: string; fee_percent: number; methods: Array<{ id: Method; label: string }> }; withdrawals: Withdrawal[]; legacy_withdrawals?: Withdrawal[]; transactions: Array<{ id: number | string; amount?: string; amount_minor?: number; currency?: string; description?: string; type?: string; created_at?: string }> }
type Reward = { id: number | string; title: string; amount_minor: number; reason?: string | null; status: string; post?: { title: string; url: string } | null; created_at: string; paid_at: string | null }
type RewardData = { totals: { paid_minor: number }; items: Reward[]; currency?: string; pagination: { current_page: number; last_page: number; total: number } }
type Props = { locale: string; revision: number; refresh: () => void }

const strings = {
  zh: { balance: '钱包余额', available: '当前可申请提现', withdraw: '申请提现', formHint: '提现由人工审核处理；提交后不会自动到账。', unavailable: '当前钱包币种暂不支持人民币提现。请先完成币种迁移或联系支持。', walletRequired: '请先创建钱包后再申请提现。', amount: '提现金额（元）', method: '收款方式', wechatQr: '微信收款码', wechatAccount: '微信账号', alipayQr: '支付宝收款码', alipayAccount: '支付宝账号', realName: '支付宝实名', choose: '请选择', qrFile: '收款码图片', fileHint: '选择后仅用于本次申请，不会在页面回显。支持 PNG、JPG、WebP。', minimum: '最低', maximum: '单笔上限', fee: '手续费率', submit: '提交申请', submitting: '正在提交…', submitOk: '申请已提交，等待人工审核。请在提现记录中查看状态。', submitError: '申请未能提交，请检查信息后重试。', invalid: '请填写有效金额及所选收款方式要求的信息。', history: '提现记录', historyEmpty: '还没有提现记录', legacyRecord: '旧币种记录', amountCol: '申请金额', feeCol: '手续费', received: '预计到账', date: '申请时间', reviewedAt: '审核时间', status: '状态', rejected: '已拒绝', rejectedReason: '拒绝原因', pending: '待人工审核', reviewing: '审核中', approved: '审核通过', paid: '已打款', failed: '处理失败', cancelled: '已取消', rewards: '作品奖励', rewardsIntro: '这里展示平台发放的作品激励，与收益报表中的礼物和会员收益分开统计。', paidRewards: '已发放奖励', rewardEmpty: '暂时没有作品奖励', post: '关联作品', reason: '奖励说明', earned: '奖励金额', rewardStatus: '发放状态', waiting: '待发放', processing: '处理中', previous: '上一页', next: '下一页', page: '页', of: '/', loading: '正在加载…', error: '数据暂时无法加载，请重试。', notCreator: '此钱包和奖励页面仅供作者使用（403）。', retry: '重试', walletNote: '余额按钱包币种展示。提现以人民币（CNY）结算，实际到账金额及处理时间以审核结果为准。', transaction: '钱包流水', noTransactions: '暂无钱包流水', privacy: '收款信息仅用于本次申请，请确认填写正确。' },
  en: { balance: 'Wallet balance', available: 'Available to withdraw', withdraw: 'Request a withdrawal', formHint: 'Every request is reviewed manually. Submission does not mean an automatic payout.', unavailable: 'Withdrawals in CNY are unavailable for this wallet currency. Please contact support.', walletRequired: 'Create a wallet before requesting a withdrawal.', amount: 'Amount (CNY)', method: 'Payout method', wechatQr: 'WeChat QR code', wechatAccount: 'WeChat account', alipayQr: 'Alipay QR code', alipayAccount: 'Alipay account', realName: 'Alipay legal name', choose: 'Choose a method', qrFile: 'QR code image', fileHint: 'Used only for this request and never previewed here. PNG, JPG, or WebP.', minimum: 'Minimum', maximum: 'Per-request maximum', fee: 'Fee rate', submit: 'Submit request', submitting: 'Submitting…', submitOk: 'Request submitted for manual review. Track it in withdrawal history.', submitError: 'Could not submit the request. Check the details and try again.', invalid: 'Enter a valid amount and all details required for this method.', history: 'Withdrawal history', historyEmpty: 'No withdrawal requests yet', legacyRecord: 'Legacy currency', feeCol: 'Fee', received: 'Estimated payout', date: 'Requested', reviewedAt: 'Reviewed', status: 'Status', rejected: 'Rejected', rejectedReason: 'Reason', pending: 'Pending review', reviewing: 'In review', approved: 'Approved', paid: 'Paid', failed: 'Failed', cancelled: 'Cancelled', rewards: 'Work rewards', rewardsIntro: 'Platform work incentives are listed here separately from gifts and membership revenue in your earnings report.', paidRewards: 'Rewards paid', rewardEmpty: 'No work rewards yet', post: 'Related post', reason: 'Reward note', earned: 'Reward', rewardStatus: 'Status', waiting: 'Pending', processing: 'Processing', previous: 'Previous', next: 'Next', page: 'Page', of: 'of', loading: 'Loading…', error: 'Could not load this data.', notCreator: 'Creator wallet and rewards are restricted to creator accounts (403).', retry: 'Retry', walletNote: 'Balance uses your wallet currency. Withdrawals are in CNY and subject to manual review.', transaction: 'Wallet activity', noTransactions: 'No wallet activity yet', privacy: 'Payout details are used for this request. Please verify them before submitting.' },
  ja: { balance: 'ウォレット残高', available: '出金可能額', withdraw: '出金を申請', formHint: '申請は担当者が確認します。申請後すぐに自動送金されるものではありません。', unavailable: 'このウォレット通貨ではCNYでの出金を利用できません。サポートにお問い合わせください。', walletRequired: '出金申請の前にウォレットを作成してください。', amount: '金額（CNY）', method: '受取方法', wechatQr: 'WeChat QRコード', wechatAccount: 'WeChatアカウント', alipayQr: 'Alipay QRコード', alipayAccount: 'Alipayアカウント', realName: 'Alipay登録名', choose: '方法を選択', qrFile: 'QRコード画像', fileHint: '今回の申請にのみ使用し、画面には表示しません。PNG、JPG、WebP。', minimum: '最低額', maximum: '申請上限', fee: '手数料率', submit: '申請を送信', submitting: '送信中…', submitOk: '申請を送信しました。担当者の確認をお待ちください。', submitError: '申請を送信できませんでした。内容を確認して再試行してください。', invalid: '金額と受取方法に必要な情報を入力してください。', history: '出金履歴', historyEmpty: '出金申請はありません', legacyRecord: '旧通貨の記録', feeCol: '手数料', received: '予定受取額', date: '申請日時', reviewedAt: '審査日時', status: '状態', rejected: '却下', rejectedReason: '却下理由', pending: '確認待ち', reviewing: '確認中', approved: '承認済み', paid: '送金済み', failed: '処理失敗', cancelled: 'キャンセル済み', rewards: '作品報酬', rewardsIntro: '作品インセンティブは、ギフトやメンバーシップの収益レポートとは別に表示されます。', paidRewards: '支払済み報酬', rewardEmpty: '作品報酬はありません', post: '関連投稿', reason: '報酬の説明', earned: '報酬額', rewardStatus: '状態', waiting: '未払い', processing: '処理中', previous: '前へ', next: '次へ', page: 'ページ', of: '/', loading: '読み込み中…', error: '読み込みに失敗しました。', notCreator: 'ウォレットと報酬はクリエイターアカウント専用です（403）。', retry: '再試行', walletNote: '残高はウォレット通貨で表示します。出金はCNYで、審査が必要です。', transaction: 'ウォレット履歴', noTransactions: '履歴はありません', privacy: '受取情報は今回の申請にのみ使用します。送信前にご確認ください。' },
} as const

type Key = keyof typeof strings.zh
function localized(locale: string) { return (strings[(locale.startsWith('zh') ? 'zh' : locale.startsWith('ja') ? 'ja' : 'en')] as Record<Key, string>) }
function responseStatus(error: unknown) { return (error as { response?: { status?: number } })?.response?.status || 0 }
function money(value: number | string, locale: string, currency = 'CNY') { const n = typeof value === 'number' ? value / 100 : Number(value); try { return Number.isFinite(n) ? new Intl.NumberFormat(locale, { style: 'currency', currency }).format(n) : '—' } catch { return Number.isFinite(n) ? `${currency} ${n.toFixed(2)}` : '—' } }
function when(value: string | null | undefined, locale: string) { const n = value ? Date.parse(value) : NaN; return Number.isFinite(n) ? new Intl.DateTimeFormat(locale, { year: 'numeric', month: 'short', day: 'numeric' }).format(n) : '—' }
function statusLabel(status: string, t: Record<Key, string>) { const map: Record<string, Key> = { pending: 'pending', pending_review: 'pending', reviewing: 'reviewing', approved: 'approved', paid: 'paid', rejected: 'rejected', failed: 'failed', cancelled: 'cancelled', pending_payout: 'waiting', processing: 'processing' }; return map[status] ? t[map[status]] : status.replaceAll('_', ' ') }
function sameOriginPost(href?: string | null) { if (!href) return undefined; try { const url = new URL(href, window.location.origin); return url.origin === window.location.origin && /^https?:$/.test(url.protocol) ? `${url.pathname}${url.search}` : undefined } catch { return undefined } }

export default function Wallet({ locale, revision }: Props) {
  const t = localized(locale)
  const [wallet, setWallet] = useState<WalletData | null>(null)
  const [walletLastPage, setWalletLastPage] = useState(1)
  const [rewards, setRewards] = useState<RewardData | null>(null)
  const [rewardPage, setRewardPage] = useState(1)
  const [walletPage, setWalletPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<false | true | 'forbidden'>(false)
  const [method, setMethod] = useState<Method>('wechat_qr')
  const [amount, setAmount] = useState('')
  const [wechat, setWechat] = useState('')
  const [alipay, setAlipay] = useState('')
  const [realName, setRealName] = useState('')
  const [qr, setQr] = useState<File | null>(null)
  const [sending, setSending] = useState(false)
  const [feedback, setFeedback] = useState<'ok' | 'error' | 'invalid' | ''>('')
  const [refreshKey, setRefreshKey] = useState(0)

  useEffect(() => {
    const controller = new AbortController()
    setLoading(true); setError(false)
    Promise.all([
      AxiosAuth.get(`/v1/creator/wallet?page=${walletPage}`, { signal: controller.signal }),
      AxiosAuth.get(`/v1/creator/rewards?page=${rewardPage}`, { signal: controller.signal }),
    ]).then(([walletResponse, rewardResponse]) => {
      const w = walletResponse.data?.data
      const r = rewardResponse.data?.data
      if (!w || !r || !Array.isArray(w.withdrawals) || !Array.isArray(r.items)) throw new Error('Invalid creator wallet response')
      if (!controller.signal.aborted) { setWallet(w); setWalletLastPage(Math.max(1, Number(walletResponse.data?.meta?.withdrawals?.last_page || 1))); setRewards(r); setLoading(false) }
    }).catch(error => { if (!controller.signal.aborted) { setError(responseStatus(error) === 403 ? 'forbidden' : true); setLoading(false) } })
    return () => controller.abort()
  }, [revision, rewardPage, walletPage, refreshKey])

  const maximum = useMemo(() => wallet?.withdrawal.available ? Math.min(Number(wallet.withdrawal.maximum || Infinity), Number(wallet.balance || 0)) : 0, [wallet])
  const submit = async (event: FormEvent) => {
    event.preventDefault(); setFeedback('')
    const value = Number(amount)
    if (!/^\d{1,8}(?:\.\d{1,2})?$/.test(amount) || !Number.isFinite(value) || value < Number(wallet?.withdrawal.minimum || 0) || value > maximum || (method === 'wechat_qr' && (!qr || !wechat.trim())) || (method === 'alipay_qr' && !qr) || (method === 'alipay_account' && (!alipay.trim() || !realName.trim()))) { setFeedback('invalid'); return }
    const data = new FormData(); data.append('amount', amount); data.append('method', method)
    if (method === 'wechat_qr') data.append('wechat_account', wechat.trim())
    if (method === 'alipay_account') { data.append('alipay_account', alipay.trim()); data.append('alipay_real_name', realName.trim()) }
    if (qr && method !== 'alipay_account') data.append('qr_code', qr)
    setSending(true)
    try {
      await AxiosAuth.post('/v1/creator/wallet/withdrawals', data)
      setFeedback('ok'); setAmount(''); setWechat(''); setAlipay(''); setRealName(''); setQr(null)
      const input = document.getElementById('cs-wallet-qr') as HTMLInputElement | null; if (input) input.value = ''
      setRefreshKey(value => value + 1)
    } catch { setFeedback('error') } finally { setSending(false) }
  }

  const methodName = (id: string) => id === 'wechat_qr' ? t.wechatQr : id === 'alipay_qr' ? t.alipayQr : id === 'alipay_account' ? t.alipayAccount : id
  return <div className="cs-wallet">
    {loading && <div className="cs-message" role="status"><span className="cs-spinner" aria-hidden="true" />{t.loading}</div>}
    {error && <div className="cs-message cs-message--error" role="alert"><Icon name="info" />{error === 'forbidden' ? t.notCreator : t.error}<button type="button" className="cs-button cs-button--subtle" onClick={() => setRefreshKey(value => value + 1)}>{t.retry}</button></div>}
    {wallet && <>
      <section className="cs-wallet-hero" aria-label={t.balance}>
        <div className="cs-wallet-hero-mark"><Icon name="wallet" size={24} /></div>
          <div><span>{t.balance} · {wallet.currency}</span><strong>{money(wallet.balance, locale, wallet.currency)}</strong><small>{t.walletNote}</small></div>
      </section>
      <div className="cs-wallet-columns">
        <section className="cs-panel cs-wallet-form-panel">
          <header className="cs-wallet-heading"><div><span className="cs-wallet-kicker">01 / PAYOUT</span><h2>{t.withdraw}</h2></div><Icon name="send" size={21} /></header>
          <p className="cs-section-note">{t.formHint}</p>
          {!wallet.withdrawal.available && <p className="cs-wallet-unavailable" role="status">{wallet.withdrawal.unavailable_reason === 'wallet_missing' ? t.walletRequired : t.unavailable}</p>}
          <div className="cs-wallet-limits"><span>{t.minimum}<b>{money(wallet.withdrawal.minimum, locale)}</b></span><span>{t.maximum}<b>{money(wallet.withdrawal.maximum, locale)}</b></span><span>{t.fee}<b>{wallet.withdrawal.fee_percent}%</b></span></div>
          <form className="cs-wallet-form" onSubmit={submit} noValidate>
            <fieldset className="cs-wallet-fields" disabled={!wallet.withdrawal.available || sending}>
            <label>{t.amount}<input required inputMode="decimal" type="number" min={wallet.withdrawal.minimum} max={maximum} step="0.01" value={amount} onChange={event => setAmount(event.target.value)} placeholder="0.00" /></label>
            <label>{t.method}<select value={method} onChange={event => { setMethod(event.target.value as Method); setQr(null) }}>{wallet.withdrawal.methods.map(item => <option key={item.id} value={item.id}>{methodName(item.id)}</option>)}</select></label>
            {method === 'wechat_qr' && <label>{t.wechatAccount}<input autoComplete="off" value={wechat} onChange={event => setWechat(event.target.value)} maxLength={120} /></label>}
            {method === 'alipay_account' && <><label>{t.alipayAccount}<input autoComplete="off" value={alipay} onChange={event => setAlipay(event.target.value)} maxLength={190} /></label><label>{t.realName}<input autoComplete="off" value={realName} onChange={event => setRealName(event.target.value)} maxLength={120} /></label></>}
            {(method === 'wechat_qr' || method === 'alipay_qr') && <label>{t.qrFile}<input id="cs-wallet-qr" type="file" accept="image/png,image/jpeg,image/webp" onChange={event => setQr(event.target.files?.[0] || null)} /><small>{t.fileHint}</small></label>}
            </fieldset>
            <p className="cs-wallet-privacy"><Icon name="shield" size={16} />{t.privacy}</p>
            {feedback && <p className={`cs-wallet-feedback is-${feedback}`} role={feedback === 'error' || feedback === 'invalid' ? 'alert' : 'status'}>{feedback === 'ok' ? t.submitOk : feedback === 'invalid' ? t.invalid : t.submitError}</p>}
            <button className="cs-button cs-primary cs-wallet-submit" type="submit" disabled={sending || !wallet.withdrawal.available || !wallet.withdrawal.methods.length}><Icon name="send" size={16} />{sending ? t.submitting : t.submit}</button>
          </form>
        </section>
        <section className="cs-panel cs-wallet-history">
          <header className="cs-wallet-heading"><div><span className="cs-wallet-kicker">02 / RECORDS</span><h2>{t.history}</h2></div><Icon name="receipt" size={21} /></header>
          {(wallet.legacy_withdrawals?.length || wallet.withdrawals.length) ? <div className="cs-wallet-records">{[...(wallet.legacy_withdrawals || []).map(item => ({ ...item, legacy: true })), ...wallet.withdrawals.map(item => ({ ...item, legacy: false }))].sort((a, b) => Date.parse(b.created_at) - Date.parse(a.created_at)).map(item => <article className="cs-wallet-record" key={`${item.legacy ? 'legacy-' : ''}${item.id}`}><div className="cs-wallet-record-top"><strong>{money(item.amount, locale, item.currency || wallet.currency)}</strong><span className={`cs-wallet-status status-${item.status}`}>{statusLabel(item.status, t)}</span></div><div className="cs-wallet-record-meta"><span>{item.legacy ? t.legacyRecord : methodName(item.method)}</span><time>{when(item.created_at, locale)}</time></div><dl><div><dt>{t.feeCol}</dt><dd>{money(item.fee, locale, item.currency || wallet.currency)}</dd></div><div><dt>{t.received}</dt><dd>{money(item.to_pay, locale, item.currency || wallet.currency)}</dd></div></dl>{item.reviewed_at && <p className="cs-wallet-reviewed">{t.reviewedAt}: {when(item.reviewed_at, locale)}</p>}{item.status === 'rejected' && item.rejection_reason && <p className="cs-wallet-rejection"><b>{t.rejectedReason}:</b> {item.rejection_reason}</p>}</article>)}</div> : <p className="cs-wallet-empty">{t.historyEmpty}</p>}
          {walletLastPage > 1 && <nav className="cs-pagination" aria-label={t.history}><small>{t.page} {walletPage} {t.of} {walletLastPage}</small><div><button className="cs-button cs-button--icon" type="button" aria-label={t.previous} disabled={walletPage <= 1 || loading} onClick={() => setWalletPage(walletPage - 1)}><Icon name="previous" /></button><button className="cs-button cs-button--icon" type="button" aria-label={t.next} disabled={walletPage >= walletLastPage || loading} onClick={() => setWalletPage(walletPage + 1)}><Icon name="chevron" /></button></div></nav>}
        </section>
      </div>
      <section className="cs-panel cs-wallet-activity"><header className="cs-wallet-heading"><div><span className="cs-wallet-kicker">03 / LEDGER</span><h2>{t.transaction}</h2></div></header>{wallet.transactions.length ? wallet.transactions.map(item => <div className="cs-wallet-transaction" key={item.id}><span>{item.description || item.type || '—'}</span><time>{when(item.created_at, locale)}</time><b>{item.amount_minor !== undefined ? money(item.amount_minor, locale, item.currency || wallet.currency) : money(item.amount || '0', locale, item.currency || wallet.currency)}</b></div>) : <p className="cs-wallet-empty">{t.noTransactions}</p>}</section>
    </>}
    <section className="cs-panel cs-rewards">
      <header className="cs-wallet-heading"><div><span className="cs-wallet-kicker">04 / CREATOR REWARDS</span><h2>{t.rewards}</h2></div><Icon name="gift" size={22} /></header><p className="cs-section-note">{t.rewardsIntro}</p>
      {rewards && <><div className="cs-reward-total"><span>{t.paidRewards}</span><strong>{money(rewards.totals.paid_minor, locale)}</strong></div>
        {rewards.items.length ? <div className="cs-reward-list">{rewards.items.map(item => { const href = sameOriginPost(item.post?.url); return <article className="cs-reward-item" key={item.id}><div className="cs-reward-item-title"><strong>{item.title || item.post?.title || '—'}</strong><span className={`cs-wallet-status status-${item.status}`}>{statusLabel(item.status, t)}</span></div><div className="cs-reward-detail"><span>{t.reason}: {item.reason || '—'}</span><time>{when(item.created_at, locale)}</time></div>{item.post && <div className="cs-reward-post"><span>{t.post}</span>{href ? <a href={href}>{item.post.title || item.title}</a> : <span>{item.post.title || item.title}</span>}</div>}<div className="cs-reward-amount"><strong>{money(item.amount_minor, locale)}</strong>{item.paid_at && <small>{t.paid} · {when(item.paid_at, locale)}</small>}</div></article> })}</div> : <p className="cs-wallet-empty">{t.rewardEmpty}</p>}
        {rewards.pagination.last_page > 1 && <nav className="cs-pagination" aria-label={t.rewards}><small>{t.page} {rewards.pagination.current_page} {t.of} {rewards.pagination.last_page}</small><div><button className="cs-button cs-button--icon" type="button" aria-label={t.previous} disabled={rewardPage <= 1 || loading} onClick={() => setRewardPage(rewardPage - 1)}><Icon name="previous" /></button><button className="cs-button cs-button--icon" type="button" aria-label={t.next} disabled={rewardPage >= rewards.pagination.last_page || loading} onClick={() => setRewardPage(rewardPage + 1)}><Icon name="chevron" /></button></div></nav>}
      </>}
    </section>
  </div>
}
