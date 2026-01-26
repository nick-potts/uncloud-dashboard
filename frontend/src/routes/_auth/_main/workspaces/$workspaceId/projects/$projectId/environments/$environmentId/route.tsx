import { eq } from "@tanstack/db";
import { createFileRoute, notFound, Outlet } from "@tanstack/react-router";
import { ReactFlowProvider } from "@xyflow/react";
import reactFlowCss from "@xyflow/react/dist/style.css?url";
import { HeaderPortalLeft } from "@/components/HeaderPortal";
import EnvironmentHeader from "./-components/EnvironmentHeader";
import { FlowContent } from "./-components/FlowContent";
import { useLiveSuspenseQuery } from "@tanstack/react-db";

export const Route = createFileRoute(
  "/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId",
)({
  component: RouteComponent,
  head: () => ({
    links: [
      {
        rel: "stylesheet",
        href: reactFlowCss,
      },
    ],
  }),
  beforeLoad: async ({ params, context: { db } }) => {
    await db.environments.preload();
    const environment = db.environments.get(params.environmentId);
    if (!environment) {
      console.log("env not found");
      throw notFound({});
    }

    return { environment };
  },
  loader: ({ context: { db } }) => {
    // Preload services
    db.services.preload();
  },
});

function RouteComponent() {
  const { project } = Route.useRouteContext();
  const { workspaceId, environmentId } = Route.useParams();
  const { db } = Route.useRouteContext();
  const projectId = project.id.toString();

  useLiveSuspenseQuery(
    (q) =>
      q
        .from({ project: db.projects })
        .where(({ project }) => eq(project.id, projectId))
        .findOne(),
    [projectId],
  );

  const flowId = "flow-root";

  return (
    <>
      <HeaderPortalLeft>
        <EnvironmentHeader
          workspaceId={workspaceId}
          projectId={projectId}
          environmentId={environmentId}
        />
      </HeaderPortalLeft>
      <div id={flowId} className="relative">
        <ReactFlowProvider>
          <FlowContent
            db={db}
            workspaceId={workspaceId}
            environmentId={environmentId}
          />
          <Outlet />
        </ReactFlowProvider>
      </div>
    </>
  );
}
