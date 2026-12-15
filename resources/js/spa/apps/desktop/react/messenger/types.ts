export type MessengerRouteName =
  | 'messenger_index'
  | 'messenger_inbox'
  | 'messenger_archive'
  | 'messenger_chat'
  | 'messenger_group_create'
  | 'messenger_group_edit'
  | 'messenger_group_show'

export type MessengerRouteView =
  | 'inbox'
  | 'archive'
  | 'chat'
  | 'group-create'
  | 'group-edit'
  | 'group-show'

export type MessengerUser = {
  id: number | string
  name?: string
  username?: string
  avatar_url?: string
  avatarUrl?: string
  verified?: boolean
  bio?: string
  last_active?: {
    time_ago?: string
    formatted?: string
    timestamp?: number
  }
}

export type ChatListItem = {
  chat_id: string
  is_group?: boolean
  type?: string
  chat_info: {
    id?: number | string
    name?: string
    username?: string
    avatar_url?: string
    verified?: boolean
  }
  unread_messages_count?: {
    raw?: number
    formatted?: number | string
  }
  last_activity?: {
    time_ago?: string
    formatted?: string
  }
  last_message?: string | null
  is_deleted?: boolean
}

export type ChatRequest = {
  id: number | string
  relations: {
    sender: MessengerUser
    chat: { chat_id: string }
    group: { name?: string }
  }
  date?: { time_ago?: string }
}

export type Participant = {
  participant_id: number | string
  meta?: {
    color?: string
    is_admin?: boolean
  }
  relations: {
    user: MessengerUser & {
      is_auth_user?: boolean
      last_active?: { time_ago?: string; formatted?: string }
    }
  }
}

export type ChatData = {
  chat_id: string
  id?: string
  type?: string
  is_group?: boolean
  chat_info: {
    id?: number | string
    name?: string
    username?: string
    avatar_url?: string
    verified?: boolean
    description?: string | null
    participants_count?: { raw?: number; formatted?: number | string }
    followers_count?: { raw?: number; formatted?: number | string } | null
    last_active?: { raw?: number; formatted?: string } | null
    meta?: {
      relationship?: {
        follow?: { followed_by?: boolean }
        block?: { blocking?: boolean }
      }
    }
  }
  relations: {
    participants: Participant[]
  }
  date?: { iso?: string }
  meta?: {
    is_archived?: boolean
    is_participant?: boolean
  }
}

export type MessageMedia = {
  source_url?: string
  thumbnail_url?: string
  name?: string
  metadata?: { duration?: number | string }
}

export type Reaction = {
  unified_id?: string
  image_url?: string
  total?: number
}

export type MessageData = {
  id: number
  user_id: number | string
  chat_uuid: string
  content?: string
  type?: string
  has_parent?: boolean
  relations: {
    user: MessengerUser
    reactions: Reaction[]
    parent?: {
      content?: string
      type?: string
      relations?: { media?: MessageMedia }
      user?: MessengerUser
      participant?: { color?: string }
    } | null
    participant?: { color?: string }
    media?: MessageMedia
    link_snapshot?: {
      title?: string
      description?: string
      image?: string
      url?: string
    }
  }
  date: {
    iso?: string
    time_ago?: string
    generic?: string
    date?: string
  }
  meta: {
    is_deleted?: boolean
    is_translatable?: boolean
  }
}

export type GroupData = {
  id: number | string
  name: string
  chat_id: string
  is_owner?: boolean
  avatar_url?: string
  description?: string
  visibility?: string
  verified?: boolean
  participants_count?: { raw?: number; formatted?: number | string }
  date?: { iso?: string }
  meta?: {
    is_participant?: boolean
    is_archived?: boolean
    is_invited?: boolean
    permissions?: {
      can_add_participant?: boolean
      can_delete_participant?: boolean
      can_delete?: boolean
      can_edit?: boolean
      can_report?: boolean
      can_leave?: boolean
    }
  }
}

export type EditGroupData = {
  id: number | string
  name: string
  description?: string
  is_draft?: boolean
  avatar_url?: string
  visibility?: string
  relations?: { chat?: { chat_id?: string } }
}

export type MessengerLabels = {
  messages: string
  more?: string
  close?: string
  chats: string
  groups: string
  requests: string
  archive: string
  search: string
  noChatHistory: string
  noChatsFound: string
  noChatRequests: string
  noChatArchive: string
  archivedChats: string
  archivedChatsDescription: string
  requestsDescription: string
  wsUnavailable: string
  createGroup: string
  editGroup: string
  groupInfo: string
  groupName: string
  groupDescription: string
  groupVisibility: string
  groupVisibilityDescription: string
  save: string
  continue: string
  participants: string
  recentJoins: string
  noRecentJoins: string
  noParticipants: string
  edit: string
  done: string
  inviteParticipants: string
  addParticipants: string
  sendInvitations: string
  pendingInvitations: string
  noResults: string
  leaveGroup: string
  deleteGroup: string
  reportGroup: string
  archiveChat: string
  unarchiveChat: string
  clearConversation: string
  deleteChat: string
  reportUser: string
  viewProfile: string
  writeMessage: string
  writeReply: string
  blockedUser: string
  noMessages: string
  typing: string
  messageDeleted: string
  addReaction: string
  translate: string
  showUntranslated: string
  reply: string
  copy: string
  deleteMessage: string
  deleteForAll: string
  cancel: string
  back: string
  send: string
  loading: string
  retry: string
  error: string
  selectAll: string
  accept: string
  decline: string
  join: string
  onlineAt: string
  group: string
  participantsCount: string
  createdAt: string
  invitedToGroup: string
  you: string
  groupAdmin: string
  inviteForbidden: string
  invitationDescription: string
  imageMessage: string
  audioMessage: string
  videoMessage: string
}

export type MessengerProps = {
  routeName: string
  routeView?: MessengerRouteView
  routeParams?: Record<string, string | number | undefined>
  isGuest?: boolean
  user?: MessengerUser | null
  navigate: (destination: { name: string; params?: Record<string, string | number> } | string) => void
  requestGate?: (returnTo?: string) => void
  labels?: Partial<MessengerLabels>
  logoUrl?: string
  appName?: string
  emojiAssetBase?: string
}

export type ConfirmPayload = {
  title: string
  description: string
  confirmButtonText?: string
  confirmSecondary?: boolean
  confirmSecondaryText?: string
  onConfirm?: () => void | Promise<void>
  onConfirmSecondary?: () => void | Promise<void>
  onCancel?: () => void
}
