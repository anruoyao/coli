import { Menu, MenuContent, MenuItem, MenuTrigger } from '@ui-sdk/react/menu'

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
  return (
    <div className="react-profile-post__menu">
      <Menu>
        <MenuTrigger className="react-profile-post__menu-light-trigger" aria-label={label}>
          <MoreIcon />
        </MenuTrigger>
        <MenuContent
          align="end"
          sideOffset={8}
          collisionPadding={12}
          className="react-profile-post__menu-content"
        >
          {items.map(item => (
            <MenuItem
              key={item.value}
              disabled={item.disabled}
              destructive={item.destructive}
              onSelect={() => onSelect(item.value)}
            >
              {item.label}
            </MenuItem>
          ))}
        </MenuContent>
      </Menu>
    </div>
  )
}
