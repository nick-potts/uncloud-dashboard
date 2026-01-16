import { ChevronDown, Plus } from 'lucide-react'
import { Button } from '@/components/ui/button'
import {
  Menu,
  MenuItem,
  MenuPopup,
  MenuRadioGroup,
  MenuSeparator,
  MenuTrigger,
  MenuRadioItem
} from '@/components/ui/menu'
import Logo from '@/components/Logo'
import { useSuspenseQuery } from '@tanstack/react-query'
import { workspacesIndexOptions } from '@/api/@tanstack/react-query.gen'
import { Link } from '@tanstack/react-router'

interface WorkspaceSelectorProps {
  currentWorkspaceId: string;
}

export default function WorkspaceSelector({
  currentWorkspaceId,
}: WorkspaceSelectorProps) {
  // Get all workspaces
  const { data: workspaces } = useSuspenseQuery(workspacesIndexOptions());

  const currentWorkspace = workspaces.find((w) => w.id === currentWorkspaceId) || workspaces[0] || undefined

  return (
    <Menu>
      <MenuTrigger
        render={
          <Button variant="ghost" className="gap-2 font-semibold">
            <Logo src={currentWorkspace.avatar} name={currentWorkspace.name} />
            <span>{currentWorkspace.name}</span>
            <ChevronDown className="h-4 w-4 opacity-50" />
          </Button>
        }
      />
      <MenuPopup className="w-72" align="start">
        <div className="px-2 py-1.5">
          <p className="text-xs font-medium text-muted-foreground">
            Select a workspace
          </p>
        </div>
        <MenuRadioGroup value={currentWorkspaceId}>
          {workspaces.map((workspace) => (
            <Link
              to={'.'}
              params={{workspaceId: workspace.id}}
              key={workspace.id}
            >
            <MenuRadioItem
              key={workspace.id}
              value={workspace.id}
            >
              <div className="flex items-center gap-2 overflow-hidden">
                <Logo src={workspace.avatar} name={workspace.name} />
                <span className="whitespace-nowrap overflow-hidden text-ellipsis">
                  {workspace.name}
                </span>
              </div>
            </MenuRadioItem>
              </Link>
          ))}
        </MenuRadioGroup>
        <MenuSeparator />
        <Link to='/new' search={{workspaceId: undefined, create: true}}>
        <MenuItem className="gap-2">
          <Plus className="h-4 w-4" />
          Create workspace asdf
        </MenuItem>
        </Link>
      </MenuPopup>
    </Menu>
  );
}
