import { createFileRoute } from "@tanstack/react-router";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId/_loading/metrics",
)({
	component: RouteComponent,
});

function RouteComponent() {
	return (
		<div>
			<p>Metrics content goes here</p>
		</div>
	)
}
