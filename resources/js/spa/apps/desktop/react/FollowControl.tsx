import { useId } from 'react'
import { useUserFollow, type FollowRelationship } from './follow-state'
import './follow.css'

export type FollowControlLabels = {
  follow: string
  following: string
  requested: string
  unfollow: string
  cancelRequest: string
  failed: string
  unavailable: string
}

type Props = {
  viewerId: number | string
  userId: number | string
  username: string
  relationship?: FollowRelationship
  readVersion: number
  className?: string
  labels: FollowControlLabels
}

export default function FollowControl({ viewerId, userId, username, relationship, readVersion, labels, className = '' }: Props) {
  const { status, pending, error, toggle } = useUserFollow(viewerId, userId, relationship, readVersion)
  const errorId = useId()
  const label = status === 'idle' ? labels.follow : labels[status]
  const action = status === 'following' ? labels.unfollow : status === 'requested' ? labels.cancelRequest : undefined

  return <>
    <button
      className={`react-follow-control ${className}`}
      type="button"
      data-state={status}
      aria-label={`${label} · @${username}`}
      aria-description={action}
      title={action}
      aria-busy={pending}
      aria-disabled={pending}
      aria-describedby={error ? errorId : undefined}
      onClick={() => void toggle()}
    >
      <span className="react-follow-control__contents" aria-hidden="true">
        <span data-visible={status === 'idle'}>{labels.follow}</span>
        <span data-visible={status === 'following'}>{labels.following}</span>
        <span data-visible={status === 'requested'}>{labels.requested}</span>
        {pending && <span className="react-follow-control__spinner" />}
      </span>
    </button>
    {error && <p className="react-follow-error" id={errorId} role="status">{labels[error]}</p>}
  </>
}
