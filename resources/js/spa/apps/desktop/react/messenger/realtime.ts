import { useEffect, useState } from 'react'
import BRD from '@/kernel/websockets/brd/index.js'
import type { MessageData, MessengerUser } from './types'

export type MessengerConnection = {
  echo: any | null
  connected: boolean
  version: number
}

export const disconnectedMessenger: MessengerConnection = { echo: null, connected: false, version: 0 }

// Observe the application's existing Echo instance, including its delayed startup.
// Pusher retains channel handlers and resubscribes them after a reconnect.
export function observeMessengerConnection(
  onChange: (connection: MessengerConnection) => void,
  getEcho = () => (globalThis as any).ColibriBRD,
) {
  let disposed = false
  let connection: any = null
  let echo: any = null
  let previous: boolean | undefined
  let version = 0
  let retry: ReturnType<typeof setInterval> | undefined
  let attempts = 0

  const publish = () => {
    if (disposed) return
    const connected = connection.state === 'connected'
    if (connected === previous) return
    if (connected) version += 1
    previous = connected
    onChange({ echo, connected, version })
  }

  const attach = () => {
    if (disposed) return
    echo = getEcho()
    connection = echo?.connector?.pusher?.connection
    if (!connection) {
      if (++attempts >= 20 && retry) { clearInterval(retry); retry = undefined }
      return
    }
    if (retry) clearInterval(retry)
    retry = undefined
    connection.bind('state_change', publish)
    publish()
  }

  attach()
  if (!connection) retry = setInterval(attach, 250)

  return () => {
    disposed = true
    if (retry) clearInterval(retry)
    connection?.unbind('state_change', publish)
  }
}

export function useMessengerConnection() {
  const [connection, setConnection] = useState<MessengerConnection>(disconnectedMessenger)
  useEffect(() => observeMessengerConnection(setConnection), [])
  return connection
}

type ChatListeners = {
  received?: (event: any) => void
  deleted?: (event: any) => void
  read?: (event: any) => void
  typing?: (event: any) => void
  subscribed?: () => void
}

export function subscribeMessengerChat(echo: any, chatId: string, listeners: ChatListeners) {
  const channel = echo.private(BRD.getChannel('CHAT', [chatId]))
  const events = [
    [BRD.getEvent('CHAT_MESSAGE_RECEIVED'), listeners.received],
    [BRD.getEvent('CHAT_MESSAGE_DELETED'), listeners.deleted],
    [BRD.getEvent('CHAT_MESSAGE_READ'), listeners.read],
  ] as const

  for (const [name, callback] of events) {
    if (callback) channel.listen(name, callback)
  }
  if (listeners.typing) channel.listenForWhisper(BRD.getEvent('CHAT_MESSAGE_TYPING'), listeners.typing)

  // Echo's subscribed() wraps the callback. Binding the underlying subscription
  // lets this page remove exactly its own handler when Vue unmounts its host.
  if (listeners.subscribed) channel.subscription?.bind('pusher:subscription_succeeded', listeners.subscribed)

  return () => {
    for (const [name, callback] of events) {
      if (callback) channel.stopListening(name, callback)
    }
    if (listeners.typing) channel.stopListeningForWhisper(BRD.getEvent('CHAT_MESSAGE_TYPING'), listeners.typing)
    if (listeners.subscribed) channel.subscription?.unbind('pusher:subscription_succeeded', listeners.subscribed)
    // This subscription belongs to the open desktop conversation only.
    echo.leave(BRD.getChannel('CHAT', [chatId]))
  }
}

export function createTypingSender(connection: MessengerConnection, chatId: string, user: MessengerUser) {
  let timer: ReturnType<typeof setTimeout> | undefined
  let sending = false
  let lastSentAt = 0
  const { echo } = connection

  const send = (isTyping: boolean) => {
    if (!echo || echo.connector.pusher.connection.state !== 'connected') return false
    const channel = echo.private(BRD.getChannel('CHAT', [chatId]))
    if (!channel.subscription?.subscribed) return false
    channel.whisper(BRD.getEvent('CHAT_MESSAGE_TYPING'), {
      data: {
        user: { name: user.name, avatar_url: user.avatar_url || user.avatarUrl },
        is_typing: isTyping,
      },
    })
    return true
  }

  const stop = () => {
    if (timer) clearTimeout(timer)
    timer = undefined
    if (sending) send(false)
    sending = false
  }

  return {
    start() {
      if (!sending || Date.now() - lastSentAt >= 600) {
        sending = send(true)
        lastSentAt = Date.now()
      }
      if (timer) clearTimeout(timer)
      if (sending) timer = setTimeout(stop, 1000)
    },
    stop,
  }
}

export function mergeMessageHistory(...sources: MessageData[][]) {
  const messages = new Map<number, MessageData>()
  for (const source of sources) {
    for (const message of source) messages.set(message.id, message)
  }
  return [...messages.values()].sort((first, second) => first.id - second.id)
}
