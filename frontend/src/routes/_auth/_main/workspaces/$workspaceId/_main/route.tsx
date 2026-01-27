import { createFileRoute, Outlet, useMatches } from "@tanstack/react-router";
import DashboardHeader from "../-components/DashboardHeader";
import { Route as ServerRoute } from "./servers/index.tsx";
import Header from "@/components/Header.tsx";
import {useHeaderPortal} from "@/components/HeaderPortal.tsx";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/_main",
)({
	component: DashboardLayout,
});

function DashboardLayout() {
	const { workspaceId } = Route.useParams();
	const matches = useMatches();
    const {leftContent} = useHeaderPortal();

	const activeTab = matches.some((m) => m.routeId.includes(ServerRoute.id))
		? "servers"
		: "projects";

	return (
		<div className="container mx-auto max-w-5xl w-full flex flex-col gap-6">
            <Header leftContent={leftContent} />
            <DashboardHeader workspaceId={workspaceId} activeTab={activeTab} />
			<Outlet />
		</div>
	);
}
