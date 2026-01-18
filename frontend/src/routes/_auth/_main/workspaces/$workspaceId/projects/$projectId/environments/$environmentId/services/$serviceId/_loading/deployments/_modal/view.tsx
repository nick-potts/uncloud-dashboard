import { createFileRoute } from "@tanstack/react-router";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId/_loading/deployments/_modal/view",
)({
	component: RouteComponent,
});

function RouteComponent() {
	return <div>Deployments list content</div>;
}
