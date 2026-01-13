'use client'

import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar'
import { Button } from '@/components/ui/button'
import {
  Menu,
  MenuItem,
  MenuPopup,
  MenuSeparator,
  MenuTrigger,
} from '@/components/ui/menu'

interface SettingsMenuProps {
  userName?: string
  userEmail?: string
  userAvatar?: string
  onProfileClick?: () => void
  onSettingsClick?: () => void
  onLogoutClick?: () => void
}

export default function SettingsMenu({
  userName = 'User',
  userEmail = 'user@example.com',
  userAvatar,
  onProfileClick,
  onSettingsClick,
  onLogoutClick,
}: SettingsMenuProps) {
  return (
    <Menu>
      <MenuTrigger
        render={
          <Button variant="ghost" className="relative h-8 w-8 rounded-full">
            <Avatar className="h-8 w-8">
              <AvatarImage src={userAvatar} alt={userName} />
              <AvatarFallback>
                {userName
                  .split(' ')
                  .map((n) => n[0])
                  .join('')
                  .toUpperCase()
                  .slice(0, 2)}
              </AvatarFallback>
            </Avatar>
          </Button>
        }
      />
      <MenuPopup className="w-56" align="end">
        <div className="px-2 py-1.5">
          <p className="text-sm font-medium leading-none">{userName}</p>
          <p className="text-xs leading-none text-muted-foreground mt-0.5">
            {userEmail}
          </p>
        </div>
        <MenuSeparator />
        <MenuItem onClick={onProfileClick}>Profile</MenuItem>
        <MenuItem onClick={onSettingsClick}>Settings</MenuItem>
        <MenuSeparator />
        <MenuItem onClick={onLogoutClick}>Log out</MenuItem>
      </MenuPopup>
    </Menu>
  )
}
