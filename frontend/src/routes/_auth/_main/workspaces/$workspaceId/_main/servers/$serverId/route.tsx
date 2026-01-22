import { createFileRoute, notFound, Outlet } from "@tanstack/react-router";
import { PageHeader } from "@/components/PageHeader";
import { Badge } from "@/components/ui/badge";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/_main/servers/$serverId",
)({
	beforeLoad: async ({ params, context: { db } }) => {
		await db.servers.preload();
		const server = db.servers.get(params.serverId);
		if (!server) throw notFound({});
		return { server };
	},
	component: ServerLayout,
});

function ServerLayout() {
	const { workspaceId } = Route.useParams();
	const { server } = Route.useRouteContext();

	return (
		<div className="space-y-6">
			<PageHeader
				title={server.name}
				description="Server details"
				to="/workspaces/$workspaceId/servers"
				params={{ workspaceId }}
				actions={<StatusBadge status={server.status} />}
			/>
			<Outlet />
		</div>
	);
}

function StatusBadge({ status }: { status: string }) {
	switch (status) {
		case "ready":
			return <Badge variant="default">Ready</Badge>;
		case "provisioning":
			return <Badge variant="secondary">Provisioning</Badge>;
		case "error":
			return <Badge variant="destructive">Error</Badge>;
		default:
			return <Badge variant="outline">{status}</Badge>;
	}
}
