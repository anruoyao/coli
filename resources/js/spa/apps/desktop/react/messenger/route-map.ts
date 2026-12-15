import type { MessengerRouteName, MessengerRouteView } from './types'

export const messengerRouteNameMap: Record<MessengerRouteName, MessengerRouteView> = {
  messenger_index: 'inbox',
  messenger_inbox: 'inbox',
  messenger_archive: 'archive',
  messenger_chat: 'chat',
  messenger_group_create: 'group-create',
  messenger_group_edit: 'group-edit',
  messenger_group_show: 'group-show',
}

export const messengerRouteNames = Object.keys(messengerRouteNameMap) as MessengerRouteName[]
