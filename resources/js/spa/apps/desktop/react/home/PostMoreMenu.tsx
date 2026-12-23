import { useState } from 'react'
import { Menu, MenuContent, MenuTrigger } from '@ui-sdk/react/menu'
import { GlassMenuItem } from '@glass/glass-menu'
import { GlassPopupAnchor, GlassPopupSurface, useGlassPopup } from '@glass/glass-popup'

export type PostMenuAction = {
  value: string
  label: string
  disabled?: boolean
  destructive?: boolean
}

export type PostMoreMenuProps = {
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

export default function PostMoreMenu({ label, items, onSelect }: PostMoreMenuProps) {
  const popup = useGlassPopup({ opening: 'grow', tempo: 'default' })
  const [focused, setFocused] = useState(false)
  const [animating, setAnimating] = useState(false)

  return (
    <div className="react-profile-post__menu">
      <Menu
        onOpenChange={open => { if (open) setAnimating(true) }}
        onOpenChangeComplete={open => { if (!open) setAnimating(false) }}
      >
        <MenuTrigger
          className="react-profile-post__menu-trigger"
          aria-label={label}
          data-glass-host=""
          onFocus={() => setFocused(true)}
          onBlur={() => setFocused(false)}
        >
          {/* Keep one trigger and glyph; only its canvas needs to live through the popup's exit. */}
          {(focused || animating) && <GlassPopupAnchor popup={popup} />}
          <span><MoreIcon /></span>
        </MenuTrigger>
        <MenuContent
          align="end"
          sideOffset={8}
          collisionPadding={12}
          aria-label={label}
          className="react-profile-post__menu-content"
          data-glass-popup=""
          data-glass-skip=""
        >
          <GlassPopupSurface popup={popup} />
          <div data-glass-list="">
            {items.map(item => (
              <GlassMenuItem
                key={item.value}
                disabled={item.disabled}
                destructive={item.destructive}
                onSelect={() => onSelect(item.value)}
              >
                {item.label}
              </GlassMenuItem>
            ))}
          </div>
        </MenuContent>
      </Menu>
    </div>
  )
}
