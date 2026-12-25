import { useEffect, useId, useMemo, useRef, useState } from 'react'
import type { CSSProperties, FormEvent, ReactNode } from 'react'
import { AxiosAuth } from '@/kernel/services/axios/index.js'
import { Icon as SharedIcon } from './icons'
import './earnings.css'

type Range = 7 | 30
type Amounts = {
  gift_minor: number
  membership_minor: number
  gift_refund_minor: number
  membership_refund_minor: number
  net_minor: number
}
type Day = Amounts & { date: string }
type Entry = {
  id: number
  source: 'gift' | 'membership'
  kind: 'credit' | 'refund'
  currency: string
  wallet_amount_minor: number
  gross_amount_minor: number | null
  supporter: string | null
  label: string | null
  created_at: string
}
type Report = { wallet_currency: string | null; timezone: string; daily: Day[]; lifetime: Amounts | null; recent_entries: Entry[] }
type Plan = {
  id: number
  name: string
  slug: string
  description: string | null
  price_cents: number
  currency: string
  interval: 'month' | 'year'
  perks: unknown[] | Record<string, unknown>
  status: 'active' | 'inactive'
  is_featured: boolean
}
type Subscriber = {
  id: number
  status: 'active' | 'canceled' | 'expired'
  current_period_end: string | null
  subscriber?: { name: string; username: string; avatar_url: string | null } | null
  plan: Plan | null
}
type SubscriberMeta = { current_page: number; last_page: number; has_more: boolean; total: number; current_subscribers: number; as_of: string }
type ApiResult<T, M = never> = { data: T; meta?: M }
type Tone = 'blue' | 'green' | 'warn'
type Context = ReturnType<typeof useStrings>
const REQUEST_TIMEOUT = 20_000

const copy = {
  en: {
    revenue: 'Revenue overview', revenueIntro: 'See what gifts and memberships have earned for you.',
    days7: 'Last 7 days', days30: 'Last 30 days', range: 'Revenue date range', exportCsv: 'Export CSV', exporting: 'Preparing CSV…', exported: 'CSV download started.', exportError: 'Could not export earnings. Try again.',
    loading: 'Loading…', retry: 'Try again', reportError: 'Could not load revenue.', signIn: 'Your session has ended. Sign in and try again.',
    noWallet: 'Wallet currency unavailable', noWalletDetail: 'Earnings can’t be shown without a wallet currency. Your existing plans and subscriber list are still available below.',
    net: 'Net earnings', credits: 'Creator credits', refunds: 'Posted refunds', allTime: 'All-time net', afterShare: 'After the platform’s share', debits: 'Deducted from creator earnings',
    history: 'Revenue history', gifts: 'Gifts', memberships: 'Memberships', mix: 'Revenue by source', gross: 'Gross paid', gift: 'Gift', membership: 'Membership',
    netShort: 'Net', daily: 'View daily amounts', dailyTable: 'Daily revenue amounts', date: 'Date', zone: 'Reporting time zone:',
    noRevenue: 'No earnings in this period', noRevenueDetail: 'Posted gift and membership credits and refunds will appear here.',
    ledgerNote: 'Net earnings are creator credits after the platform’s share, minus refunds posted to your wallet. Gross is what supporters paid before the split. Unposted payments and refunds are excluded. These figures aren’t your wallet balance, and only your current wallet currency is included.',
    bySourceNote: 'Share of creator credits, before refunds.', creditLabel: 'Credit', refundLabel: 'Refund',
    activity: 'Recent activity', activityIntro: 'Latest gift and membership entries posted to your wallet.', activityEmpty: 'No posted transactions yet.',
    plans: 'Membership plans', plansIntro: 'Set the price and perks supporters get when they join.', newPlan: 'New plan',
    noPlans: 'No membership plans yet', noPlansDetail: 'Create a plan to offer supporters member benefits.',
    planLimit: 'You can have up to 3 CNY plans, including inactive plans. Historical plans in other currencies are kept separate.', planCurrencyMissing: 'A CNY wallet is required to create or activate a plan.', legacyPlan: 'Historical plan · shown in its original currency. It cannot be edited or activated.',
    plansError: 'Could not load your membership plans.', active: 'Active', inactive: 'Inactive', featured: 'Featured', monthly: 'Monthly', yearly: 'Yearly',
    perMonth: '/ month', perYear: '/ year', edit: 'Edit', activate: 'Activate', deactivate: 'Deactivate', remove: 'Remove',
    editPlan: 'Edit plan', createPlan: 'Create a membership plan', save: 'Save changes', create: 'Create plan', saving: 'Saving…', cancel: 'Cancel', close: 'Close',
    name: 'Plan name', price: 'Price', interval: 'Membership period', description: 'Description', perks: 'Member perks', slug: 'Plan URL label',
    slugHelp: 'Use lowercase letters, numbers, or hyphens. Leave blank to generate it from the name.', editSlugHelp: 'Use lowercase letters, numbers, or hyphens.',
    priceHelp: 'Use a decimal point and up to two decimal places, for example 4.99.', priceLocked: 'This price can’t be changed without a matching wallet currency.',
    perksHelp: 'One perk per line, up to 20.', featuredHelp: 'Only one plan can be featured at a time.', optional: '(optional)',
    nameInvalid: 'Enter a plan name up to 120 characters.', priceInvalid: 'Enter a price from 0.01 to 99,999,999.99.',
    slugInvalid: 'Enter a URL label up to 160 characters with lowercase letters, numbers, and hyphens.', slugTaken: 'This URL label is already in use.',
    descriptionInvalid: 'Use no more than 10,000 characters.', perksInvalid: 'Enter no more than 20 perks.', currencyInvalid: 'The plan currency must match your wallet. Refresh before trying again.',
    invalidForm: 'Check the highlighted fields.', planSaveError: 'Could not save the plan. Try again.', planSaved: 'Plan saved.', planCreated: 'Plan created.',
    removePlan: 'Remove membership plan?', removeHelp: 'This stops new sign-ups. A plan with membership history is made inactive to retain its records and existing access. Otherwise, it is permanently deleted.',
    removing: 'Removing…', removeError: 'Could not remove the plan. Try again.', planRemoved: 'The plan is no longer offered.',
    activateHelp: 'Activate this plan to offer it to new subscribers again.', activateCurrency: 'This plan needs a CNY wallet before it can be activated.', activateError: 'Could not activate the plan. Try again.', planActivated: 'Plan activated.', deactivateHelp: 'Stop offering this plan to new subscribers. Existing membership access is unchanged.', deactivateError: 'Could not deactivate the plan. Try again.', planDeactivated: 'Plan deactivated.',
    subscribers: 'Subscribers', subscribersIntro: 'See membership status and when access ends.', subscribersError: 'Could not load subscribers.',
    noSubscribers: 'No subscribers yet', noSubscribersDetail: 'Memberships will appear here after someone joins a plan.', subscriber: 'Member',
    currentAccess: 'With access now', currentAccessHelp: 'Counts each member once, including members who canceled but still have access.',
    canceled: 'Canceled · access continues', expired: 'Ended', accessUntil: 'Access until', endedOn: 'Ended',
    previous: 'Previous', next: 'Next', page: 'Page', of: 'of', pagination: 'Subscriber pages',
  },
  zh: {
    revenue: '收益概览', revenueIntro: '查看礼物和会员带来的创作者收益。',
    days7: '过去 7 天', days30: '过去 30 天', range: '收益日期范围', exportCsv: '导出 CSV', exporting: '正在生成 CSV…', exported: '已开始下载 CSV。', exportError: '无法导出收益，请重试。',
    loading: '正在加载…', retry: '重试', reportError: '无法加载收益。', signIn: '登录已过期，请重新登录后重试。',
    noWallet: '无法获取钱包币种', noWalletDetail: '缺少钱包币种，暂时无法显示收益。仍可在下方查看现有方案和订阅者。',
    net: '净收益', credits: '创作者入账', refunds: '已扣回退款', allTime: '累计净收益', afterShare: '已扣除平台分成', debits: '已从创作者收益中扣回',
    history: '收益趋势', gifts: '礼物', memberships: '会员', mix: '收益来源', gross: '支付总额', gift: '礼物', membership: '会员',
    netShort: '净收益', daily: '查看每日明细', dailyTable: '每日收益明细', date: '日期', zone: '统计时区：',
    noRevenue: '此期间暂无收益记录', noRevenueDetail: '已入账的礼物、会员款项和退款会显示在这里。',
    ledgerNote: '净收益为扣除平台分成后的创作者入账，再减去已从钱包扣回的退款。支付总额为支持者在分成前支付的金额。未入账的款项和退款不计入统计。这里仅统计当前钱包币种，不代表钱包余额。',
    bySourceNote: '按退款扣回前的创作者入账计算。', creditLabel: '入账', refundLabel: '退款',
    activity: '近期交易', activityIntro: '最近已记入钱包的礼物和会员交易。', activityEmpty: '暂无已入账交易。',
    plans: '会员方案', plansIntro: '设置订阅价格和会员可享权益。', newPlan: '新建方案',
    noPlans: '暂无会员方案', noPlansDetail: '创建方案，为支持者提供会员权益。',
    planLimit: '最多可创建 3 个人民币方案，已停用方案也计入上限。历史外币方案单独保留。', planCurrencyMissing: '只有人民币（CNY）钱包可以创建或启用会员方案。', legacyPlan: '历史外币方案 · 按原币种显示，不可编辑或启用。',
    plansError: '无法加载会员方案。', active: '启用中', inactive: '已停用', featured: '推荐', monthly: '按月', yearly: '按年',
    perMonth: '/ 月', perYear: '/ 年', edit: '编辑', activate: '启用', deactivate: '停用', remove: '移除',
    editPlan: '编辑会员方案', createPlan: '创建会员方案', save: '保存修改', create: '创建方案', saving: '正在保存…', cancel: '取消', close: '关闭',
    name: '方案名称', price: '价格', interval: '会员周期', description: '说明', perks: '会员权益', slug: '方案网址标识',
    slugHelp: '可使用小写字母、数字和连字符。留空则根据方案名称生成。', editSlugHelp: '可使用小写字母、数字和连字符。',
    priceHelp: '请使用小数点，最多保留两位小数，例如 4.99。', priceLocked: '只有钱包币种与方案币种一致时才能修改价格。',
    perksHelp: '每行一项，最多 20 项。', featuredHelp: '同一时间只能推荐一个方案。', optional: '（选填）',
    nameInvalid: '请输入方案名称，不超过 120 个字符。', priceInvalid: '请输入 0.01 至 99,999,999.99 之间的价格。',
    slugInvalid: '请输入不超过 160 个字符的小写字母、数字或连字符作为网址标识。', slugTaken: '该网址标识已被使用。',
    descriptionInvalid: '请将说明控制在 10,000 个字符以内。', perksInvalid: '权益不能超过 20 项。', currencyInvalid: '方案币种必须与钱包币种一致，请刷新后重试。',
    invalidForm: '请检查标记的字段。', planSaveError: '未能保存方案，请重试。', planSaved: '方案已保存。', planCreated: '方案已创建。',
    removePlan: '移除会员方案？', removeHelp: '移除后将停止新订阅。若该方案有订阅记录，则会被停用并保留记录和现有会员权益；否则将被永久删除。',
    removing: '正在移除…', removeError: '未能移除方案，请重试。', planRemoved: '方案已停止接受新订阅。',
    activateHelp: '启用后，新的订阅者即可加入此方案。', activateCurrency: '只有人民币（CNY）钱包才能启用方案。', activateError: '未能启用方案，请重试。', planActivated: '方案已启用。', deactivateHelp: '停用后将停止接受新订阅，不影响现有会员权益。', deactivateError: '未能停用方案，请重试。', planDeactivated: '方案已停用。',
    subscribers: '订阅者', subscribersIntro: '查看会员状态和权益到期时间。', subscribersError: '无法加载订阅者。',
    noSubscribers: '暂无订阅者', noSubscribersDetail: '有用户加入方案后，订阅记录将显示在这里。', subscriber: '会员',
    currentAccess: '当前有权益的会员', currentAccessHelp: '同一会员只计一次，已取消但权益尚未到期的会员也计入。',
    canceled: '已取消 · 权益有效', expired: '已结束', accessUntil: '权益有效至', endedOn: '结束于',
    previous: '上一页', next: '下一页', page: '页码', of: '/', pagination: '订阅者分页',
  },
  ja: {
    revenue: '収益の概要', revenueIntro: 'ギフトとメンバーシップから得た収益を確認できます。',
    days7: '過去7日間', days30: '過去30日間', range: '収益の集計期間', exportCsv: 'CSVを出力', exporting: 'CSVを準備中…', exported: 'CSVのダウンロードを開始しました。', exportError: '収益データを出力できませんでした。もう一度お試しください。',
    loading: '読み込み中…', retry: '再試行', reportError: '収益を読み込めませんでした。', signIn: 'セッションの有効期限が切れました。ログインし直してからお試しください。',
    noWallet: 'ウォレットの通貨を確認できません', noWalletDetail: 'ウォレットの通貨が不明なため、収益を表示できません。既存のプランと登録者は下で確認できます。',
    net: '純収益', credits: 'クリエイターへの入金', refunds: '差し引かれた返金額', allTime: '累計純収益', afterShare: 'プラットフォームの取り分を差し引いた額', debits: 'クリエイターの収益から差し引いた額',
    history: '収益の推移', gifts: 'ギフト', memberships: 'メンバーシップ', mix: '収益の内訳', gross: '総支払額', gift: 'ギフト', membership: 'メンバーシップ',
    netShort: '純収益', daily: '日別の明細を表示', dailyTable: '日別の収益明細', date: '日付', zone: '集計のタイムゾーン：',
    noRevenue: 'この期間の収益はありません', noRevenueDetail: 'ウォレットに反映されたギフト、メンバーシップの入金、返金がここに表示されます。',
    ledgerNote: '純収益は、プラットフォームの取り分を差し引いたクリエイターへの入金から、ウォレットから差し引かれた返金額を引いたものです。総支払額は、分配前に支援者が支払った金額です。ウォレットに未反映の支払いと返金は含まれません。現在のウォレット通貨での取引のみを集計しており、ウォレット残高とは異なります。',
    bySourceNote: '返金を差し引く前のクリエイターへの入金の内訳です。', creditLabel: '入金', refundLabel: '返金',
    activity: '最近の取引', activityIntro: 'ウォレットに反映されたギフトとメンバーシップの取引です。', activityEmpty: 'ウォレットに反映された取引はまだありません。',
    plans: 'メンバーシッププラン', plansIntro: 'メンバーが加入時に支払う料金と、受けられる特典を設定できます。', newPlan: '新規プラン',
    noPlans: 'メンバーシッププランはまだありません', noPlansDetail: 'プランを作成して、支援者にメンバー特典を提供しましょう。',
    planLimit: '停止中を含め、CNYのプランは最大3件までです。過去の他通貨のプランは別に保持されます。', planCurrencyMissing: 'プランの作成・再開にはCNYウォレットが必要です。', legacyPlan: '過去の他通貨のプラン · 元の通貨で表示され、編集・再開はできません。',
    plansError: 'メンバーシッププランを読み込めませんでした。', active: '有効', inactive: '停止中', featured: 'おすすめ', monthly: '月単位', yearly: '年単位',
    perMonth: '/ 月', perYear: '/ 年', edit: '編集', activate: '再開', deactivate: '停止', remove: '削除',
    editPlan: 'プランを編集', createPlan: 'メンバーシッププランを作成', save: '変更を保存', create: 'プランを作成', saving: '保存中…', cancel: 'キャンセル', close: '閉じる',
    name: 'プラン名', price: '料金', interval: 'メンバーシップの期間', description: '説明', perks: 'メンバー特典', slug: 'プランURLの識別子',
    slugHelp: '半角の英小文字、数字、ハイフンを使えます。空欄の場合はプラン名から自動生成されます。', editSlugHelp: '半角の英小文字、数字、ハイフンを使えます。',
    priceHelp: '小数点以下は2桁まで入力できます（例：4.99）。', priceLocked: 'ウォレットとプランの通貨が一致しないと料金を変更できません。',
    perksHelp: '1行に1つ、最大20件まで入力できます。', featuredHelp: 'おすすめに設定できるプランは1件のみです。', optional: '（任意）',
    nameInvalid: 'プラン名を120文字以内で入力してください。', priceInvalid: '0.01〜99,999,999.99の範囲で料金を入力してください。',
    slugInvalid: '半角の英小文字、数字、ハイフンを使い、160文字以内で入力してください。', slugTaken: 'このURL識別子はすでに使われています。',
    descriptionInvalid: '説明を10,000文字以内で入力してください。', perksInvalid: '特典は20件以内にしてください。', currencyInvalid: 'プランの通貨はウォレットの通貨と一致する必要があります。ページを再読み込みしてからお試しください。',
    invalidForm: '強調表示された項目を確認してください。', planSaveError: 'プランを保存できませんでした。もう一度お試しください。', planSaved: 'プランを保存しました。', planCreated: 'プランを作成しました。',
    removePlan: 'メンバーシッププランを削除しますか？', removeHelp: '新規登録の受付を停止します。登録履歴があるプランは停止扱いとなり、履歴と既存メンバーのアクセス権は保持されます。登録履歴がないプランは完全に削除されます。',
    removing: '処理中…', removeError: 'プランを削除できませんでした。もう一度お試しください。', planRemoved: 'このプランの新規登録の受付を停止しました。',
    activateHelp: 'このプランを再開すると、新規登録を再び受け付けます。', activateCurrency: 'プランの再開にはCNYウォレットが必要です。', activateError: 'プランを再開できませんでした。もう一度お試しください。', planActivated: 'プランを再開しました。', deactivateHelp: '新規登録の受付を停止します。既存メンバーのアクセス権には影響しません。', deactivateError: 'プランを停止できませんでした。もう一度お試しください。', planDeactivated: 'プランを停止しました。',
    subscribers: 'メンバー登録者', subscribersIntro: 'メンバーシップの状態とアクセス権の有効期限を確認できます。', subscribersError: '登録者を読み込めませんでした。',
    noSubscribers: '登録者はまだいません', noSubscribersDetail: 'プランへの登録があると、ここに表示されます。', subscriber: 'メンバー',
    currentAccess: 'アクセス権が有効なメンバー', currentAccessHelp: 'メンバーごとに1人として集計します。解約済みでも、アクセス権が有効なメンバーは集計に含まれます。',
    canceled: '解約済み・アクセス有効', expired: '終了', accessUntil: '有効期限：', endedOn: '終了日：',
    previous: '前へ', next: '次へ', page: 'ページ', of: '/', pagination: '登録者一覧のページ切り替え',
  },
} as const

function useStrings(locale: string) {
  const copyKey = locale.startsWith('zh') ? 'zh' : locale.startsWith('ja') ? 'ja' : 'en'
  const language = { en: 'en', zh: 'zh-CN', ja: 'ja-JP' }[copyKey]
  return useMemo(() => {
    const t = copy[copyKey]
    const number = new Intl.NumberFormat(language)
    const calendarDay = new Intl.DateTimeFormat(language, { month: 'short', day: 'numeric', timeZone: 'UTC' })
    const moneyFormats = new Map<string, Intl.NumberFormat>()
    function money(amount: number, currency: string, signed = false) {
      if (currency.toUpperCase() === 'CNY') {
        const value = new Intl.NumberFormat(language, { minimumFractionDigits: 2, maximumFractionDigits: 2, signDisplay: signed ? 'exceptZero' : 'auto' }).format(amount / 100)
        return `¥${value}`
      }
      const key = `${currency}:${signed}`
      if (!moneyFormats.has(key)) {
        moneyFormats.set(key, new Intl.NumberFormat(language, {
          style: 'currency', currency, currencyDisplay: 'code', signDisplay: signed ? 'exceptZero' : 'auto',
          minimumFractionDigits: 2, maximumFractionDigits: 2,
        }))
      }
      return moneyFormats.get(key)!.format(amount / 100)
    }
    function displayDate(date: string, timezone?: string) {
      if (!Number.isFinite(Date.parse(date))) return '—'
      const options: Intl.DateTimeFormatOptions = { year: 'numeric', month: 'short', day: 'numeric' }
      try { return new Intl.DateTimeFormat(language, { ...options, timeZone: timezone }).format(new Date(date)) }
      catch { return new Intl.DateTimeFormat(language, options).format(new Date(date)) }
    }
    return {
      t, n: (amount: number) => number.format(amount), money, displayDate,
      day: (value: string) => calendarDay.format(new Date(`${value}T00:00:00Z`)),
    }
  }, [copyKey, language])
}

function statusOf(error: unknown) {
  return (error as { response?: { status?: number } })?.response?.status || 0
}

function feedback(status: number, fallback: string, ctx: Context) {
  return [401, 419].includes(status) ? ctx.t.signIn : fallback
}

function useResource<T, M = never>(path: string) {
  const [revision, setRevision] = useState(0)
  const [state, setState] = useState<{ path: string; revision: number; result?: ApiResult<T, M>; error?: number }>({ path: '', revision: -1 })
  useEffect(() => {
    const abort = new AbortController()
    AxiosAuth.get<ApiResult<T, M>>(path, { signal: abort.signal, timeout: REQUEST_TIMEOUT }).then(response => {
      if (!abort.signal.aborted) setState({ path, revision, result: response.data })
    }).catch((error: unknown) => {
      if (!abort.signal.aborted) setState(previous => ({ path, revision, result: previous.result, error: statusOf(error) }))
    })
    return () => abort.abort()
  }, [path, revision])
  const current = state.path === path
  const loading = !current || state.revision !== revision
  return {
    result: current && state.error === undefined ? state.result : undefined,
    previousResult: state.result, loading,
    error: loading ? undefined : state.error,
    refresh: () => setRevision(value => value + 1),
  }
}

type IconName = Parameters<typeof SharedIcon>[0]['name']

/**
 * Keep the earnings surface on the shared Phosphor icon set.  The tiny local
 * adapter deliberately leaves the public JSX unchanged so this page can keep
 * its stable selectors while the icon source is maintained in one place.
 */
function Icon({ name }: { name: IconName }) {
  return <SharedIcon name={name} size={20} />
}

function State({ title, detail, icon = 'info', retry, alert = false }: { title: string; detail?: string; icon?: IconName; retry?: ReactNode; alert?: boolean }) {
  return <div className="cse-state" role={alert ? 'alert' : undefined}>
    <span className="cse-state-icon"><Icon name={icon} /></span>
    <strong>{title}</strong>
    {detail && <p>{detail}</p>}
    {retry}
  </div>
}

function Loading({ ctx }: { ctx: Context }) {
  return <p className="cse-loading" role="status"><span className="cse-spinner" aria-hidden="true" />{ctx.t.loading}</p>
}

function Retry({ ctx, onClick }: { ctx: Context; onClick: () => void }) {
  return <button className="cs-button cs-secondary" type="button" onClick={onClick}>{ctx.t.retry}</button>
}

function sum(days: Day[]): Amounts {
  return days.reduce((total, day) => ({
    gift_minor: total.gift_minor + day.gift_minor,
    membership_minor: total.membership_minor + day.membership_minor,
    gift_refund_minor: total.gift_refund_minor + day.gift_refund_minor,
    membership_refund_minor: total.membership_refund_minor + day.membership_refund_minor,
    net_minor: total.net_minor + day.net_minor,
  }), { gift_minor: 0, membership_minor: 0, gift_refund_minor: 0, membership_refund_minor: 0, net_minor: 0 })
}

const credits = (value: Amounts) => value.gift_minor + value.membership_minor
const refunds = (value: Amounts) => value.gift_refund_minor + value.membership_refund_minor

function Metric({ label, amount, note, tone, icon }: { label: string; amount: string; note: string; tone: Tone; icon: IconName }) {
  return <article className="cse-metric" data-tone={tone}>
    <div className="cse-metric-title"><Icon name={icon} /><div>{label}</div></div>
    <strong className="cse-metric-value">{amount}</strong>
    <small>{note}</small>
  </article>
}

function History({ days, currency, ctx }: { days: Day[]; currency: string; ctx: Context }) {
  const { t, money, day } = ctx
  const upper = Math.max(0, ...days.map(credits))
  const lower = Math.max(0, ...days.map(refunds))
  const height = Math.max(upper, lower, 1)
  const showCredits = upper > 0
  const showRefunds = lower > 0
  const both = showCredits && showRefunds
  const zero = both ? 50 : showCredits ? 100 : 0
  const percent = (amount: number) => `${100 * amount / height / (both ? 2 : 1)}%`

  return <article className="cs-panel cse-history">
    <header className="cse-card-head">
      <div><h3>{t.history}</h3><p>{day(days[0].date)} – {day(days[days.length - 1].date)}</p></div>
    </header>
    {!showCredits && !showRefunds ? <State icon="chart" title={t.noRevenue} detail={t.noRevenueDetail} /> : <>
      <ul className="cse-legend" aria-hidden="true">
        <li><i className="cse-swatch cse-gift" />{t.gifts}</li>
        <li><i className="cse-swatch cse-member" />{t.memberships}</li>
        <li><i className="cse-swatch cse-refund" />{t.refunds}</li>
      </ul>
      <div className="cse-chart" aria-hidden="true" style={{ '--cse-zero': `${zero}%`, '--cse-days': days.length } as CSSProperties}>
        <div className="cse-axis">
          {showCredits && <span className="cse-axis-top">{money(height, currency)}</span>}
          <span className="cse-axis-zero">{money(0, currency)}</span>
          {showRefunds && <span className="cse-axis-bottom">{money(-height, currency)}</span>}
        </div>
        <div className="cse-columns">
          {days.map(point => <div className="cse-day" key={point.date} title={`${day(point.date)} · ${t.netShort}: ${money(point.net_minor, currency)}`}>
            <div className="cse-bar-positive" style={{ height: percent(credits(point)) }}>
              {point.membership_minor > 0 && <i className="cse-member" style={{ flexGrow: point.membership_minor }} />}
              {point.gift_minor > 0 && <i className="cse-gift" style={{ flexGrow: point.gift_minor }} />}
            </div>
            {refunds(point) > 0 && <i className="cse-bar-negative cse-refund" style={{ height: percent(refunds(point)) }} />}
          </div>)}
        </div>
        <div className="cse-chart-dates"><span>{day(days[0].date)}</span><span>{day(days[Math.floor(days.length / 2)].date)}</span><span>{day(days[days.length - 1].date)}</span></div>
      </div>
      <details className="cse-data">
        <summary>{t.daily}</summary>
        <div className="cse-data-scroll" role="region" aria-label={t.dailyTable} tabIndex={0}>
          <table aria-label={t.dailyTable}>
            <thead><tr><th scope="col">{t.date}</th><th scope="col">{t.gifts}</th><th scope="col">{t.memberships}</th><th scope="col">{t.refunds}</th><th scope="col">{t.netShort}</th></tr></thead>
            <tbody>{[...days].reverse().map(point => <tr key={point.date}>
              <th scope="row"><time dateTime={point.date}>{day(point.date)}</time></th>
              <td>{money(point.gift_minor, currency)}</td><td>{money(point.membership_minor, currency)}</td>
              <td>{money(-refunds(point) || 0, currency)}</td><td>{money(point.net_minor, currency)}</td>
            </tr>)}</tbody>
          </table>
        </div>
      </details>
    </>}
  </article>
}

function SourceMix({ amounts, currency, ctx }: { amounts: Amounts; currency: string; ctx: Context }) {
  const { t, money } = ctx
  const credit = credits(amounts)
  const giftPart = credit ? 100 * amounts.gift_minor / credit : 0
  return <article className="cs-panel cse-mix">
    <header className="cse-card-head"><div><h3>{t.mix}</h3><p>{t.bySourceNote}</p></div></header>
    <div className="cse-mix-track" aria-hidden="true">
      {credit > 0 && <><i className="cse-gift" style={{ width: `${giftPart}%` }} /><i className="cse-member" style={{ width: `${100 - giftPart}%` }} /></>}
    </div>
    <dl className="cse-mix-list">
      <div><dt><i className="cse-swatch cse-gift" />{t.gifts}</dt><dd>{money(amounts.gift_minor, currency)}</dd></div>
      <div><dt><i className="cse-swatch cse-member" />{t.memberships}</dt><dd>{money(amounts.membership_minor, currency)}</dd></div>
      <div><dt><i className="cse-swatch cse-refund" />{t.refunds}</dt><dd>{money(-refunds(amounts) || 0, currency)}</dd></div>
      <div className="cse-mix-net"><dt>{t.net}</dt><dd>{money(amounts.net_minor, currency)}</dd></div>
    </dl>
  </article>
}

function Activity({ report, ctx }: { report: Report; ctx: Context }) {
  const { t, money, displayDate } = ctx
  const heading = useId()
  return <section className="cs-panel cse-activity" aria-labelledby={heading}>
    <header className="cse-card-head"><div><h2 id={heading}>{t.activity}</h2><p>{t.activityIntro}</p></div></header>
    {report.recent_entries.length === 0 ? <State icon="wallet" title={t.activityEmpty} /> : <ul className="cse-activity-list">
      {report.recent_entries.map(item => {
        const gift = item.source === 'gift'
        const refund = item.kind === 'refund'
        const source = gift ? t.gift : t.membership
        return <li key={item.id} className="cse-activity-row">
          <span className="cse-token" data-tone={refund ? 'warn' : gift ? 'blue' : 'green'}><Icon name={gift ? 'gift' : 'members'} /></span>
          <div className="cse-row-detail">
            <strong>{item.label || source}</strong>
            <div className="cse-row-meta"><span>{source} · {refund ? t.refundLabel : t.creditLabel}</span>{item.supporter && <span dir="auto">@{item.supporter}</span>}</div>
          </div>
          <time className="cse-entry-date" dateTime={item.created_at}>{displayDate(item.created_at, report.timezone)}</time>
          <div className="cse-entry-amount" data-refund={refund}>
            <strong>{money(item.wallet_amount_minor, item.currency, true)}</strong>
            {item.gross_amount_minor !== null && <small>{t.gross}: {money(item.gross_amount_minor, item.currency)}</small>}
          </div>
        </li>
      })}
    </ul>}
  </section>
}

function Revenue({ report, resource, ctx }: { report: Report | null; resource: ReturnType<typeof useResource<Report>>; ctx: Context }) {
  const { t, money } = ctx
  const heading = useId()
  const [range, setRange] = useState<Range>(7)
  const [exportResult, setExportResult] = useState<'ok' | number | null>(null)
  const [exporting, setExporting] = useState(false)
  const exportRequest = useRef<AbortController | null>(null)
  const days = report?.daily.slice(-range) || []
  const currency = report?.wallet_currency

  useEffect(() => () => exportRequest.current?.abort(), [])

  async function download() {
    if (exportRequest.current || !currency) return
    const abort = new AbortController()
    exportRequest.current = abort
    setExportResult(null)
    setExporting(true)
    try {
      const response = await AxiosAuth.get<Blob>('v1/creator/earnings/export', { params: { view: 'studio', days: range }, responseType: 'blob', signal: abort.signal, timeout: 60_000 })
      if (abort.signal.aborted) return
      if (!response.data.type.startsWith('text/csv')) throw new Error('Invalid CSV response')
      const url = URL.createObjectURL(response.data)
      const link = document.createElement('a')
      link.href = url
      link.download = `creator-earnings-${range}-days.csv`
      document.body.append(link)
      link.click()
      link.remove()
      window.setTimeout(() => URL.revokeObjectURL(url), 30000)
      setExportResult('ok')
    } catch (error) {
      if (!abort.signal.aborted) setExportResult(statusOf(error))
    } finally {
      exportRequest.current = null
      if (!abort.signal.aborted) setExporting(false)
    }
  }

  const amounts = sum(days)
  return <section className="cse-revenue" aria-labelledby={heading}>
    <header className="cse-section-head">
        <div><h2 id={heading}>{t.revenue}</h2><p>{t.revenueIntro}</p></div>
      <div className="cse-revenue-controls">
        <div className="cse-ranges" role="group" aria-label={t.range}>
          {([7, 30] as const).map(value => <button key={value} type="button" aria-pressed={range === value} disabled={!currency || exporting} onClick={() => { setRange(value); setExportResult(null) }}>{value === 7 ? t.days7 : t.days30}</button>)}
        </div>
        <button type="button" className="cs-button cs-secondary" disabled={!currency || exporting} onClick={() => void download()}>
          <Icon name="download" />{exporting ? t.exporting : t.exportCsv}
        </button>
      </div>
    </header>
    {exportResult !== null && <p className="cse-feedback" data-error={exportResult !== 'ok'} role={exportResult === 'ok' ? 'status' : 'alert'}>
      {exportResult === 'ok' ? t.exported : feedback(exportResult, t.exportError, ctx)}
    </p>}
    {resource.loading && !report ? <div className="cs-panel"><Loading ctx={ctx} /></div>
      : !report || resource.error !== undefined ? <div className="cs-panel"><State alert title={feedback(resource.error ?? 0, t.reportError, ctx)} retry={<Retry ctx={ctx} onClick={resource.refresh} />} /></div>
      : !currency ? <div className="cs-panel"><State icon="wallet" title={t.noWallet} detail={t.noWalletDetail} /></div>
      : <>
        <div className="cs-panel cse-metrics" role="group" aria-label={t.net}>
           <Metric icon="chart" tone="blue" label={t.net} amount={money(amounts.net_minor, currency)} note={report.lifetime ? `${t.allTime}: ${money(report.lifetime.net_minor, currency)}` : t.afterShare} />
           <Metric icon="cash" tone="green" label={t.credits} amount={money(credits(amounts), currency)} note={t.afterShare} />
           <Metric icon="receipt" tone="warn" label={t.refunds} amount={money(-refunds(amounts) || 0, currency)} note={t.debits} />
        </div>
        <div className="cse-report-grid">
          {days.length > 0 && <History days={days} currency={currency} ctx={ctx} />}
          <SourceMix amounts={amounts} currency={currency} ctx={ctx} />
        </div>
        <div className="cse-ledger-note">
          <Icon name="info" /><div>{t.ledgerNote} <span>{t.zone} {report.timezone}</span></div>
        </div>
        <Activity report={report} ctx={ctx} />
      </>}
  </section>
}

function Dialog({ title, children, busy, onClose, ctx }: { title: string; children: ReactNode; busy: boolean; onClose: () => void; ctx: Context }) {
  const element = useRef<HTMLDialogElement>(null)
  const heading = useId()
  useEffect(() => {
    const dialog = element.current
    dialog?.showModal()
    return () => { if (dialog?.open) dialog.close() }
  }, [])
  return <dialog ref={element} className="cse-dialog" aria-labelledby={heading} onCancel={event => { event.preventDefault(); if (!busy) onClose() }}>
    <div className="cse-dialog-inner">
      <header><h3 id={heading}>{title}</h3><button className="cse-icon-button" type="button" aria-label={ctx.t.close} disabled={busy} onClick={onClose}><Icon name="close" /></button></header>
      {children}
    </div>
  </dialog>
}

type FormField = 'name' | 'price_cents' | 'description' | 'perks' | 'slug' | 'interval' | 'currency' | 'plans' | 'status' | 'is_featured'
type FormErrors = Partial<Record<FormField, string>>

// The payment API stores two decimals for every wallet currency. Convert digits directly, not rounded floats.
function minorUnits(value: string) {
  const parts = /^(\d{1,8})(?:\.(\d{1,2}))?$/.exec(value.trim())
  if (!parts) return null
  const amount = Number(parts[1]) * 100 + Number((parts[2] || '').padEnd(2, '0'))
  return amount >= 1 && amount <= 9_999_999_999 ? amount : null
}

function decimalUnits(value: number) {
  return `${Math.floor(value / 100)}.${String(value % 100).padStart(2, '0')}`
}

function validationErrors(error: unknown, ctx: Context): FormErrors {
  const errors = (error as { response?: { data?: { errors?: Record<string, unknown> } } })?.response?.data?.errors
  if (!errors || typeof errors !== 'object') return {}
  const { t } = ctx
  const local: Partial<Record<string, string>> = {
    name: t.nameInvalid, price_cents: t.priceInvalid, slug: t.slugTaken, description: t.descriptionInvalid,
    perks: t.perksInvalid, currency: t.currencyInvalid, plans: t.planLimit, interval: t.invalidForm,
  }
  return Object.fromEntries(Object.keys(errors).flatMap(key => local[key] ? [[key, local[key]]] : []))
}

function PlanEditor({ plan, walletCurrency, ctx, onClose, onSaved }: { plan: Plan | null; walletCurrency: string | null; ctx: Context; onClose: () => void; onSaved: (text: string) => void }) {
  const { t } = ctx
  const id = useId()
  const currency = plan?.currency || walletCurrency
  const isCnyPlan = currency?.toUpperCase() === 'CNY'
  const priceEditable = walletCurrency?.toUpperCase() === 'CNY' && isCnyPlan
  const initialPerks = Object.values(plan?.perks || {}).filter((perk): perk is string => typeof perk === 'string').join('\n')
  const [draft, setDraft] = useState(() => ({
    name: plan?.name || '', price: plan ? decimalUnits(plan.price_cents) : '', interval: plan?.interval || 'month',
    description: plan?.description || '', slug: plan?.slug || '', perks: initialPerks, is_featured: Boolean(plan?.is_featured),
  }))
  const [errors, setErrors] = useState<FormErrors>({})
  const [message, setMessage] = useState('')
  const [busy, setBusy] = useState(false)
  const request = useRef<AbortController | null>(null)
  const notice = useRef<HTMLParagraphElement>(null)
  useEffect(() => () => request.current?.abort(), [])
  useEffect(() => { if (message) notice.current?.focus() }, [message, errors])

  function fieldProps(field: FormField, hint = false) {
    return { id: `${id}-${field}`, name: field, 'aria-invalid': Boolean(errors[field]), 'aria-describedby': [hint && `${id}-${field}-hint`, errors[field] && `${id}-${field}-error`].filter(Boolean).join(' ') || undefined }
  }
  function fieldError(field: FormField) {
    return errors[field] && <span id={`${id}-${field}-error`} className="cse-field-error">{errors[field]}</span>
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (request.current) return
    const name = draft.name.trim()
    const slug = draft.slug.trim()
    const description = draft.description.trim()
    const perks = draft.perks.split(/\r?\n/).map(line => line.trim()).filter(Boolean)
    const price = minorUnits(draft.price)
    const invalid: FormErrors = {}
    if (!name || [...name].length > 120) invalid.name = t.nameInvalid
    if ((slug || plan) && !/^[a-z0-9-]{1,160}$/.test(slug)) invalid.slug = t.slugInvalid
    if (priceEditable && price === null) invalid.price_cents = t.priceInvalid
    if (!plan && !priceEditable) invalid.currency = t.planCurrencyMissing
    if ([...description].length > 10000) invalid.description = t.descriptionInvalid
    if (perks.length > 20) invalid.perks = t.perksInvalid
    setErrors(invalid)
    if (Object.keys(invalid).length) { setMessage(t.invalidForm); return }

    const payload = {
      name, description: description || null, interval: draft.interval, is_featured: draft.is_featured,
      ...(slug ? { slug } : {}),
      ...(!plan || draft.perks !== initialPerks ? { perks } : {}),
      ...(priceEditable ? { price_cents: price, currency: 'CNY' } : {}),
    }
    const abort = new AbortController()
    request.current = abort
    setBusy(true)
    setMessage('')
    try {
      const options = { signal: abort.signal, timeout: REQUEST_TIMEOUT }
      if (plan) await AxiosAuth.patch(`v1/creator/plans/${plan.id}`, payload, options)
      else await AxiosAuth.post('v1/creator/plans', payload, options)
      if (!abort.signal.aborted) onSaved(plan ? t.planSaved : t.planCreated)
    } catch (error) {
      if (!abort.signal.aborted) {
        const result = validationErrors(error, ctx)
        setErrors(result)
        setMessage(result.plans || result.currency || (Object.keys(result).length ? t.invalidForm : feedback(statusOf(error), t.planSaveError, ctx)))
      }
    } finally {
      request.current = null
      if (!abort.signal.aborted) setBusy(false)
    }
  }

  return <Dialog title={plan ? t.editPlan : t.createPlan} busy={busy} onClose={onClose} ctx={ctx}>
    <form className="cse-plan-form" onSubmit={event => void submit(event)} noValidate aria-busy={busy}>
      {message && <p className="cse-feedback" data-error="true" role="alert" tabIndex={-1} ref={notice}>{message}</p>}
      <div className="cse-fields">
        <label className="cse-field cse-field-wide"><span>{t.name}</span>
          <input {...fieldProps('name')} autoFocus required maxLength={120} disabled={busy} value={draft.name} onChange={event => setDraft({ ...draft, name: event.target.value })} />
          {fieldError('name')}
        </label>
       <label className="cse-field"><span>{t.price}{currency && !isCnyPlan ? ` (${currency})` : currency ? ' (CNY · ¥)' : ''}</span>
          <input {...fieldProps('price_cents', true)} inputMode="decimal" maxLength={11} placeholder="0.00" required={priceEditable} disabled={busy || !priceEditable} value={draft.price} onChange={event => setDraft({ ...draft, price: event.target.value })} />
          <small id={`${id}-price_cents-hint`}>{priceEditable ? t.priceHelp : t.priceLocked}</small>{fieldError('price_cents')}
        </label>
        <label className="cse-field"><span>{t.interval}</span>
          <select {...fieldProps('interval')} disabled={busy} value={draft.interval} onChange={event => setDraft({ ...draft, interval: event.target.value === 'year' ? 'year' : 'month' })}><option value="month">{t.monthly}</option><option value="year">{t.yearly}</option></select>
          {fieldError('interval')}
        </label>
        <label className="cse-field cse-field-wide"><span>{t.description} <small>{t.optional}</small></span>
          <textarea {...fieldProps('description')} rows={2} maxLength={10000} disabled={busy} value={draft.description} onChange={event => setDraft({ ...draft, description: event.target.value })} />{fieldError('description')}
        </label>
        <label className="cse-field cse-field-wide"><span>{t.perks} <small>{t.optional}</small></span>
          <textarea {...fieldProps('perks', true)} rows={2} disabled={busy} value={draft.perks} onChange={event => setDraft({ ...draft, perks: event.target.value })} />
          <small id={`${id}-perks-hint`}>{t.perksHelp}</small>{fieldError('perks')}
        </label>
        <label className="cse-field cse-field-wide"><span>{t.slug} {!plan && <small>{t.optional}</small>}</span>
          <input {...fieldProps('slug', true)} dir="ltr" maxLength={160} autoCapitalize="none" spellCheck={false} required={Boolean(plan)} disabled={busy} value={draft.slug} onChange={event => setDraft({ ...draft, slug: event.target.value })} />
          <small id={`${id}-slug-hint`}>{plan ? t.editSlugHelp : t.slugHelp}</small>{fieldError('slug')}
        </label>
        <label className="cse-check cse-field-wide">
          <input type="checkbox" name="is_featured" disabled={busy} checked={draft.is_featured} onChange={event => setDraft({ ...draft, is_featured: event.target.checked })} />
          <span>{t.featured}<small>{t.featuredHelp}</small></span>
        </label>
      </div>
      <footer className="cse-dialog-actions">
        <button type="button" className="cs-button cs-secondary" disabled={busy} onClick={onClose}>{t.cancel}</button>
        <button type="submit" className="cs-button" disabled={busy || (!plan && !priceEditable)}>{busy ? t.saving : plan ? t.save : t.create}</button>
      </footer>
    </form>
  </Dialog>
}

function ConfirmPlan({ plan, action, ctx, onClose, onSaved }: { plan: Plan; action: 'remove' | 'activate' | 'deactivate'; ctx: Context; onClose: () => void; onSaved: (text: string) => void }) {
  const { t } = ctx
  const [busy, setBusy] = useState(false)
  const [problem, setProblem] = useState('')
  const request = useRef<AbortController | null>(null)
  const remove = action === 'remove'
  const activate = action === 'activate'
  useEffect(() => () => request.current?.abort(), [])

  async function confirm() {
    if (request.current) return
    const abort = new AbortController()
    request.current = abort
    setBusy(true)
    setProblem('')
    try {
      const path = `v1/creator/plans/${plan.id}`
      const options = { signal: abort.signal, timeout: REQUEST_TIMEOUT }
      if (remove) await AxiosAuth.delete(path, options)
      else await AxiosAuth.patch(path, { status: activate ? 'active' : 'inactive', currency: activate ? 'CNY' : plan.currency }, options)
      if (!abort.signal.aborted) onSaved(remove ? t.planRemoved : activate ? t.planActivated : t.planDeactivated)
    } catch (error) {
      if (!abort.signal.aborted) setProblem(feedback(statusOf(error), remove ? t.removeError : activate ? t.activateError : t.deactivateError, ctx))
    } finally {
      request.current = null
      if (!abort.signal.aborted) setBusy(false)
    }
  }

  return <Dialog title={remove ? t.removePlan : activate ? t.activate : t.deactivate} busy={busy} onClose={onClose} ctx={ctx}>
    <div className="cse-confirm">
      <strong dir="auto">{plan.name}</strong><p>{remove ? t.removeHelp : activate ? t.activateHelp : t.deactivateHelp}</p>
      {problem && <p className="cse-feedback" data-error="true" role="alert">{problem}</p>}
      <footer className="cse-dialog-actions">
        <button className="cs-button cs-secondary" type="button" autoFocus disabled={busy} onClick={onClose}>{t.cancel}</button>
        <button className={`cs-button ${remove ? 'cse-danger' : ''}`} type="button" disabled={busy} onClick={() => void confirm()}>{busy ? remove ? t.removing : t.saving : remove ? t.remove : activate ? t.activate : t.deactivate}</button>
      </footer>
    </div>
  </Dialog>
}

function Plans({ walletCurrency, walletLoading, ctx }: { walletCurrency: string | null; walletLoading: boolean; ctx: Context }) {
  const { t, money } = ctx
  const heading = useId()
  const resource = useResource<Plan[]>('v1/creator/plans')
  const plans = resource.result?.data
  const [dialog, setDialog] = useState<{ action: 'edit'; plan: Plan | null } | { action: 'remove' | 'activate'; plan: Plan } | null>(null)
  const [message, setMessage] = useState('')
  const cnyPlans = plans?.filter(plan => plan.currency?.toUpperCase() === 'CNY') || []
  const canCreate = Boolean(walletCurrency?.toUpperCase() === 'CNY' && plans && cnyPlans.length < 3 && !resource.loading && resource.error === undefined)

  function open(value: NonNullable<typeof dialog>) { setMessage(''); setDialog(value) }
  function saved(value: string) { setDialog(null); setMessage(value); resource.refresh() }

  return <section className="cs-panel cse-plans" aria-labelledby={heading} aria-busy={resource.loading}>
    <header className="cse-card-head">
      <div><h2 id={heading}>{t.plans}</h2><p>{t.plansIntro}</p></div>
      {plans && <button className="cs-button" type="button" disabled={!canCreate} onClick={() => open({ action: 'edit', plan: null })}><Icon name="plus" />{t.newPlan}</button>}
    </header>
    {message && <p className="cse-feedback" role="status">{message}</p>}
    {resource.error !== undefined ? <State alert title={feedback(resource.error, t.plansError, ctx)} retry={<Retry ctx={ctx} onClick={resource.refresh} />} />
      : !plans ? resource.loading ? <Loading ctx={ctx} /> : <State alert title={t.plansError} retry={<Retry ctx={ctx} onClick={resource.refresh} />} />
      : <>
        <p className="cse-plan-limit"><Icon name="info" />{walletLoading || walletCurrency?.toUpperCase() === 'CNY' ? t.planLimit : t.planCurrencyMissing}</p>
        {plans.length === 0 ? <State icon="members" title={t.noPlans} detail={t.noPlansDetail} /> : <ul className="cse-plan-list">
          {plans.map(plan => {
            const perks = Object.values(plan.perks || {}).filter((perk): perk is string => typeof perk === 'string')
            const isCnyPlan = plan.currency?.toUpperCase() === 'CNY'
            const canActivate = walletCurrency?.toUpperCase() === 'CNY' && isCnyPlan
            return <li className="cse-plan" key={plan.id}>
              <div className="cse-plan-top"><h3 dir="auto">{plan.name}</h3><div className="cse-plan-tags">
                <span className="cse-chip" data-tone={plan.status === 'active' ? 'green' : undefined}>{plan.status === 'active' ? t.active : t.inactive}</span>
               {plan.is_featured && <span className="cse-chip" data-tone="blue">{t.featured}</span>}
              </div></div>
              <p className="cse-plan-price"><strong>{money(plan.price_cents, plan.currency)}</strong> <span>{plan.interval === 'month' ? t.perMonth : t.perYear}</span></p>
              {plan.description && <p className="cse-plan-description" dir="auto">{plan.description}</p>}
              {perks.length > 0 && <details className="cse-perks"><summary>{t.perks}</summary><ul>{perks.map((perk, index) => <li key={index} dir="auto">{perk}</li>)}</ul></details>}
              {!isCnyPlan && <p className="cse-plan-limit" role="note">{t.legacyPlan}</p>}
              <div className="cse-plan-actions">
                  {isCnyPlan && <button className="cs-button cs-secondary" type="button" disabled={resource.loading} onClick={() => open({ action: 'edit', plan })} aria-label={`${t.edit}: ${plan.name}`}><Icon name="edit" />{t.edit}</button>}
                  {plan.status === 'inactive' && <button className="cs-button cs-secondary" type="button" disabled={resource.loading || !canActivate} onClick={() => open({ action: 'activate', plan })} aria-label={`${t.activate}: ${plan.name}`}><Icon name="check" />{t.activate}</button>}
                  {plan.status === 'active' && !isCnyPlan && <button className="cs-button cs-secondary" type="button" disabled={resource.loading} onClick={() => open({ action: 'deactivate', plan })} aria-label={`${t.deactivate}: ${plan.name}`}><Icon name="check" />{t.deactivate}</button>}
                 <button className="cs-button cs-secondary cse-remove" type="button" disabled={resource.loading} onClick={() => open({ action: 'remove', plan })} aria-label={`${t.remove}: ${plan.name}`}><Icon name="trash" />{t.remove}</button>
              </div>
              {plan.status === 'inactive' && !canActivate && !walletLoading && <small className="cse-plan-limit">{t.activateCurrency}</small>}
            </li>
          })}
        </ul>}
      </>}
    {dialog?.action === 'edit' ? <PlanEditor plan={dialog.plan} walletCurrency={walletCurrency} ctx={ctx} onClose={() => setDialog(null)} onSaved={saved} />
      : dialog && <ConfirmPlan plan={dialog.plan} action={dialog.action} ctx={ctx} onClose={() => setDialog(null)} onSaved={saved} />}
  </section>
}

function Subscribers({ ctx, timezone }: { ctx: Context; timezone?: string }) {
  const { t, n, displayDate } = ctx
  const heading = useId()
  const [page, setPage] = useState(1)
  const resource = useResource<Subscriber[], SubscriberMeta>(`v1/creator/subscribers?view=studio&page=${page}`)
  const { data, meta } = resource.result || {}
  const pagination = meta || resource.previousResult?.meta
  const stat = pagination?.current_subscribers

  return <section className="cs-panel cse-subscribers" aria-labelledby={heading} aria-busy={resource.loading}>
    <header className="cse-card-head"><div><h2 id={heading}>{t.subscribers}</h2><p>{t.subscribersIntro}</p></div></header>
    {typeof stat === 'number' && <div className="cse-member-stat">
      <span className="cse-token" data-tone="green"><Icon name="members" /></span>
      <div><strong>{n(stat)}</strong><span>{t.currentAccess}</span><small>{t.currentAccessHelp}</small></div>
    </div>}
    {resource.error !== undefined ? <State alert title={feedback(resource.error, t.subscribersError, ctx)} retry={<Retry ctx={ctx} onClick={resource.refresh} />} />
      : resource.loading ? <Loading ctx={ctx} />
      : !data || !meta ? <State alert title={t.subscribersError} retry={<Retry ctx={ctx} onClick={resource.refresh} />} />
      : data.length === 0 ? <State icon="members" title={t.noSubscribers} detail={t.noSubscribersDetail} />
      : <ul className="cse-subscriber-list">
        {data.map(item => {
          const user = item.subscriber
          const name = user?.name || user?.username || t.subscriber
          const hasAccess = item.status !== 'expired' && Boolean(item.current_period_end && Date.parse(item.current_period_end) > Date.parse(meta.as_of))
          const memberStatus = !hasAccess ? t.expired : item.status === 'canceled' ? t.canceled : t.active
          return <li className="cse-subscriber-row" key={item.id}>
            <span className="cse-avatar" aria-hidden="true">
              {Array.from(name)[0]}{user?.avatar_url && <img src={user.avatar_url} alt="" width={36} height={36} loading="lazy" onError={event => { event.currentTarget.hidden = true }} />}
            </span>
            <div className="cse-row-detail"><strong dir="auto">{name}</strong><div className="cse-row-meta">{user?.username && <span dir="auto">@{user.username}</span>}{item.plan?.name && <span dir="auto">{item.plan.name}</span>}</div></div>
            <div className="cse-subscriber-status">
              <span className="cse-chip" data-tone={hasAccess ? item.status === 'canceled' ? 'warn' : 'green' : undefined}>{memberStatus}</span>
              {item.current_period_end && <small>{hasAccess ? t.accessUntil : t.endedOn} <time dateTime={item.current_period_end}>{displayDate(item.current_period_end, timezone)}</time></small>}
            </div>
          </li>
        })}
      </ul>}
    {pagination && (pagination.last_page > 1 || page > 1) && <nav className="cse-pagination" aria-label={t.pagination}>
      <button className="cs-button cs-secondary" type="button" disabled={resource.loading || page <= 1} onClick={() => setPage(value => Math.max(1, value - 1))}><Icon name="left" />{t.previous}</button>
      <span aria-live="polite">{t.page} {n(page)} {t.of} {n(pagination.last_page)}</span>
      <button className="cs-button cs-secondary" type="button" disabled={resource.loading || !meta?.has_more} onClick={() => setPage(value => value + 1)}>{t.next}<Icon name="right" /></button>
    </nav>}
  </section>
}

export default function Earnings({ locale }: { locale: string }) {
  const ctx = useStrings(locale)
  const resource = useResource<Report>('v1/creator/earnings?view=studio')
  const data = resource.result?.data
  const report = data && Object.hasOwn(data, 'wallet_currency') && Array.isArray(data.daily) && Array.isArray(data.recent_entries) ? data : null

  return <div className="cse">
    <Revenue report={report} resource={resource} ctx={ctx} />
    <div className="cse-community">
      <Plans walletCurrency={report?.wallet_currency ?? null} walletLoading={resource.loading} ctx={ctx} />
      <Subscribers ctx={ctx} timezone={report?.timezone} />
    </div>
  </div>
}
