import { eq } from "@tanstack/db";
import { useLiveQuery } from "@tanstack/react-db";
import { createFileRoute, Link } from "@tanstack/react-router";
import { FolderIcon } from "lucide-react";
import { CardGrid } from "@/components/CardGrid";
import { EmptyState } from "@/components/EmptyState";
import { SkeletonGrid } from "@/components/SkeletonCard";
import {
  Card,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";

export const Route = createFileRoute(
  "/_auth/_main/workspaces/$workspaceId/_main/",
)({
  component: ProjectsPage,
  pendingComponent: PendingComponent,
  loader: async ({ context: { db } }) => {
    await db.projects.preload();
  },
});

function PendingComponent() {
  return (
    <CardGrid>
      <SkeletonGrid count={3} />
    </CardGrid>
  );
}

function ProjectsPage() {
  const { workspaceId } = Route.useParams();
  const { db } = Route.useRouteContext();
  const navigate = Route.useNavigate();

  const { data: projects = [] } = useLiveQuery(
    (q) =>
      q
        .from({ project: db.projects })
        .where(({ project }) => eq(project.workspace_id, workspaceId)),
    [workspaceId],
  );

  if (projects.length === 0) {
    return (
      <EmptyState
        icon={<FolderIcon className="size-12" />}
        title="No Projects"
        description="Create a project to start deploying your applications."
        actionLabel="New Project"
        onAction={() =>
          navigate({
            to: "/workspaces/$workspaceId/projects/new",
            params: { workspaceId },
          })
        }
      />
    );
  }

  return (
    <CardGrid>
      {projects.map((project) =>
          (
              <Link
                  key={project.id}
                  to="/workspaces/$workspaceId/projects/$projectId/environments/$environmentId"
                  disabled={!project.default_environment_id}
                  params={{
                      workspaceId,
                      projectId: project.id.toString(),
                      environmentId: project.default_environment_id ?? '', // disabled if no env id
                  }}
              >
                  <Card>
                      <CardHeader>
                          <CardTitle>{project.name}</CardTitle>
                          <CardDescription>
                              {project.environments_count}{" "}
                              {project.environments_count === 1
                                  ? "environment"
                                  : "environments"}
                          </CardDescription>
                      </CardHeader>
                  </Card>
              </Link>
          ))}
    </CardGrid>
  );
}
