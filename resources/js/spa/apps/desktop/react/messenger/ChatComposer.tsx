import { useEffect, useMemo, useRef, useState, type FormEvent } from 'react'
import { GlassButton } from '@glass/glass-button'
import { GlassPopover, GlassPopoverClose, GlassPopoverContent, GlassPopoverTitle, GlassPopoverTrigger } from '@glass/glass-popover'
import { colibriEventBus } from '@/kernel/events/bus/index.js'
import { colibriSounds } from '@/kernel/services/sounds/index.js'
import { apiErrorMessage, messengerApi } from './api'
import { EmojiPicker, Icon, MessageReplyQuote } from './components'
import { createTypingSender, type MessengerConnection } from './realtime'
import type { MessageData, MessengerProps } from './types'

export default function ChatComposer({ chatId, props, connection, canSend, drafts, pendingSends, reply, onCancelReply, onSent }: {
  chatId: string
  props: MessengerProps
  connection: MessengerConnection
  canSend: boolean
  drafts: Map<string, string>
  pendingSends: Set<string>
  reply: MessageData | null
  onCancelReply: () => void
  onSent: () => void
}) {
  const { labels, user, messageLimit, imageLimitKb, imageAccept } = props
  const [value, setValue] = useState(drafts.get(chatId) || '')
  const [image, setImage] = useState<File | null>(null)
  const [preview, setPreview] = useState('')
  const [busy, setBusy] = useState(pendingSends.has(chatId))
  const [progress, setProgress] = useState<number | null>(null)
  const [error, setError] = useState('')
  const [emojiOpen, setEmojiOpen] = useState(false)
  const inputRef = useRef<HTMLTextAreaElement>(null)
  const imageRef = useRef<HTMLInputElement>(null)
  const active = useRef(true)
  const length = Array.from(value).length
  const hasContent = !!value.trim() || !!image
  const typing = useMemo(() => user && connection.echo ? createTypingSender(connection, chatId, user) : null, [chatId, connection.echo, connection.version, user?.id])

  useEffect(() => {
    active.current = true
    const settled = (event: { chatId: string; sent: boolean }) => {
      if (event.chatId !== chatId) return
      setBusy(pendingSends.has(chatId))
      if (event.sent) setValue(drafts.get(chatId) || '')
    }
    colibriEventBus.on('messenger:send-settled', settled)
    return () => { active.current = false; colibriEventBus.off('messenger:send-settled', settled) }
  }, [chatId, drafts, pendingSends])
  useEffect(() => () => typing?.stop(), [typing])
  useEffect(() => { if (!connection.connected || !canSend) typing?.stop() }, [connection.connected, canSend, typing])
  useEffect(() => {
    if (!image) { setPreview(''); return }
    const url = URL.createObjectURL(image)
    setPreview(url)
    return () => URL.revokeObjectURL(url)
  }, [image])
  useEffect(() => { if (reply && canSend && !busy) inputRef.current?.focus() }, [reply?.id, canSend])

  function updateValue(next: string) {
    setValue(next)
    setError('')
    if (next) drafts.set(chatId, next)
    else drafts.delete(chatId)
  }

  function attach(file?: File) {
    if (!file || busy || !canSend) return
    const allowed = imageAccept.split(',').map(type => type.trim())
    if (file.type && !allowed.includes(file.type)) { setError(labels.invalidImage); return }
    if (file.size > imageLimitKb * 1024) { setError(labels.imageTooLarge); return }
    setImage(file)
    setError('')
  }

  function insertEmoji(unifiedId: string) {
    const emoji = String.fromCodePoint(...unifiedId.split('-').map(part => parseInt(part, 16)))
    const start = inputRef.current?.selectionStart ?? value.length
    const end = inputRef.current?.selectionEnd ?? start
    const next = value.slice(0, start) + emoji + value.slice(end)
    if (Array.from(next).length > messageLimit) { setError(labels.messageTooLong); return }
    updateValue(next)
    setEmojiOpen(false)
    requestAnimationFrame(() => { inputRef.current?.focus(); inputRef.current?.setSelectionRange(start + emoji.length, start + emoji.length) })
  }

  async function submit(event?: FormEvent) {
    event?.preventDefault()
    if (!canSend || pendingSends.has(chatId) || !hasContent || length > messageLimit) return
    pendingSends.add(chatId)
    setBusy(true)
    setError('')
    setEmojiOpen(false)
    typing?.stop()
    let sent = false
    try {
      if (image) {
        const body = new FormData()
        body.append('chat_id', chatId)
        body.append('media_type', 'image')
        body.append('media', image, image.name)
        if (value.trim()) body.append('content', value.trim())
        if (reply) body.append('parent_id', String(reply.id))
        setProgress(0)
        await messengerApi().with(body).uploadProgress((event: ProgressEvent) => {
          if (active.current && event.total) setProgress(Math.min(100, Math.round(event.loaded / event.total * 100)))
        }).sendTo('send')
      } else {
        await messengerApi().with({ chat_id: chatId, content: value.trim(), ...(reply ? { parent_id: reply.id } : {}) }).sendTo('send')
      }
      // Persisted by the server: don't turn a later read failure into a false
      // send failure or encourage a duplicate send. REST refresh is separate.
      sent = true
      if (drafts.get(chatId) === value) drafts.delete(chatId)
      if (active.current) {
        setValue('')
        setImage(null)
        onCancelReply()
        onSent()
      }
      colibriEventBus.emit('messenger:refresh-inbox')
      try { colibriSounds.chatMessageSent() } catch { /* sound is optional */ }
    } catch (failure) {
      if (active.current) setError(apiErrorMessage(failure, labels.error))
      else colibriEventBus.emit('messenger:refresh-inbox')
    } finally {
      pendingSends.delete(chatId)
      colibriEventBus.emit('messenger:send-settled', { chatId, sent })
      if (active.current) { setBusy(false); setProgress(null) }
    }
  }

  if (!canSend) return <div className="messenger-composer-lock" role="status"><Icon name="lock"/><span>{labels.blockedUser}</span></div>

  return <form className="messenger-composer" onSubmit={submit} aria-label={labels.writeMessage} onDragOver={event => { if (!busy && event.dataTransfer.types.includes('Files')) event.preventDefault() }} onDrop={event => { event.preventDefault(); attach(event.dataTransfer.files?.[0]) }}>
    <div className="messenger-composer-inner">
      {reply && <div className="messenger-composer-reply"><Icon name="reply"/><MessageReplyQuote message={reply} labels={labels}/><button type="button" className="messenger-icon-button" disabled={busy} onClick={onCancelReply} aria-label={labels.cancel}><Icon name="close" size="small"/></button></div>}
      {image && <div className="messenger-attachment"><span className="messenger-attachment-preview">{preview && <img src={preview} alt="" onError={event => { event.currentTarget.style.visibility = 'hidden' }} />}</span><span><strong>{labels.attachedImage}</strong><small>{image.name}</small></span><button type="button" className="messenger-icon-button" disabled={busy} onClick={() => setImage(null)} aria-label={labels.removeAttachment}><Icon name="close" size="small"/></button></div>}
      {progress !== null && <div className="messenger-upload-progress" role="progressbar" aria-label={labels.attachedImage} aria-valuemin={0} aria-valuemax={100} aria-valuenow={progress}><span style={{ width: `${progress}%` }}/></div>}
      <textarea ref={inputRef} className="messenger-composer-input" aria-label={reply ? labels.writeReply : labels.writeMessage} placeholder={reply ? labels.writeReply : labels.writeMessage} value={value} disabled={busy} rows={2}
        onChange={event => { updateValue(event.target.value); typing?.start() }} onBlur={() => typing?.stop()}
        onKeyDown={event => { if (event.key === 'Enter' && !event.shiftKey && !event.nativeEvent.isComposing && event.keyCode !== 229) { event.preventDefault(); void submit() } }}
        onPaste={event => { const file = Array.from(event.clipboardData.files).find(file => file.type.startsWith('image/')); if (file) { event.preventDefault(); attach(file) } }}/>
      <div className="messenger-composer-toolbar">
        <div className="messenger-composer-tools">
          <button type="button" className="messenger-icon-button" aria-label={labels.imageMessage} title={labels.imageMessage} disabled={busy} onClick={() => imageRef.current?.click()}><Icon name="image"/></button>
          <GlassPopover open={emojiOpen} onOpenChange={setEmojiOpen}>
            <GlassPopoverTrigger className="messenger-emoji-trigger w-12 !px-0" aria-label={labels.emoji} disabled={busy}><Icon name="smile"/></GlassPopoverTrigger>
            <GlassPopoverContent over="edge" side="top" align="start"><GlassPopoverTitle>{labels.emoji}</GlassPopoverTitle><EmojiPicker label={labels.emoji} emojiAssetBase={props.emojiAssetBase} onSelect={insertEmoji}/><GlassPopoverClose>{labels.close || labels.cancel}</GlassPopoverClose></GlassPopoverContent>
          </GlassPopover>
        </div>
        <span className={`messenger-composer-count${length > messageLimit ? ' is-over-limit' : ''}`}>{length}/{messageLimit}</span>
        <GlassButton type="submit" size="lg" material="tinted" className="messenger-primary messenger-send" disabled={busy || !hasContent || length > messageLimit} icon={<Icon name="send"/>} iconPosition="end" aria-label={labels.send}>{busy ? labels.loading : labels.send}</GlassButton>
      </div>
    </div>
    <div className="messenger-composer-feedback">{error || length > messageLimit ? <span role="alert" className="messenger-inline-error">{error || labels.messageTooLong}</span> : <span>{labels.sendHint}</span>}</div>
    <input type="file" ref={imageRef} accept={imageAccept} hidden onChange={event => { attach(event.target.files?.[0]); event.target.value = '' }}/>
  </form>
}
