import { AxiosAuth } from '@/kernel/services/axios/index.js'

type Id = string | number

export const visibilities = ['public', 'unlisted', 'private', 'paid', 'members_only'] as const
type Visibility = typeof visibilities[number]

export type CollectionMedia = {
  type?: string
  source_url?: string | null
  thumbnail_url?: string | null
}

export type CollectionPost = {
  id: Id
  hash_id: string
  title?: string | null
  content?: string | null
  position: number
  sequence?: number
  date?: { iso?: string }
  relations?: { media?: CollectionMedia[] }
}

export type Collection = {
  id: Id
  slug: string
  title: string
  description?: string | null
  visibility: Visibility
  owner?: { id: Id; username: string; name: string; avatar_url?: string } | null
  cover?: CollectionMedia | null
  published_at?: string | null
  posts_count: number
  followers_count: number
  is_following: boolean
  posts?: CollectionPost[]
}

export type CollectionEdit = Pick<Collection, 'title' | 'description' | 'visibility'>
type Pagination = { current_page: number; per_page: number; has_more: boolean }
export type CollectionPage<T> = { data: T; meta: Pagination }
type ReaderEntry = { post: CollectionPost; number: number; total: number; previous: string | null; next: string | null }

const base = 'v1/collections'
const collectionPath = (slug: string) => `${base}/${encodeURIComponent(slug)}`

export async function listCollections(username: string | undefined, page: number, perPage: number, signal: AbortSignal) {
  const url = username ? `v1/users/${encodeURIComponent(username)}/collections` : `${base}/feed`
  const response = await AxiosAuth.get<CollectionPage<Collection[]>>(url, { params: { page, per_page: perPage }, signal })
  return response.data
}

export async function getCollection(slug: string, page: number, perPage: number, signal: AbortSignal) {
  const response = await AxiosAuth.get<CollectionPage<Collection>>(collectionPath(slug), { params: { page, per_page: perPage }, signal })
  return response.data
}

export async function getCollectionEntry(slug: string, hash: string, signal: AbortSignal): Promise<ReaderEntry> {
  const response = await AxiosAuth.get<{ data: Omit<ReaderEntry, 'post'> & { post: Omit<CollectionPost, 'position'>; position: number } }>(
    `${collectionPath(slug)}/reader/${encodeURIComponent(hash)}`, { signal },
  )
  const { post, position, number, total, previous, next } = response.data.data
  return { post: { ...post, position }, number, total, previous, next }
}

export async function changeFollowing(collection: Collection, signal: AbortSignal) {
  const url = `${collectionPath(collection.slug)}/follow`
  if (collection.is_following) {
    const response = await AxiosAuth.delete<{ data: Pick<Collection, 'followers_count' | 'is_following'> }>(url, { signal })
    return response.data.data
  }
  const response = await AxiosAuth.post<{ data: Collection }>(url, undefined, { signal })
  return response.data.data
}

export async function saveCollection(slug: string, payload: CollectionEdit, signal: AbortSignal) {
  const response = await AxiosAuth.patch<{ data: Collection }>(collectionPath(slug), payload, { signal })
  return response.data.data
}

export function appendUnique<T extends { id: Id }>(current: T[], next: T[]) {
  const seen = new Set(current.map(item => item.id))
  return current.concat(next.filter(item => {
    if (seen.has(item.id)) return false
    seen.add(item.id)
    return true
  }))
}
