import { createFileRoute, Link, Outlet } from "@tanstack/react-router";
import { Button } from "@/components/ui/button.tsx";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId/_loading/deployments",
)({
	component: RouteComponent,
});

function RouteComponent() {
	const { workspaceId, projectId, environmentId, serviceId } =
		Route.useParams();

	return (
		<div>
			<p>Deployments content goes here</p>
			<Link
				to="/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId/deployments/view"
				params={{ workspaceId, projectId, environmentId, serviceId }}
			>
				<Button>Deployments</Button>
				<Outlet />
			</Link>
		</div>
	)
}
