'use client'

import { Plus, Settings } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { cn } from '@/lib/utils'
import WorkspaceSelector from '@/routes/_auth/_main/workspaces/$workspaceId/-components/WorkspaceSelector'
import { Link } from '@tanstack/react-router'

type ActiveTab = 'projects' | 'servers'

const tabConfig: Record<ActiveTab, { newLabel: string; newTo?: string }> = {
  projects: { newLabel: 'New Project', newTo: '/new' },
  servers: { newLabel: 'New Server', newTo: '/workspaces/$workspaceId/servers/new' },
}

const tabs: { value: ActiveTab; label: string; to: string }[] = [
  { value: 'projects', label: 'Projects', to: '/workspaces/$workspaceId' },
  { value: 'servers', label: 'Servers', to: '/workspaces/$workspaceId/servers' },
]

interface DashboardHeaderProps {
  className?: string
  workspaceId: string
  activeTab: ActiveTab
}

export default function DashboardHeader({ className, workspaceId, activeTab }: DashboardHeaderProps) {
  const { newLabel, newTo } = tabConfig[activeTab]

  return (
    <header className={cn("flex items-center justify-between", className)}>
      <div className="flex items-center gap-4">
        <WorkspaceSelector currentWorkspaceId={workspaceId} />

        <div className="flex items-center gap-1 rounded-lg bg-muted p-0.5">
          {tabs.map((tab) => (
            <Link
              key={tab.value}
              to={tab.to}
              params={{ workspaceId }}
              className={cn(
                "rounded-md px-3 py-1.5 font-medium text-sm transition-colors",
                "text-muted-foreground hover:text-foreground",
                activeTab === tab.value && "bg-background text-foreground shadow-sm dark:bg-accent"
              )}
            >
              {tab.label}
            </Link>
          ))}
        </div>
      </div>

      <div className="flex items-center gap-2">
        <Link to={'/workspaces/$workspaceId/settings'} params={{workspaceId: workspaceId}} >
        <Button variant="ghost" size="icon" className="size-9">
          <Settings className="size-5" />
        </Button>
        </Link>
        {newTo ? (
          <Link to={newTo} params={{ workspaceId }}>
            <Button className="gap-2">
              <Plus className="size-4" />
              {newLabel}
            </Button>
          </Link>
        ) : (
          <Button className="gap-2" disabled>
            <Plus className="size-4" />
            {newLabel}
          </Button>
        )}
      </div>
    </header>
  )
}
