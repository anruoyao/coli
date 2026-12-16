import type { ComponentProps } from 'react'
import ProfilePostCard from '../content/profile/ProfilePostCard'
import '../content/profile/profile.css'

export default function PostCard(props: ComponentProps<typeof ProfilePostCard>) {
  return <ProfilePostCard {...props} />
}
