import { createFileRoute, Outlet, useMatches } from "@tanstack/react-router";
import DashboardHeader from "../-components/DashboardHeader";
import { Route as ServerRoute } from "./servers/index.tsx";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/_main",
)({
	component: DashboardLayout,
});

function DashboardLayout() {
	const { workspaceId } = Route.useParams();
	const matches = useMatches();

	const activeTab = matches.some((m) => m.routeId.includes(ServerRoute.id))
		? "servers"
		: "projects";

	return (
		<div className="container mx-auto max-w-5xl px-4 py-8 flex flex-col gap-6">
			<DashboardHeader workspaceId={workspaceId} activeTab={activeTab} />
			<Outlet />
		</div>
	);
}
