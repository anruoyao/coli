import type { RouteLocationRaw } from 'vue-router'

export type UtilityProps = {
  routeName: string
  params: Record<string, string>
  query: Record<string, string | string[] | null | undefined>
  locale: string
  navigate: (location: RouteLocationRaw) => void
  replace: (location: RouteLocationRaw) => void
  back: () => void
}

export type EventLabels = Record<string, string>

export type EventSummary = {
  slug: string
  title: string
  type: string
  location: string | null
  starts_at: string
  ends_at: string
  cover: string | null
  is_featured: boolean
}

export type ContestSummary = {
  slug: string
  title: string
  status: string
  starts_at: string
  cover: string | null
}

export type EventDetail = EventSummary & {
  description: string | null
  registration_url: string | null
  contests: ContestSummary[]
}

export type EventCalendarItem = {
  kind: 'event' | 'contest'
  slug: string
  title: string
  starts_on: string
  ends_on: string
  entry_deadline: string | null
}

export type OwnEntry = {
  id: number
  title: string
  status: string
}

export type Contest = {
  slug: string
  title: string
  brief: string | null
  rules: string | null
  cover: string | null
  status: string
  event: { title: string; slug: string }
  starts_at: string
  entry_deadline: string
  ends_at: string
  accepts_entries: boolean
  accepts_votes: boolean
  accepts_scores: boolean
  is_judge: boolean
  signed_in: boolean
  my_entries: OwnEntry[]
  max_entries_per_user: number
  judge_weight: number
}

export type ContestEntry = {
  id: number
  title: string
  post_hash: string
  author: string
  cover: string | null
  public_votes: number
  voted: boolean
}

export type ContestRanking = {
  id: number
  title: string
  rank: number | null
  judge_score: number | string
  public_votes: number
  combined_score: number | string
}

export type EligiblePost = {
  id: number
  label: string | null
  hash: string
}

export type JudgeEntry = {
  id: number
  title: string
  post_hash: string
  rating: { score: number | string; comment: string | null } | null
}

export type Analytics = {
  from: string
  to: string
  totals: { views: number; profile_views: number; posts_count: number; followers_delta: number }
  funnel: { label: string; value: number }[]
  follower_growth: { date: string; net_followers: number }[]
  heatmap: number[][]
  top_posts: { id: number; title: string; engagement: number; views: number }[]
  daily: {
    date: string
    views: number
    profile_views: number
    likes: number
    comments: number
    shares: number
    followers_delta: number
  }[]
}

export type EarningsTotals = { income_cents: number; subscription_cents: number; gift_cents: number }

export type Earnings = {
  currency: string
  month: EarningsTotals
  total: EarningsTotals
  pending_cents: number
  revenue_share: number
  recent_transactions: {
    uuid: string
    supporter: string | null
    label: string
    type: string
    created_at: string
    creator_amount_cents: number
    currency: string
  }[]
  top_supporters: { user: { id: number; username: string } | null; amount_cents: number }[]
}

export type CalendarItem = {
  id: number | string
  date: string
  kind: string
  content: string | null
  scheduled_at: string | null
  published_at: string | null
  draft_key: string | null
  can_edit: boolean
  can_cancel: boolean
  can_publish: boolean
}

export type ServerDraft = {
  key: string
  payload: Record<string, unknown>
  post_id: number | null
  conflict?: boolean
}

export type PaginatedResult<T> = {
  items: T[]
  more: boolean
  page: number
  loading: boolean
  refreshing: boolean
  error: string
}
