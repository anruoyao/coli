import { AxiosAuth } from '@/kernel/services/axios/index.js'

export type ProductPrice = {
  raw?: number | string
  formatted: string
}

export type Seller = {
  id: number | string
  name: string
  username: string
  avatar_url?: string
  caption?: string
  verified?: boolean
  is_store?: boolean
}

export type MarketplaceProduct = {
  id: number | string
  hash_id: string
  title: string
  description?: string | null
  category_name?: string
  preview_image_url?: string | null
  sale_price?: ProductPrice | null
  price?: ProductPrice | null
  stock_quantity?: number | string | null
  condition?: string
  address?: string | null
  currency?: { symbol?: string }
  views_count?: { raw?: number | string; formatted: string | number }
  contacts_count?: { raw?: number | string; formatted: string | number }
  reviews_count?: { raw?: number | string; formatted: string | number }
  bookmarks_count?: { raw?: number | string; formatted: string | number }
  discount?: number | string | null
  date?: { timestamp?: number; iso?: string; time_ago?: string }
  meta?: { is_owner?: boolean; activity?: { bookmarked?: boolean } }
  relations?: {
    merchant?: Seller | null
    media?: { id: number | string; source_url?: string | null; thumbnail_url?: string | null }[]
  }
}

export type Product = MarketplaceProduct

export async function getProduct(hash: string, signal: AbortSignal) {
  const response = await AxiosAuth.get<{ data: Product }>(`marketplace/products/${encodeURIComponent(hash)}`, { signal })
  return response.data.data ?? null
}

export async function getSavedProducts(signal: AbortSignal) {
  const response = await AxiosAuth.post<{ data: Product[] }>('bookmarks/bookmarks', { type: 'products' }, { signal })
  return response.data.data ?? []
}

export async function toggleProductBookmark(id: number | string, signal: AbortSignal) {
  const response = await AxiosAuth.post<{ data: { bookmarked: boolean } }>('marketplace/bookmarks/add', { id }, { signal })
  return response.data.data.bookmarked
}
