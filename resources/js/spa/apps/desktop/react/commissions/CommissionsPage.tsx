import { useCallback, useEffect, useId, useMemo, useRef, useState } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassDateReel } from '@glass/glass-date-reel'
import { GlassInput } from '@glass/glass-input'
import { GlassPopover, GlassPopoverClose, GlassPopoverContent, GlassPopoverDescription, GlassPopoverTitle, GlassPopoverTrigger } from '@glass/glass-popover'
import { GlassSelect } from '@glass/glass-select'
import { GlassTabs } from '@glass/glass-tabs'
import { colibriAPI } from '@/kernel/services/api-client/native/index.js'

type User = { id: number | string; username: string; name: string; avatar_url?: string }
type Offer = {
  uuid: string
  price_cents: number
  currency: string
  message: string
  delivery_days: number
  status: string
  creator?: User
  request?: { uuid: string; title: string }
}
type Delivery = { message: string; files: string[]; created_at: string }
type Order = {
  uuid: string
  status: string
  amount_cents: number
  request: { uuid: string; title: string; brief: string; currency: string }
  offer: { message: string; delivery_days: number }
  client: User
  creator: User
  deliveries: Delivery[]
  review?: { rating: number; comment: string } | null
  disputes?: { uuid: string; status: string; reason: string; resolution?: string }[]
  created_at: string
  delivered_at?: string
  accepted_at?: string
  auto_release_at?: string
  is_client: boolean
}
type Request = {
  uuid: string
  title: string
  brief: string
  reference_media: string[]
  budget_min: number | null
  budget_max: number | null
  currency: string
  deadline: string | null
  category: string | null
  category_group: string
  status: string
  offers_count: number
  client?: User
  created_at: string
  is_owner: boolean
  offers?: Offer[]
  order?: Order | null
}
type Filters = {
  category: string
  budget: string
  deadline: string
  sort: string
  currency: string
  min: string
  max: string
}
type PublishingOptions = {
  currencies: { alpha_3_code: string; name: string }[]
  wallet_currency: string | null
  earliest_deadline: string
}
type Props = {
  routeName: string
  uuid: string
  publish: boolean
  search: string
  authCheck: boolean
  userId: number | string | null
  returnTo: string
  requestGate: (returnTo: string) => void
  navigate: (path: string) => void
  clearPublish: () => void
}

const defaults: Filters = { category: '', budget: '', deadline: '', sort: 'latest', currency: '', min: '', max: '' }
const categories = [
  { value: '', label: '全部' },
  { value: 'photography', label: '约拍' },
  { value: 'styling', label: '妆造' },
  { value: 'editing', label: '后期' },
  { value: 'props', label: '道具' },
  { value: 'venue', label: '场地' },
  { value: 'other', label: '其他' },
]
const budgets = [
  { value: '', label: '不限', min: null, max: null },
  { value: 'below500', label: '500 以下', min: null, max: 50000 },
  { value: 'from500', label: '500–1500', min: 50000, max: 150000 },
  { value: 'from1500', label: '1500–3000', min: 150000, max: 300000 },
  { value: 'from3000', label: '3000 以上', min: 300000, max: null },
]
const currencyOptions = [
  { value: '', label: '全部币种' },
  { value: 'CNY', label: '人民币' },
  { value: 'USD', label: '美元' },
  { value: 'EUR', label: '欧元' },
  { value: 'GBP', label: '英镑' },
  { value: 'JPY', label: '日元' },
]
const statusNames: Record<string, string> = {
  open: '征集中', matched: '已接单', completed: '已完成', cancelled: '已取消',
  pending: '待确认', accepted: '已接受', withdrawn: '已撤回', rejected: '未选中',
  declined: '未选中', escrowed: '进行中', in_progress: '进行中', delivered: '待验收',
  released: '已结算', disputed: '争议处理中', refunded: '已退款',
}
const budgetRanges: Record<string, { budget_min?: number; budget_max?: number }> = {
  below500: { budget_max: 50000 },
  from500: { budget_min: 50000, budget_max: 150000 },
  from1500: { budget_min: 150000, budget_max: 300000 },
  from3000: { budget_min: 300000 },
}

function formatMoney(cents: number | null, currency = 'CNY') {
  if (cents === null) return null
  return new Intl.NumberFormat('zh-CN', { style: 'currency', currency, minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(cents / 100)
}

function budgetLabel(item: Request) {
  const min = formatMoney(item.budget_min, item.currency)
  const max = formatMoney(item.budget_max, item.currency)
  if (min && max) return min === max ? min : `${min}–${max}`
  if (max) return `最高 ${max}`
  if (min) return `${min} 起`
  return '预算面议'
}

const deadlineDateFormat = new Intl.DateTimeFormat('zh-CN', { dateStyle: 'long', timeZone: 'UTC' })

function deadlineLabel(date?: string | null) {
  return date ? `${deadlineDateFormat.format(new Date(date))} 截止` : '交付时间可协商'
}

function dateLabel(value?: string | null) {
  if (!value) return ''
  return new Intl.DateTimeFormat('zh-CN', { dateStyle: 'medium' }).format(new Date(value))
}

function queryFor(filters: Filters) {
  const params: Record<string, string | number> = { sort: filters.sort }
  if (filters.category) params.category_group = filters.category
  if (filters.deadline === 'negotiable') params.negotiable = 1
  if (filters.deadline === 'week' || filters.deadline === 'month') params.deadline_days = filters.deadline === 'week' ? 7 : 30
  const budget = budgetRanges[filters.budget]
  if (budget?.budget_min !== undefined) params.budget_min = budget.budget_min
  if (budget?.budget_max !== undefined) params.budget_max = budget.budget_max
  if (filters.min !== '') params.budget_min = Math.round(Number(filters.min) * 100)
  if (filters.max !== '') params.budget_max = Math.round(Number(filters.max) * 100)
  if (params.budget_min !== undefined || params.budget_max !== undefined) params.listed_budget = 1
  const currency = filters.currency || (params.listed_budget || filters.sort === 'budget_high' ? 'CNY' : '')
  if (currency) params.currency = currency
  return params
}

function errorMessage(error: any, fallback: string) {
  const response = error?.response
  const body = response?.data
  const serverMessage = [...Object.values(body?.errors || {}).flat(), body?.message]
    .find((item): item is string => typeof item === 'string' && /[\u3400-\u9fff]/u.test(item))
  if (serverMessage) return serverMessage
  if (response?.status === 401) return '请先登录再继续。'
  if (response?.status === 403) return '你没有权限执行这项操作。'
  if (response?.status === 404) return '这条记录已下架或暂时无法查看。'
  if (response?.status === 409) return '委托状态已更新，请刷新后重试。'
  if (response?.status === 422) return '提交的信息有误，请检查后重试。'
  if (response?.status === 429) return '操作太频繁，请稍后再试。'
  return fallback
}

function Status({ status }: { status: string }) {
  const tone = ['completed', 'accepted', 'released'].includes(status) ? 'success'
    : ['pending', 'delivered'].includes(status) ? 'warning'
      : status === 'disputed' ? 'danger'
        : ['open', 'matched', 'escrowed', 'in_progress'].includes(status) ? 'accent' : 'neutral'
  return <span className={`react-commission-status is-${tone}`}>{statusNames[status] || '状态未知'}</span>
}

function CommissionDeadlineField({ value, min, onChange }: { value: string; min?: string; onChange: (value: string) => void }) {
  const labelId = useId()
  const valueId = useId()
  const [draft, setDraft] = useState<string | null>(null)
  const beforeToday = Boolean(draft && min && draft < min)

  return (
    <div className="react-commission-field">
      <span id={labelId} className="react-commission-field-label">交付期限</span>
      <GlassPopover onOpenChange={open => { if (open) setDraft(value || min || null) }}>
        <GlassPopoverTrigger type="button" disabled={!min} aria-labelledby={`${labelId} ${valueId}`} className="react-commission-deadline-trigger">
          <span id={valueId}>{value ? deadlineDateFormat.format(new Date(value)) : '未设置（可协商）'}</span>
        </GlassPopoverTrigger>
        <GlassPopoverContent over="edge" side="bottom" align="start">
          <GlassPopoverTitle>选择交付期限</GlassPopoverTitle>
          <GlassDateReel mode="date" locale="zh-CN" min={min} value={draft} onValueChange={setDraft}
            intro={false} aria-label="交付期限" className="react-commission-date-reel" />
          {beforeToday && <p className="react-commission-form-error" role="status">交付期限不能早于今天。</p>}
          <div className="react-commission-deadline-actions">
            <GlassPopoverClose type="button" onClick={() => onChange('')}>不设期限</GlassPopoverClose>
            <GlassPopoverClose type="button" variant="solid" className="ios-glass-primary" disabled={!draft || beforeToday} onClick={() => { if (draft && !beforeToday) onChange(draft) }}>
              确认日期
            </GlassPopoverClose>
          </div>
        </GlassPopoverContent>
      </GlassPopover>
    </div>
  )
}

export default function CommissionsPage({ routeName, uuid, publish, search: initialSearch, authCheck, userId, returnTo, requestGate, navigate, clearPublish }: Props) {
  const dashboardRoute = routeName === 'commissions_dashboard'
  const detailRoute = routeName === 'commissions_show'
  const [filters, setFilters] = useState<Filters>({ ...defaults })
  const [draftFilters, setDraftFilters] = useState<Filters>({ ...defaults })
  const [filterOpen, setFilterOpen] = useState(false)
  const [filterError, setFilterError] = useState('')
  const [searchOpen, setSearchOpen] = useState(false)
  const [requests, setRequests] = useState<Request[]>([])
  const [hasMore, setHasMore] = useState(false)
  const [dashboard, setDashboard] = useState<{ requests: Request[]; orders: Order[]; offers: Offer[] }>({ requests: [], orders: [], offers: [] })
  const [commission, setCommission] = useState<Request | null>(null)
  const [loading, setLoading] = useState(true)
  const [loadingMore, setLoadingMore] = useState(false)
  const [saving, setSaving] = useState(false)
  const [loadError, setLoadError] = useState(false)
  const [message, setMessage] = useState('')
  const [error, setError] = useState('')
  const [requestFormOpen, setRequestFormOpen] = useState(false)
  const [dashboardTab, setDashboardTab] = useState('requests')
  const [requestForm, setRequestForm] = useState({ title: '', brief: '', category: '', customCategory: '', deadline: '', budget_min: '', budget_max: '', reference_media: '' })
  const [publishingOptions, setPublishingOptions] = useState<PublishingOptions | null>(null)
  const [publishingOptionsError, setPublishingOptionsError] = useState(false)
  const [publishingOptionsAttempt, setPublishingOptionsAttempt] = useState(0)
  const [offerForm, setOfferForm] = useState({ price: '', message: '', delivery_days: '7' })
  const [search, setSearch] = useState(initialSearch || '')
  const generation = useRef(0)
  const pageRef = useRef(1)
  const loadingMoreRef = useRef(false)
  const requestTitle = useRef<HTMLInputElement | null>(null)

  const showRequestForm = requestFormOpen && !dashboardRoute && !detailRoute && authCheck
  const walletCurrency = publishingOptions?.wallet_currency
  const currency = publishingOptions?.currencies.find(item => item.alpha_3_code === walletCurrency)?.alpha_3_code ?? null
  const publishingCurrencies = (publishingOptions?.currencies ?? []).map(item => ({
    value: item.alpha_3_code,
    label: `${item.alpha_3_code} · ${item.name}`,
    disabled: item.alpha_3_code !== currency,
  }))
  const query = useMemo(() => queryFor(filters), [filters])
  const narrowedRequests = useMemo(() => {
    const normalized = search.trim().toLocaleLowerCase()
    if (!normalized) return requests
    return requests.filter(item => `${item.title} ${item.brief} ${item.category} ${item.client?.name || ''}`
      .toLocaleLowerCase().includes(normalized))
  }, [requests, search])
  const searchResults = useMemo(() => narrowedRequests.slice(0, 8), [narrowedRequests])
  const dashboardOrders = dashboard.orders.filter(item => dashboardTab === 'active'
    ? ['escrowed', 'disputed'].includes(item.status)
    : dashboardTab === 'acceptance'
      ? item.status === 'delivered'
      : dashboardTab === 'requests'
        ? ['released', 'refunded'].includes(item.status) && item.is_client
        : ['released', 'refunded'].includes(item.status) && !item.is_client)
  const dashboardTabCounts = {
    requests: dashboard.requests.length,
    offers: dashboard.offers.length,
    active: dashboard.orders.filter(item => ['escrowed', 'disputed'].includes(item.status)).length,
    acceptance: dashboard.orders.filter(item => item.status === 'delivered').length,
  }
  const requireAuth = () => {
    if (authCheck) return true
    requestGate(returnTo)
    return false
  }

  const load = useCallback(async (append = false, refresh = false) => {
    if (append && loadingMoreRef.current) return
    const loadId = ++generation.current
    if (append) loadingMoreRef.current = true
    else loadingMoreRef.current = false
    const onDashboard = dashboardRoute
    const detail = detailRoute ? uuid : null
    setLoading(!append && !refresh)
    setLoadingMore(append)
    setLoadError(false)
    setError('')
    try {
      const api = colibriAPI().commissions()
      const nextPage = append ? pageRef.current + 1 : 1
      const response = onDashboard ? await api.getFrom('dashboard')
        : detail ? await api.getFrom(detail)
          : await api.params({ ...query, page: nextPage }).getFrom('')
      if (loadId !== generation.current) return
      if (onDashboard) setDashboard(response.data.data)
      else if (detail) setCommission(response.data.data)
      else {
        setRequests(current => append ? [...current, ...response.data.data] : response.data.data)
        pageRef.current = nextPage
        setHasMore(Boolean(response.data.meta?.has_more))
      }
    } catch (requestError) {
      if (loadId !== generation.current) return
      setError(errorMessage(requestError, '委托信息加载失败，请稍后重试。'))
      setLoadError(true)
    } finally {
      if (loadId === generation.current) {
        setLoading(false)
        setLoadingMore(false)
      }
      if (append) loadingMoreRef.current = false
    }
  }, [dashboardRoute, detailRoute, query, uuid])

  useEffect(() => {
    setPublishingOptions(null)
    setPublishingOptionsError(false)
    if (!showRequestForm) return

    let current = true
    colibriAPI().commissions().getFrom('publishing-options').then(({ data }) => {
      if (current) setPublishingOptions(data.data)
    }).catch(() => {
      if (current) setPublishingOptionsError(true)
    })
    return () => { current = false }
  }, [showRequestForm, publishingOptionsAttempt, userId])

  useEffect(() => {
    setSearch(initialSearch || '')
    setSearchOpen(Boolean(initialSearch))
  }, [initialSearch])

  useEffect(() => {
    if (showRequestForm) requestTitle.current?.focus()
  }, [showRequestForm])

  useEffect(() => {
    if (!publish || dashboardRoute || detailRoute) return
    if (authCheck) setRequestFormOpen(true)
    else requestGate(returnTo)
    clearPublish()
  }, [authCheck, clearPublish, dashboardRoute, detailRoute, publish, requestGate, returnTo])

  useEffect(() => {
    setRequests([])
    setHasMore(false)
    pageRef.current = 1
    setCommission(null)
    setMessage('')
    setOfferForm({ price: '', message: '', delivery_days: '7' })
    setLoading(true)
    void load()
    return () => { generation.current += 1 }
  }, [load])

  const mutate = async (path: string, payload?: any, success = '', preserveData = false) => {
    if (!requireAuth() || saving) return null
    const currentPath = window.location.pathname
    setSaving(true)
    setError('')
    setLoadError(false)
    setMessage('')
    try {
      const api = colibriAPI().commissions()
      const response = await (payload ? api.with(payload) : api).sendTo(path)
      if (window.location.pathname !== currentPath) return null
      if (!preserveData) await load(false, true)
      if (success) setMessage(success)
      return response.data.data
    } catch (requestError) {
      if (window.location.pathname === currentPath) setError(errorMessage(requestError, '操作未完成，请稍后重试。'))
      return null
    } finally {
      setSaving(false)
    }
  }

  const createRequest = async (event: React.FormEvent) => {
    event.preventDefault()
    if (!currency || !publishingOptions) return
    if (requestForm.deadline && requestForm.deadline < publishingOptions.earliest_deadline) {
      setError('交付期限不能早于今天。')
      return
    }
    const category = requestForm.category === 'other' && requestForm.customCategory
      ? requestForm.customCategory
      : categories.find(option => option.value === requestForm.category)?.label
    const result = await mutate('', {
      title: requestForm.title.trim(),
      brief: requestForm.brief.trim(),
      category: requestForm.category ? category : null,
      currency,
      deadline: requestForm.deadline || null,
      budget_min: requestForm.budget_min === '' ? null : Math.round(Number(requestForm.budget_min) * 100),
      budget_max: requestForm.budget_max === '' ? null : Math.round(Number(requestForm.budget_max) * 100),
      reference_media: requestForm.reference_media.split('\n').map(link => link.trim()).filter(Boolean).slice(0, 8),
    }, '需求已发布，创作者现在可以报价。')
    if (result?.uuid) {
      setRequestFormOpen(false)
      navigate(`/commissions/${result.uuid}`)
    }
  }

  const submitOffer = async (event: React.FormEvent) => {
    event.preventDefault()
    if (!commission) return
    await mutate(`${commission.uuid}/offers`, {
      price_cents: Math.round(Number(offerForm.price) * 100),
      currency: commission.currency,
      message: offerForm.message.trim(),
      delivery_days: Number(offerForm.delivery_days),
    }, '报价已发送。')
  }

  const acceptOffer = async (offer: Offer) => {
    const result = await mutate(`offers/${offer.uuid}/accept`, undefined, '', true)
    if (!result) return
    const intent = result.payment_intent
    if (intent?.checkout_url) window.location.assign(intent.checkout_url)
    else {
      await load(false, true)
      setMessage(result.order ? '托管款已到账，创作者可以开始工作。' : '等待确认付款，稍后可刷新查看进度。')
    }
  }

  const action = async (path: string, payload: any, success: string) => {
    const result = await mutate(path, payload, success)
    if (result) return true
    return false
  }

  const withdrawOffer = (offer: Offer) => mutate(`offers/${offer.uuid}/withdraw`, null, '报价已撤回。')
  const refresh = async () => { await load(false, true) }

  const applyFilters = () => {
    if (draftFilters.min !== '' && draftFilters.max !== '' && Number(draftFilters.min) > Number(draftFilters.max)) {
      setFilterError('最高预算不能低于最低预算。')
      return
    }
    setFilters({ ...draftFilters })
    setFilterError('')
    setFilterOpen(false)
  }

  const currentFiltersCount = Number(Boolean(query.listed_budget)) + Number(Boolean(filters.deadline))
    + Number(filters.sort !== 'latest') + Number(Boolean(filters.currency))
  return (
    <main className="react-commissions-page">
      <header className="react-commissions-header">
        <div>
          {(detailRoute || dashboardRoute) && <button className="react-commissions-back" type="button" onClick={() => navigate('/commissions')}>返回委托市场</button>}
          <h1>{dashboardRoute ? '委托工作台' : detailRoute ? commission?.title || '委托详情' : '委托市场'}</h1>
          {!detailRoute && <p>{dashboardRoute ? '管理需求、报价与交付。' : '发布创作需求，或挑一份擅长的委托。'}</p>}
        </div>
        {!detailRoute && (
          <div className="react-commissions-header-actions">
            {!dashboardRoute && authCheck && <GlassButton size="md" material="tinted" onClick={() => navigate('/commissions/dashboard')}>我的工作台</GlassButton>}
            <GlassButton size="md" material="tinted" className="react-commissions-primary" onClick={() => {
              if (!requireAuth()) return
              if (dashboardRoute) navigate('/commissions?publish=1')
              else setRequestFormOpen(value => !value)
            }}>
              {requestFormOpen ? '收起表单' : '发布需求'}
            </GlassButton>
          </div>
        )}
      </header>

      {error && <div className="react-commissions-feedback is-error" role="alert"><span>{error}</span>{loadError && <button type="button" onClick={() => void load()}>重试</button>}</div>}
      {message && <p className="react-commissions-feedback is-success" role="status">{message}</p>}

      {showRequestForm && (
        <form className="react-commission-card react-commission-form" onSubmit={createRequest}>
          <h2>填写委托需求</h2>
          <label>需求标题<input ref={requestTitle} value={requestForm.title} required minLength={5} maxLength={180} placeholder="用一句话描述你想做什么" onChange={event => setRequestForm({ ...requestForm, title: event.target.value })} /></label>
          <label>需求说明<textarea value={requestForm.brief} required minLength={20} maxLength={10000} rows={5} placeholder="说明作品用途、风格与交付要求" onChange={event => setRequestForm({ ...requestForm, brief: event.target.value })} /></label>
          <div className="react-commission-fields">
            <div className="react-commission-field react-commission-category-field">
              <GlassSelect label="委托类型" value={requestForm.category || null} placeholder="请选择" options={categories.filter(item => item.value)}
                onValueChange={value => setRequestForm(current => ({ ...current, category: value || '' }))} className="react-commission-glass-select w-full" />
            </div>
            {requestForm.category === 'other' && <label className="react-commission-category-field">补充类型<input maxLength={100} value={requestForm.customCategory} onChange={event => setRequestForm({ ...requestForm, customCategory: event.target.value })} /></label>}
            <CommissionDeadlineField value={requestForm.deadline} min={publishingOptions?.earliest_deadline}
              onChange={value => setRequestForm(current => ({ ...current, deadline: value }))} />
            <div className="react-commission-field">
              <GlassSelect
                label="币种"
                value={currency}
                options={publishingCurrencies}
                disabled={publishingCurrencies.length === 0}
                placeholder={publishingOptionsError ? '币种加载失败' : publishingOptions ? '暂无可选币种' : '正在加载币种…'}
                className="react-commission-glass-select w-full"
              />
              {publishingOptionsError && <p className="react-commission-form-error" role="alert">
                无法加载发布设置。 <button type="button" className="react-commission-link" onClick={() => setPublishingOptionsAttempt(attempt => attempt + 1)}>重试</button>
              </p>}
              {publishingOptions && <p className="react-commission-currency-hint">
                {currency ? '仅可使用与钱包相同的币种结算。' : '你的钱包没有可用于委托结算的币种。'}
              </p>}
            </div>
            <label>最低预算<input type="number" min="0" step=".01" value={requestForm.budget_min} onChange={event => setRequestForm({ ...requestForm, budget_min: event.target.value })} /></label>
            <label>最高预算<input type="number" min=".01" step=".01" value={requestForm.budget_max} onChange={event => setRequestForm({ ...requestForm, budget_max: event.target.value })} /></label>
          </div>
          <label>参考链接（每行一个，最多 8 个）<textarea rows={2} value={requestForm.reference_media} onChange={event => setRequestForm({ ...requestForm, reference_media: event.target.value })} /></label>
          <GlassButton type="submit" size="md" material="tinted" disabled={saving || !currency} className="react-commissions-primary">{saving ? '发布中…' : '发布需求'}</GlassButton>
        </form>
      )}

      {!dashboardRoute && !detailRoute && (
        <div className="react-commissions-filters">
          <div className="react-commission-search-wrap">
            <GlassInput value={search} onValueChange={value => { setSearch(value); setSearchOpen(Boolean(value.trim())) }} placeholder="搜索委托" aria-label="搜索委托"
              start={<CommissionIcon name="search" />} clearable clearLabel="清除搜索" size="lg" material="tinted" className="react-commission-search w-full" />
            {searchOpen && search.trim() && (
              <div className="react-commission-search-results" role="listbox" aria-label="已加载的委托">
                {searchResults.map(item => (
                  <button key={item.uuid} type="button" role="option" onClick={() => { setSearchOpen(false); navigate(`/commissions/${item.uuid}`) }}>
                    <strong>{item.title}</strong><small>{categories.find(category => category.value === item.category_group)?.label || '其他'} · {budgetLabel(item)}</small>
                  </button>
                ))}
                {!narrowedRequests.length && <p>已加载的委托中暂无匹配结果</p>}
              </div>
            )}
          </div>
          <div className="react-commission-filter-row">
            <GlassPopover open={filterOpen} onOpenChange={open => {
              setFilterOpen(open)
              if (open) { setDraftFilters({ ...filters }); setFilterError('') }
            }}>
              <GlassPopoverTrigger className="react-commission-filter-trigger">
                <CommissionIcon name="filter" /><span>高级筛选</span>{currentFiltersCount > 0 && <small>{currentFiltersCount}</small>}
              </GlassPopoverTrigger>
              <GlassPopoverContent over="edge" side="bottom" align="end" className="react-commission-filter-popover">
                <GlassPopoverTitle>高级筛选</GlassPopoverTitle>
                <GlassPopoverDescription>按预算、期限、币种和排序收窄需求。</GlassPopoverDescription>
                <div className="react-commission-filter-grid">
                  <label>交付期限<GlassSelect label="交付期限" value={draftFilters.deadline || null} placeholder="不限" options={[{ value: '', label: '不限' }, { value: 'week', label: '7 天内' }, { value: 'month', label: '30 天内' }, { value: 'negotiable', label: '可协商' }]} onValueChange={value => setDraftFilters(current => ({ ...current, deadline: value || '' }))} className="react-commission-glass-select w-full" /></label>
                  <label>排序<GlassSelect label="排序" value={draftFilters.sort} options={[{ value: 'latest', label: '最新' }, { value: 'budget_high', label: '预算最高' }, { value: 'deadline', label: '即将截止' }]} onValueChange={value => setDraftFilters(current => ({ ...current, sort: value || 'latest' }))} className="react-commission-glass-select w-full" /></label>
                  <label>预算范围<GlassSelect label="预算范围" value={draftFilters.budget || null} placeholder="不限" options={budgets} onValueChange={value => setDraftFilters(current => ({ ...current, budget: value || '', min: '', max: '' }))} className="react-commission-glass-select w-full" /></label>
                  <label>币种<GlassSelect label="币种" value={draftFilters.currency || null} placeholder="全部币种" options={currencyOptions} onValueChange={value => setDraftFilters(current => ({ ...current, currency: value || '' }))} className="react-commission-glass-select w-full" /></label>
                  <label>最低预算<input type="number" min="0" step=".01" value={draftFilters.min} onChange={event => setDraftFilters({ ...draftFilters, min: event.target.value, budget: '' })} /></label>
                  <label>最高预算<input type="number" min="0" step=".01" value={draftFilters.max} onChange={event => setDraftFilters({ ...draftFilters, max: event.target.value, budget: '' })} /></label>
                </div>
                {filterError && <p className="react-commission-form-error" role="alert">{filterError}</p>}
                <div className="react-commission-filter-actions">
                  <button type="button" onClick={() => setDraftFilters({ ...defaults, category: draftFilters.category })}>重置</button>
                  <GlassButton type="button" size="md" material="tinted" className="react-commissions-primary" onClick={applyFilters}>应用筛选</GlassButton>
                </div>
              </GlassPopoverContent>
            </GlassPopover>
            <GlassTabs aria-label="委托类型" value={filters.category} onValueChange={category => setFilters(current => ({ ...current, category }))}
              options={categories} size="md" className="react-commission-category-tabs" />
          </div>
        </div>
      )}

      {loading ? <div className="react-commission-grid" role="status" aria-label="正在加载委托">{[1, 2, 3, 4].map(item => <div key={item} className="react-commission-skeleton" />)}</div>
        : dashboardRoute ? <DashboardView {...{ dashboard, dashboardTab, setDashboardTab, dashboardTabCounts, dashboardOrders, saving, mutate, acceptOffer, withdrawOffer, action, navigate }} />
          : detailRoute && commission ? <CommissionDetailView {...{ commission, offerForm, setOfferForm, saving, authCheck, userId, requireAuth, submitOffer, acceptOffer, mutate, withdrawOffer, action, navigate, refresh }} />
            : !detailRoute ? <RequestList requests={narrowedRequests} search={search} hasMore={hasMore} loadingMore={loadingMore} onMore={() => void load(true)} navigate={navigate} />
              : !loading && <div className="react-commissions-feedback" role="status">委托需求不可用。</div>}
    </main>
  )
}

function CommissionIcon({ name }: { name: 'search' | 'filter' }) {
  return <svg className="react-commission-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
    {name === 'search' ? <><circle cx="10.8" cy="10.8" r="6.8" /><path d="m16 16 5 5" /></> : <><path d="M4 6h16M7 12h10M10 18h4" /><circle cx="8" cy="6" r="1" /><circle cx="15" cy="12" r="1" /><circle cx="12" cy="18" r="1" /></>}
  </svg>
}

function RequestList({ requests, search, hasMore, loadingMore, onMore, navigate }: any) {
  if (!requests.length) return <div className="react-commissions-empty"><strong>暂时没有符合条件的需求</strong><p>{search ? '试试其它关键词。' : '调整筛选条件，也可以发布自己的需求。'}</p></div>
  return <>
    <section className="react-commission-grid" aria-label="委托需求列表" aria-busy={loadingMore}>
      {requests.map((item: Request) => <article key={item.uuid} className="react-commission-card react-commission-market-card">
        <div className="react-commission-card-head"><span>{categories.find(category => category.value === item.category_group)?.label || '其他'}</span><Status status={item.status} /></div>
        <button type="button" className="react-commission-title" onClick={() => navigate(`/commissions/${item.uuid}`)}>{item.title}</button>
        <p className="react-commission-budget">{budgetLabel(item)}</p>
        <p className="react-commission-caption">{deadlineLabel(item.deadline)}</p>
        <p className="react-commission-brief">{item.brief}</p>
        <p className="react-commission-caption">{item.client?.name} · {item.offers_count} 份报价 · {dateLabel(item.created_at)}</p>
      </article>)}
    </section>
    {hasMore && <div className="react-commission-more"><GlassButton size="md" material="tinted" disabled={loadingMore} onClick={onMore}>{loadingMore ? '加载中…' : '加载更多'}</GlassButton></div>}
  </>
}

function DashboardView({ dashboard, dashboardTab, setDashboardTab, dashboardTabCounts, dashboardOrders, saving, mutate, acceptOffer, withdrawOffer, action, navigate }: any) {
  const tabOptions = [
    ['requests', '我的需求'], ['offers', '接单'], ['active', '进行中'], ['acceptance', '待验收'],
  ].map(([value, label]) => ({ value, label: `${label} (${dashboardTabCounts[value]})`, 'aria-label': `${label}，${dashboardTabCounts[value]} 条` }))
  return <section className="react-commission-stack" aria-label="委托工作台">
    <GlassTabs aria-label="工作台分段" value={dashboardTab} onValueChange={setDashboardTab} options={tabOptions} size="md" className="react-commission-dashboard-tabs" />
    {dashboardTab === 'requests' && dashboard.requests.map((item: Request) => <article key={item.uuid} className="react-commission-card">
      <div className="react-commission-card-head"><div><button className="react-commission-title" onClick={() => navigate(`/commissions/${item.uuid}`)}>{item.title}</button><p className="react-commission-caption">{budgetLabel(item)} · {item.offers_count} 份报价</p></div><Status status={item.status} /></div>
      {item.offers?.map(offer => <OfferRow key={offer.uuid} offer={offer} showAccept={item.status === 'open'} busy={saving} navigate={navigate} onAccept={() => acceptOffer(offer)} />)}
      {item.status === 'open' && <GlassButton size="sm" material="tinted" disabled={saving} onClick={() => mutate(`${item.uuid}/cancel`, null, '需求已取消。')}>取消需求</GlassButton>}
    </article>)}
    {dashboardTab === 'offers' && dashboard.offers.map((offer: Offer) => <article key={offer.uuid} className="react-commission-card react-commission-card-head">
      <div><button className="react-commission-title" onClick={() => navigate(`/commissions/${offer.request?.uuid}`)}>{offer.request?.title}</button><p className="react-commission-caption">{formatMoney(offer.price_cents, offer.currency)} · 预计 {offer.delivery_days} 天交付</p></div>
      <Status status={offer.status} />
      {offer.status === 'pending' && <GlassButton size="sm" material="tinted" disabled={saving} onClick={() => withdrawOffer(offer)}>撤回报价</GlassButton>}
    </article>)}
    {dashboardOrders.map((order: Order) => <OrderCard key={order.uuid} order={order} busy={saving} onAction={action} navigate={navigate} />)}
    {dashboardTabCounts[dashboardTab] === 0 && <div className="react-commissions-empty"><strong>{({ requests: '你还没有发布需求', offers: '你还没有提交报价', active: '暂无进行中的委托', acceptance: '暂无待验收的委托' } as Record<string, string>)[dashboardTab]}</strong>{dashboardTab === 'offers' && <GlassButton size="md" material="tinted" onClick={() => navigate('/commissions')}>浏览需求</GlassButton>}</div>}
  </section>
}

function CommissionDetailView({ commission, offerForm, setOfferForm, saving, authCheck, userId, requireAuth, submitOffer, acceptOffer, mutate, withdrawOffer, action, navigate }: any) {
  const myOffer = commission.offers?.find((offer: Offer) => String(offer.creator?.id) === String(userId))
  return <div className="react-commission-stack">
    <article className="react-commission-card react-commission-stack-tight">
      <div className="react-commission-card-head"><div><p className="react-commission-budget">{budgetLabel(commission)}</p><p className="react-commission-caption">{deadlineLabel(commission.deadline)}</p><p className="react-commission-caption">{categories.find(category => category.value === commission.category_group)?.label || '其他'} · {commission.offers_count} 份报价 · {commission.client?.name}</p></div><Status status={commission.status} /></div>
      <p className="react-commission-brief is-detail">{commission.brief}</p>
      {!!commission.reference_media?.length && <div className="react-commission-reference">{commission.reference_media.map((url: string, index: number) => <a key={url} href={url} target="_blank" rel="noopener noreferrer">参考链接 {index + 1}</a>)}</div>}
    </article>
    <section className="react-commission-card react-commission-stack">
      <h2>{commission.is_owner ? '收到的报价' : '委托报价'}</h2>
      <p className="react-commission-caption">接受报价后，委托方需先支付托管款。创作者交付后，委托方有 7 天验收，确认验收后结算。到期未验收且无争议时，系统自动结算。</p>
      {commission.is_owner && commission.offers?.map((offer: Offer) => <OfferRow key={offer.uuid} offer={offer} showAccept={commission.status === 'open'} busy={saving} navigate={navigate} onAccept={() => acceptOffer(offer)} />)}
      {commission.is_owner && !commission.offers?.length && <p className="react-commission-caption">还没有收到报价。</p>}
      {myOffer && <><div className="react-commission-card-head"><span>我的报价 · {formatMoney(myOffer.price_cents, myOffer.currency)} · {myOffer.delivery_days} 天交付</span><Status status={myOffer.status} /></div>{myOffer.status === 'pending' && commission.status === 'open' && <GlassButton size="md" material="tinted" disabled={saving} onClick={() => withdrawOffer(myOffer)}>撤回报价</GlassButton>}</>}
      {!myOffer && commission.status === 'open' && !commission.is_owner && authCheck && <form className="react-commission-form" onSubmit={submitOffer}>
        <div className="react-commission-fields">
          <label>报价金额（{commission.currency}）<input type="number" min=".01" step=".01" required value={offerForm.price} onChange={event => setOfferForm({ ...offerForm, price: event.target.value })} /></label>
          <label>预计交付天数<input type="number" min="1" max="365" required value={offerForm.delivery_days} onChange={event => setOfferForm({ ...offerForm, delivery_days: event.target.value })} /></label>
        </div>
        <label>方案说明<textarea required minLength={10} maxLength={5000} rows={3} value={offerForm.message} onChange={event => setOfferForm({ ...offerForm, message: event.target.value })} /></label>
        <GlassButton type="submit" size="md" material="tinted" disabled={saving} className="react-commissions-primary">发送报价</GlassButton>
      </form>}
      {commission.status === 'open' && !authCheck && <GlassButton size="md" material="tinted" onClick={requireAuth}>登录后报价</GlassButton>}
    </section>
    {commission.order && <OrderCard order={commission.order} busy={saving} onAction={action} navigate={navigate} />}
  </div>
}

function OfferRow({ offer, showAccept, busy, onAccept, navigate }: { offer: Offer; showAccept: boolean; busy: boolean; onAccept: () => void; navigate: (path: string) => void }) {
  return <article className="react-commission-offer">
    <div><button className="react-commission-link" onClick={() => offer.creator && navigate(`/@${offer.creator.username}`)}>{offer.creator?.name || '创作者'}</button><p className="react-commission-caption">预计 {offer.delivery_days} 天交付</p><p className="react-commission-message">{offer.message}</p></div>
    <div className="react-commission-offer-actions"><strong>{formatMoney(offer.price_cents, offer.currency)}</strong><Status status={offer.status} />{showAccept && offer.status === 'pending' && <GlassButton size="sm" material="tinted" disabled={busy} className="react-commissions-primary" onClick={onAccept}>接受报价并托管</GlassButton>}</div>
  </article>
}

function OrderCard({ order, busy, onAction, navigate }: { order: Order; busy: boolean; onAction: (path: string, payload: any, message: string) => Promise<boolean>; navigate: (path: string) => void }) {
  const [message, setMessage] = useState('')
  const [files, setFiles] = useState('')
  const [uploads, setUploads] = useState<File[]>([])
  const [reason, setReason] = useState('')
  const [rating, setRating] = useState('5')
  const [review, setReview] = useState('')
  const canDispute = ['escrowed', 'delivered'].includes(order.status)
  const submitDelivery = async (event: React.FormEvent) => {
    event.preventDefault()
    const body = new FormData()
    body.append('message', message.trim())
    files.split('\n').map(item => item.trim()).filter(Boolean).slice(0, 12).forEach(item => body.append('files[]', item))
    uploads.slice(0, 8).forEach(file => body.append('uploads[]', file))
    if (await onAction(`orders/${order.uuid}/deliveries`, body, '已提交交付，委托方有 7 天时间验收。')) { setMessage(''); setFiles(''); setUploads([]) }
  }
  return <article className="react-commission-card react-commission-order">
    <div className="react-commission-card-head"><div><button className="react-commission-title" onClick={() => navigate(`/commissions/${order.request.uuid}`)}>{order.request.title}</button><p className="react-commission-caption">{order.is_client ? '我是委托方' : '我是接单方'} · {formatMoney(order.amount_cents, order.request.currency)}</p></div><Status status={order.status} /></div>
    <ol className="react-commission-timeline"><li className="is-complete"><strong>托管到账</strong><time>{dateLabel(order.created_at)}</time></li><li className={order.delivered_at ? 'is-complete' : ''}><strong>提交交付</strong><time>{dateLabel(order.delivered_at)}</time></li><li className={order.accepted_at ? 'is-complete' : ''}><strong>{order.status === 'refunded' ? '退款完成' : '验收结算'}</strong><time>{dateLabel(order.accepted_at)}</time></li></ol>
    {order.auto_release_at && order.status === 'delivered' && <p className="react-commission-caption">未发起争议时，托管款将于 {dateLabel(order.auto_release_at)} 自动结算。</p>}
    {order.deliveries?.map((delivery, index) => <div className="react-commission-delivery" key={`${delivery.created_at}-${index}`}><time>{dateLabel(delivery.created_at)}</time><p>{delivery.message}</p>{delivery.files.map((url, fileIndex) => <a key={url} href={url} target="_blank" rel="noopener noreferrer">查看交付文件 {fileIndex + 1}</a>)}</div>)}
    {!order.is_client && canDispute && <form className="react-commission-form" onSubmit={submitDelivery}><label>交付说明<textarea required minLength={5} maxLength={5000} rows={2} value={message} onChange={event => setMessage(event.target.value)} /></label><label>交付链接（每行一个，最多 12 个）<textarea rows={2} value={files} onChange={event => setFiles(event.target.value.split('\n').slice(0, 12).join('\n'))} /></label><label>上传交付文件（最多 8 个）<input type="file" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,.zip" onChange={event => setUploads(Array.from(event.target.files || []).slice(0, 8))} /></label><GlassButton type="submit" size="md" material="tinted" disabled={busy}>提交交付</GlassButton></form>}
    {order.is_client && order.status === 'delivered' && <GlassButton size="md" material="tinted" disabled={busy} className="react-commissions-primary" onClick={() => onAction(`orders/${order.uuid}/accept`, null, '已验收，托管款已结算。')}>确认验收并结算</GlassButton>}
    {canDispute && <details className="react-commission-dispute"><summary>申请争议处理</summary><form className="react-commission-form" onSubmit={event => { event.preventDefault(); void onAction(`orders/${order.uuid}/disputes`, { reason: reason.trim() }, '争议已提交，处理期间托管款将暂停结算。') }}><label>说明原因（至少 10 个字）<textarea required minLength={10} maxLength={5000} rows={2} value={reason} onChange={event => setReason(event.target.value)} /></label><GlassButton type="submit" size="md" material="tinted" disabled={busy}>提交争议</GlassButton></form></details>}
    {order.is_client && order.status === 'released' && !order.review && <form className="react-commission-form" onSubmit={event => { event.preventDefault(); void onAction(`orders/${order.uuid}/reviews`, { rating: Number(rating), comment: review.trim() }, '评价已发布。') }}><label>评分<GlassSelect label="评分" value={rating} options={[5, 4, 3, 2, 1].map(item => ({ value: String(item), label: `${item} 星` }))} onValueChange={value => setRating(value || '5')} className="react-commission-glass-select w-full" /></label><label>评价<textarea required minLength={3} maxLength={3000} rows={2} value={review} onChange={event => setReview(event.target.value)} /></label><GlassButton type="submit" size="md" material="tinted" disabled={busy}>发表评价</GlassButton></form>}
    {order.review && <div className="react-commission-delivery"><strong>评价 · {order.review.rating} 星</strong><p>{order.review.comment}</p></div>}
  </article>
}
