import { colibriEventBus } from '@/kernel/events/bus/index.js'
import type { EventLabels } from './utility-types'

type EventChannel = {
  listen: (event: string, callback: () => void) => EventChannel
  stopListening: (event: string, callback: () => void) => void
}

export type UtilityWindow = Window & {
  __t?: (key: string) => string
  HIDE_AUTHOR_ATTRIBUTION?: boolean
  BackendEmbeds?: {
    locale?: string
    events?: Record<string, string>
    events_timezone?: string
  }
  ColibriBRD?: {
    channel: (name: string) => EventChannel
    leaveChannel: (name: string) => void
  }
}

export const utilityWindow = window as UtilityWindow

export function translate(key: string, fallback: string) {
  const translated = utilityWindow.__t?.(key)
  return translated && translated !== key ? translated : fallback
}

export function eventLabels(): EventLabels {
  return {
    heading: 'Events',
    list: 'List',
    calendar: 'Calendar',
    type: 'Type',
    all: translate('pages.search_all', 'All'),
    online: 'Online',
    offline: 'In person',
    hybrid: 'Hybrid',
    featured: 'Featured',
    empty_events: 'No events',
    empty_contests: 'No contests',
    empty_entries: 'No entries yet',
    empty_posts: 'No eligible posts',
    empty_day: 'No scheduled items',
    load_error: 'Could not load this content.',
    action_error: 'Could not save this change.',
    retry: 'Retry',
    more: 'Load more',
    start: 'Starts',
    end: 'Ends',
    deadline: 'Entry deadline',
    location: 'Location',
    contests: 'Contests',
    register: 'Register',
    rules: 'Rules',
    entries: 'Entries',
    ranking: 'Leaderboard',
    judge: 'Judge panel',
    live: 'Provisional results',
    locked: 'Final results',
    judge_weight: 'Judge share (%)',
    rank: 'Rank',
    title: 'Title',
    judge_score: 'Judge score',
    votes: 'Votes',
    combined: 'Combined score',
    no_cover: 'No cover image',
    sign_in: 'Sign in to participate',
    own_entries: 'My entries',
    submit: 'Submit entry',
    withdraw: 'Withdraw',
    withdraw_confirm: 'Withdraw this entry?',
    choose_post: 'Choose a published post',
    post: 'Post',
    score: 'Score',
    comment: 'Comment',
    save: 'Save',
    saved_score: 'Score saved.',
    scores_closed: 'Judging is closed.',
    vote: 'Vote',
    unvote: 'Undo vote',
    previous_month: 'Previous month',
    next_month: 'Next month',
    draft: 'Draft',
    published: 'Published',
    archived: 'Archived',
    submission: 'Submissions',
    voting: 'Voting',
    judging: 'Judging',
    completed: 'Completed',
    pending: 'Pending review',
    approved: 'Approved',
    rejected: 'Rejected',
    disqualified: 'Disqualified',
    ...utilityWindow.BackendEmbeds?.events,
    loading: translate('labels.loading', 'Loading…'),
    cancel: translate('labels.cancel', 'Cancel'),
    refresh: commonLabel('refresh'),
  }
}

const commonTranslations = {
  en: { back: 'Back', refresh: 'Refresh', close: 'Close' },
  zh: { back: '返回', refresh: '刷新', close: '关闭' },
  ja: { back: '戻る', refresh: '更新', close: '閉じる' },
}

export function commonLabel(key: keyof typeof commonTranslations.en) {
  const language = utilityWindow.BackendEmbeds?.locale?.split('-')[0] || 'en'
  const labels = commonTranslations[language as keyof typeof commonTranslations] || commonTranslations.en
  return translate(`labels.${key}`, labels[key])
}

export function eventTimeZone() {
  return utilityWindow.BackendEmbeds?.events_timezone || 'UTC'
}

export function dateLabel(value: string | null | undefined, locale: string) {
  if (!value) return ''
  try {
    return new Intl.DateTimeFormat(locale, {
      dateStyle: 'medium',
      timeStyle: 'short',
      timeZone: eventTimeZone(),
    }).format(new Date(value))
  } catch {
    return value
  }
}

export function monthKey(date: Date) {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`
}

export function dayKey(month: string, day: number) {
  return `${month}-${String(day).padStart(2, '0')}`
}

export function requestSignIn() {
  colibriEventBus.emit('auth-gate:request', {
    returnTo: window.location.pathname + window.location.search + window.location.hash,
  })
}
