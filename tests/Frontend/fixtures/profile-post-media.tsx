import { flushSync } from 'react-dom'
import { createRoot } from 'react-dom/client'
import ProfilePostCard, { type PostData, type PostLabels } from '../../../resources/js/spa/apps/desktop/react/content/profile/ProfilePostCard'
import '../../../resources/css/design/pages.css'
import '../../../resources/js/spa/apps/desktop/react/content/profile/profile.css'
import '../../../resources/js/spa/apps/desktop/react/home/home.css'

const preview = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2212%22 height=%228%22%3E%3Cpath fill=%22red%22 d=%22M0 0h12v8H0z%22/%3E%3C/svg%3E'
const labels: PostLabels = {
  postActions: 'Post actions', viewMedia: 'View media', like: 'Like', comments: 'Comments',
  showAllComments: 'Show all comments', leaveComment: 'Leave comment', translate: 'Translate', translating: 'Translating',
  translatedFrom: language => `Translated from ${language}`, showUntranslated: 'Show untranslated',
  bookmark: 'Bookmark', unbookmark: 'Unbookmark', openPost: 'Open post', quote: 'Quote', mention: name => `Mention ${name}`,
  addToCollection: 'Add to collection', share: 'Share', copyLink: 'Copy link', copyText: 'Copy text', report: 'Report',
  delete: 'Delete', deleteTitle: 'Delete post', deleteDescription: 'Confirm deletion', pin: 'Pin', unpin: 'Unpin',
  mediaUnavailable: 'Media unavailable', ageGate: 'Verify age', collectionAdded: 'Added', collectionLoadFailed: 'Unable to load',
  collectionNoItems: 'No collections', newCollection: 'New collection', newCollectionPlaceholder: 'Collection name',
  createAndAdd: 'Create and add', cancel: 'Cancel', save: 'Save', views: count => `${count} views`,
  contentRating: rating => rating, aiGenerated: 'AI-generated', linkPreview: 'Link preview', document: 'Document',
  revealSensitive: 'Reveal sensitive media',
}

type FixtureOptions = {
  sources: (string | null)[]
  id?: number
  layout?: 'home' | 'profile'
  offscreen?: boolean
  withThumbnail?: boolean
  sensitive?: boolean
  locked?: boolean
  metadata?: { width?: number; height?: number; is_portrait?: boolean }
}

const root = createRoot(document.getElementById('root')!)
Object.assign(window, {
  renderMediaFixture(options: FixtureOptions | null) {
    if (!options) return flushSync(() => root.render(null))
    const { sources, id = 1, layout = 'home', offscreen, withThumbnail, sensitive, locked, metadata } = options
    const post: PostData = {
      id, hash_id: `fixture-${id}`, type: 'image', is_sensitive: sensitive,
      views_count: { formatted: '1.2K' },
      relations: {
        user: { name: 'Fixture author', username: 'fixture' },
        media: sources.map((source_url, index) => ({
          id: index + 1, type: 'image', source_url, thumbnail_url: withThumbnail ? '/media/thumb.svg' : null,
          lqip_base64: preview, metadata,
        })),
      },
      meta: { age_locked: locked, age_gate_url: '/verify-age', blurred_preview: preview },
    }
    const card = <ProfilePostCard post={post} isGuest={false} labels={labels} locale="en" navigate={() => {}}
      requestGate={() => {}} openLightbox={({ images }) => Object.assign(window, { lightboxImages: images })} />
    flushSync(() => root.render(<>
      {offscreen && <div style={{ height: '5000px' }} />}
      {layout === 'home'
        ? <main className="react-home-page"><div className="react-home-feed"><div className="react-home-feed__post">{card}</div></div></main>
        : <main className="react-profile-page" style={{ maxWidth: '700px', margin: 'auto' }}>{card}</main>}
    </>))
  },
})
