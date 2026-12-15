import type { MouseEvent } from 'react'
import ProfilePostCard, { type PostData, type PostLabels } from '../content/profile/ProfilePostCard'
import '../content/profile/profile.css'

type Props = {
  post: PostData
  isGuest: boolean
  isPinned?: boolean
  locale: string
  labels: PostLabels
  navigate: (to: any) => void
  requestGate: () => void
  openLightbox: (album: any) => void
  onDeleted?: (post: PostData) => void
}

export default function PostCard(props: Props) {
  return (
    <ProfilePostCard
      post={props.post}
      isGuest={props.isGuest}
      isPinned={props.isPinned}
      locale={props.locale}
      labels={props.labels}
      navigate={props.navigate}
      requestGate={props.requestGate}
      openLightbox={props.openLightbox}
      onDeleted={props.onDeleted}
    />
  )
}
