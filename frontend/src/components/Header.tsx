'use client'

import NotificationsMenu from '@/components/NotificationsMenu'
import SettingsMenu from '@/components/SettingsMenu'
import { Link } from '@tanstack/react-router'

interface HeaderProps {
  fullWidth?: boolean
  leftContent?: React.ReactNode,
  rightContent?: React.ReactNode
}

export default function Header({
  fullWidth = false,
  leftContent,
  rightContent
}: HeaderProps) {
  return (
    <header
      className={`border-b bg-background ${
        fullWidth ? "w-full" : "max-w-5xl mx-auto w-full"
      }`}
    >
      <div className="flex items-center justify-between h-14 px-4">
        <div className="flex items-center gap-2 flex-1">
            <div className="flex items-center">
          <Link to='/'>
              <img src="/tanstack-circle-logo.png" alt="Logo" className="h-8" />
          </Link>
            </div>
          {leftContent}
        </div>

        <div className="flex items-center gap-2">
          {rightContent}
          <NotificationsMenu />
          <SettingsMenu />
        </div>
      </div>
    </header>
  );
}
  