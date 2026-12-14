import {
  GlassButtonGroup,
  GlassButtonGroupItem,
} from '@glass/glass-button-group.tsx'
import {
  GlassMenu,
  GlassMenuContent,
  GlassMenuItem,
  GlassMenuTrigger,
} from '@glass/glass-menu.tsx'
import { createMenuController } from '@ui-sdk/core/menu'
import { useEffect, useState } from 'react'

type Action = {
  value: string
  label: string
  disabled?: boolean
  destructive?: boolean
}

type Props = {
  label: string
  items: Action[]
  initialFocus: 'first' | 'none'
  onOpenChange: (open: boolean) => void
  onCloseComplete: () => void
  onSelect: (value: string) => void
}

function MoreIcon() {
  return (
    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true">
      {[7, 12, 17].map(cx => <circle key={cx} cx={cx} cy="12" r="1.5" />)}
    </svg>
  )
}

export default function ActionMenuReact({ label, items, initialFocus, onOpenChange, onCloseComplete, onSelect }: Props) {
  const [controller] = useState(() => createMenuController())

  useEffect(() => {
    void controller.open({ focus: initialFocus })
  }, [controller, initialFocus])

  return (
    <div className="timeline-menu-anchor">
      <GlassMenu
        tempo="default"
        controller={controller}
        onOpenChange={open => onOpenChange(open)}
        onOpenChangeComplete={open => {
          if (!open) onCloseComplete()
        }}
      >
        <GlassButtonGroup
          aria-label={label}
          size="lg"
          className="timeline-more-group"
        >
          <GlassMenuTrigger asChild>
            <GlassButtonGroupItem
              aria-label={label}
              className="timeline-more-trigger px-0"
            >
              <MoreIcon />
            </GlassButtonGroupItem>
          </GlassMenuTrigger>
        </GlassButtonGroup>
        <GlassMenuContent
          align="end"
          aria-label={label}
          className="timeline-more-menu"
        >
          {items.map(item => (
            <GlassMenuItem
              key={item.value}
              disabled={item.disabled}
              destructive={item.destructive || undefined}
              onSelect={() => onSelect(item.value)}
            >
              {item.label}
            </GlassMenuItem>
          ))}
        </GlassMenuContent>
      </GlassMenu>
      <span className="timeline-more-mark" aria-hidden="true">
        <MoreIcon />
      </span>
    </div>
  )
}
