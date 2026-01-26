import { eq } from "@tanstack/db";
import { getRouteApi, Link, Router, useRouter } from "@tanstack/react-router";
import { ChevronDown, Plus } from "lucide-react";
import { Button } from "@/components/ui/button";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { useLiveSuspenseQuery } from "@tanstack/react-db";
import { Route } from "@/routes/__root";

interface ProjectSelectorProps {
  currentProjectId: string;
  workspaceId: string;
}

export default function ProjectSelector({
  currentProjectId,
  workspaceId,
}: ProjectSelectorProps) {
  const { db } = Route.useRouteContext();

  const { data: projects = [] } = useLiveSuspenseQuery(
    (q) =>
      q
        .from({ project: db.projects })
        .where(({ project }) => eq(project.workspace_id, workspaceId)),
    [workspaceId],
  );

  const currentProject = projects.find((p) => p.id === currentProjectId);

  if (!currentProject) {
    return null;
  }

  return (
    <DropdownMenu>
      <DropdownMenuTrigger
        render={
          <Button variant="ghost" className="gap-1.5 px-2 font-semibold">
            <span>{currentProject.name}</span>
            <ChevronDown className="size-4 opacity-50" />
          </Button>
        }
      />
      <DropdownMenuContent className="w-64" align="start">
        <div className="px-2 py-1.5">
          <p className="text-xs font-medium text-muted-foreground">
            Select a project
          </p>
        </div>
        <DropdownMenuRadioGroup value={currentProjectId}>
          {projects.map((project) => (
            <Link
              to="/workspaces/$workspaceId/projects/$projectId/environments/$environmentId"
              params={{
                workspaceId,
                projectId: project.id,
                environmentId: project.default_environment_id.toString(),
              }}
              key={project.id}
            >
              <DropdownMenuRadioItem value={project.id}>
                <div className="flex items-center gap-2 overflow-hidden">
                  <span className="whitespace-nowrap overflow-hidden text-ellipsis">
                    {project.name}
                  </span>
                </div>
              </DropdownMenuRadioItem>
            </Link>
          ))}
        </DropdownMenuRadioGroup>
        <DropdownMenuSeparator />
        <Link
          to="/workspaces/$workspaceId/projects/new"
          params={{ workspaceId }}
        >
          <DropdownMenuItem className="gap-2">
            <Plus className="size-4" />
            New Project
          </DropdownMenuItem>
        </Link>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}
