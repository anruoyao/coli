import { createMenuController } from '@ui-sdk/core/menu'
import { useEffect, useRef, useState, type KeyboardEvent } from 'react'
import { GlassButtonGroup, GlassButtonGroupItem } from '@glass/glass-button-group.tsx'
import {
  GlassMenu,
  GlassMenuContent,
  GlassMenuItem,
  GlassMenuTrigger,
} from '@glass/glass-menu.tsx'

export type PostMenuAction = {
  value: string
  label: string
  destructive?: boolean
}

type Props = {
  label: string
  items: PostMenuAction[]
  onSelect: (value: string) => void
}

function MoreIcon() {
  return (
    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true">
      {[7, 12, 17].map(position => <circle key={position} cx={position} cy="12" r="1.5" />)}
    </svg>
  )
}

export default function PostMoreMenu({ label, items, onSelect }: Props) {
  const [controller] = useState(() => createMenuController())
  const [mounted, setMounted] = useState(false)
  const [open, setOpen] = useState(false)
  const triggerRef = useRef<HTMLButtonElement>(null)
  const recycleTimer = useRef<ReturnType<typeof setTimeout> | null>(null)
  const initialFocus = useRef<'first' | 'none'>('none')
  const keyboardOpened = useRef(false)
  const selectedAction = useRef(false)

  useEffect(() => () => {
    if (recycleTimer.current) clearTimeout(recycleTimer.current)
  }, [])

  useEffect(() => {
    if (!mounted) return

    const frame = window.requestAnimationFrame(() => {
      void controller.open({ focus: initialFocus.current })
    })

    return () => window.cancelAnimationFrame(frame)
  }, [controller, mounted])

  const requestOpen = (focus: 'first' | 'none') => {
    if (recycleTimer.current) clearTimeout(recycleTimer.current)
    recycleTimer.current = null
    initialFocus.current = focus
    keyboardOpened.current = focus === 'first'
    selectedAction.current = false

    if (mounted) {
      void controller.open({ focus })
      return
    }

    setMounted(true)
  }

  const handleCloseComplete = (isOpen: boolean) => {
    if (isOpen) {
      if (recycleTimer.current) clearTimeout(recycleTimer.current)
      recycleTimer.current = null
      return
    }

    if (recycleTimer.current) clearTimeout(recycleTimer.current)
    recycleTimer.current = setTimeout(() => {
      setMounted(false)
      if (keyboardOpened.current && !selectedAction.current) {
        window.requestAnimationFrame(() => triggerRef.current?.focus({ preventScroll: true }))
      }
    }, 500)
  }

  const openFromKeyboard = (event: KeyboardEvent<HTMLButtonElement>) => {
    if (event.key !== 'ArrowDown' && event.key !== 'Enter' && event.key !== ' ') return
    event.preventDefault()
    requestOpen('first')
  }

  return (
    <div className="react-profile-post__menu">
      {!mounted ? (
        <button
          ref={triggerRef}
          type="button"
          className="react-profile-post__menu-light-trigger"
          aria-label={label}
          aria-haspopup="menu"
          aria-expanded="false"
          onClick={event => requestOpen(event.detail === 0 ? 'first' : 'none')}
          onKeyDown={openFromKeyboard}
        >
          <MoreIcon />
        </button>
      ) : (
        <>
          <GlassMenu
            tempo="default"
            controller={controller}
            onOpenChange={setOpen}
            onOpenChangeComplete={handleCloseComplete}
          >
            <GlassButtonGroup
              aria-label={label}
              size="lg"
              className="react-profile-post__menu-group"
            >
              <GlassMenuTrigger asChild>
                <GlassButtonGroupItem
                  aria-label={label}
                  aria-expanded={open}
                  className="react-profile-post__menu-trigger"
                >
                  <MoreIcon />
                </GlassButtonGroupItem>
              </GlassMenuTrigger>
            </GlassButtonGroup>
            <GlassMenuContent
              align="end"
              finalFocus="none"
              aria-label={label}
              className="react-profile-post__menu-content"
            >
              {items.map(item => (
                <GlassMenuItem
                  key={item.value}
                  destructive={item.destructive || undefined}
                  onSelect={() => {
                    selectedAction.current = true
                    onSelect(item.value)
                  }}
                >
                  {item.label}
                </GlassMenuItem>
              ))}
            </GlassMenuContent>
          </GlassMenu>
          <span className="react-profile-post__menu-mark" aria-hidden="true">
            <MoreIcon />
          </span>
        </>
      )}
    </div>
  )
}
