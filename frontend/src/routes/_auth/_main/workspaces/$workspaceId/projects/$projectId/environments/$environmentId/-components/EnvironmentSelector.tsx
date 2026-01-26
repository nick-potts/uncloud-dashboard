import { getRouteApi, Link } from "@tanstack/react-router";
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
import { eq } from "@tanstack/db";
import { Route } from "@/routes/__root";

interface EnvironmentSelectorProps {
  currentEnvironmentId: string;
  workspaceId: string;
  projectId: string;
}

export default function EnvironmentSelector({
  currentEnvironmentId,
  workspaceId,
  projectId,
}: EnvironmentSelectorProps) {
  const { db } = Route.useRouteContext();

  const { data: environments = [] } = useLiveSuspenseQuery(
    (q) =>
      q
        .from({ environment: db.environments })
        .where(({ environment }) => eq(environment.project_id, projectId)),
    [workspaceId],
  );

  const currentEnvironment = environments.find(
    (e) => e.id === currentEnvironmentId,
  );

  return (
    <DropdownMenu>
      <DropdownMenuTrigger
        render={
          <Button variant="ghost" className="gap-1.5 px-2 font-semibold">
            <span>{currentEnvironment?.name ?? "Environment"}</span>
            <ChevronDown className="size-4 opacity-50" />
          </Button>
        }
      />
      <DropdownMenuContent className="w-56" align="start">
        <div className="px-2 py-1.5">
          <p className="text-xs font-medium text-muted-foreground">
            Select an environment
          </p>
        </div>
        <DropdownMenuRadioGroup value={currentEnvironmentId}>
          {environments.map((env) => (
            <Link
              to="/workspaces/$workspaceId/projects/$projectId/environments/$environmentId"
              params={{
                workspaceId,
                projectId,
                environmentId: env.id,
              }}
              key={env.id}
            >
              <DropdownMenuRadioItem value={env.id}>
                <div className="flex items-center gap-2 overflow-hidden">
                  <span className="whitespace-nowrap overflow-hidden text-ellipsis">
                    {env.name}
                  </span>
                </div>
              </DropdownMenuRadioItem>
            </Link>
          ))}
        </DropdownMenuRadioGroup>
        <DropdownMenuSeparator />
        <DropdownMenuItem className="gap-2" disabled>
          <Plus className="size-4" />
          New Environment
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}
