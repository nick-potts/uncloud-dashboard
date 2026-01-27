import { useLiveSuspenseQuery } from "@tanstack/react-db";
import { createFileRoute, Link } from "@tanstack/react-router";
import { ServerIcon } from "lucide-react";
import { CardGrid } from "@/components/CardGrid";
import { EmptyState } from "@/components/EmptyState";
import { SkeletonGrid } from "@/components/SkeletonCard";
import ServerCard from "./-components/ServerCard";



export const Route = createFileRoute(
  "/_auth/_main/workspaces/$workspaceId/_main/servers/",
)({
  component: ServersPage,
  pendingComponent: PendingComponent,
});

function PendingComponent() {
  return (
    <CardGrid>
      <SkeletonGrid count={3} />
    </CardGrid>
  );
}


function ServersPage() {
  const { workspaceId } = Route.useParams();
  const { db } = Route.useRouteContext();
  const navigate = Route.useNavigate();



  const { data: servers = [] } = useLiveSuspenseQuery(
    (q) => q.from({ server: db.servers }),
    [],
  );


  return (
    <>
      {servers.length === 0 ? (
        <EmptyState
          icon={<ServerIcon className="size-12" />}
          title="No Servers"
          description="Add a server to start provisioning your infrastructure."
          actionLabel="Add Server"
          onAction={() => {
              navigate({
                  to: '.',
                  search: { new: true },
              })
          }}
        />
      ) : (
        <CardGrid>
          {servers.map((server) => (
            <Link
              key={server.id}
              to="/workspaces/$workspaceId/servers/$serverId"
              params={{ workspaceId, serverId: server.id }}
            >
              <ServerCard server={server} />
            </Link>
          ))}
        </CardGrid>
      )}

    </>
  );
}
