import { useLiveQuery } from "@tanstack/react-db";
import { createFileRoute } from "@tanstack/react-router";
import ServerCard from "./-components/ServerCard";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/_main/servers/",
)({
	component: ServersPage,
	loader: async ({ params, context: { db } }) => {
		await db.getServersCollection(params.workspaceId).preload();
	},
});

function ServersPage() {
	const { workspaceId } = Route.useParams();
	const { db } = Route.useRouteContext();

	const { data: servers = [] } = useLiveQuery(
		(q) => q.from({ server: db.getServersCollection(workspaceId) }),
		[workspaceId],
	);

	return (
		<div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
			{servers.map((server) => (
				<ServerCard key={server.id} server={server} />
			))}
		</div>
	);
}
