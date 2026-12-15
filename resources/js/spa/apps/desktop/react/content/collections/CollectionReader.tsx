import { useEffect, useRef } from 'react'
import { GlassButton } from '@glass/glass-button'
import type { CollectionPost } from './collectionsApi'
import { CollectionIcon, CollectionImage, CollectionLink, type CollectionUiProps } from './CollectionUi'

// CollectionPostResource escapes these characters. Decode once and render as React text, never as HTML.
const entities: Record<string, string> = { '&amp;': '&', '&lt;': '<', '&gt;': '>', '&quot;': '"', '&#039;': "'" }

function postText(post: CollectionPost) {
  return (post.content ?? '').replace(/&(?:amp|lt|gt|quot|#039);/g, entity => entities[entity])
}

function postTarget(hash: string) {
  return { name: 'publication_index' as const, params: { hash_id: hash } }
}

export function CollectionPosts({ ui, posts, mode, activeHash }: {
  ui: CollectionUiProps; posts: CollectionPost[]; mode: 'grid' | 'list'; activeHash: string
}) {
  return <div className={`rc-posts rc-posts--${mode}`}>
    {posts.map(post => {
      const text = postText(post)
      const title = post.title || text || ui.t('collection.untitled_post')
      const media = post.relations?.media?.[0]
      const mediaPreview = media?.type && media.type !== 'image' && media.type !== 'gif' ? { thumbnail_url: media.thumbnail_url } : media
      return <article className="rc-post" key={post.id} data-active={post.hash_id === activeHash || undefined}>
        <CollectionLink ui={ui} to={postTarget(post.hash_id)} aria-current={post.hash_id === activeHash ? 'true' : undefined}>
          <CollectionImage media={mediaPreview} className="rc-post-image" fallback={<CollectionIcon name="post" />} />
          <div className="rc-post-copy">
            <span className="rc-post-number">#{post.sequence ?? post.position + 1}</span>
            <h3>{title}</h3>
            {mode === 'list' && post.title && text && <p>{text}</p>}
            {post.date?.iso && <small>{post.date.iso}</small>}
          </div>
        </CollectionLink>
      </article>
    })}
  </div>
}

export default function CollectionReader({ ui, post, number, total, previous, next, forwardDisabled, close }: {
  ui: CollectionUiProps; post: CollectionPost; number: number; total: number
  previous?: () => void; next?: () => void; forwardDisabled: boolean; close: () => void
}) {
  const reader = useRef<HTMLElement>(null)
  const hash = post.hash_id
  const text = postText(post)
  const title = post.title || text || ui.t('collection.untitled_post')
  const media = post.relations?.media?.[0]
  const position = ui.t('collection.position', { current: number, total })

  useEffect(() => {
    if (!reader.current) return
    reader.current.scrollIntoView({
      block: 'start',
      behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
    })
  }, [hash])

  useEffect(() => {
    const onKey = (event: KeyboardEvent) => {
      if (event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return
      if (event.target instanceof Element && event.target.closest('input, select, textarea, [contenteditable], [role="radiogroup"], video, audio')) return
      if (event.key === 'ArrowLeft' && previous) { event.preventDefault(); previous() }
      if (event.key === 'ArrowRight' && next && !forwardDisabled) { event.preventDefault(); next() }
    }
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [previous, next, forwardDisabled])

  return <section className="rc-reader" aria-labelledby="rc-reader-title" ref={reader}>
    <header className="rc-reader-heading">
      <div>
        <p className="rc-section-label">{ui.t('collection.reading')}</p>
        <h3 id="rc-reader-title">{title}</h3>
      </div>
      <button className="rc-icon-button" type="button" onClick={close} aria-label={ui.t('collection.close_reader')}><CollectionIcon name="close" /></button>
    </header>
    <div className="rc-reader-progress">
      <p aria-live="polite">{position}</p>
      <progress aria-label={position} value={number} max={total} />
    </div>
    <div className="rc-reader-body">
      {media?.type === 'video' && media.source_url
        ? <video key={hash} controls preload="metadata" src={media.source_url} poster={media.thumbnail_url || undefined} aria-label={title} />
        : media?.type === 'audio' && media.source_url
          ? <audio key={hash} controls preload="metadata" src={media.source_url} aria-label={title} />
          : media && (!media.type || ['image', 'gif'].includes(media.type)) && <CollectionImage media={media} eager className="rc-reader-media" />}
      {text && <p>{text}</p>}
      <CollectionLink ui={ui} to={postTarget(hash)} className="rc-reader-link">{ui.t('collection.open_post')}</CollectionLink>
    </div>
    <footer className="rc-reader-actions">
      <GlassButton size="lg" material="tinted" className="rc-button" disabled={!previous} onClick={previous}>{ui.t('collection.previous')}</GlassButton>
      <GlassButton size="lg" material="tinted" className="rc-button rc-button--primary" disabled={!next || forwardDisabled} onClick={next}>{ui.t(forwardDisabled ? 'collection.loading' : 'collection.next')}</GlassButton>
    </footer>
  </section>
}
