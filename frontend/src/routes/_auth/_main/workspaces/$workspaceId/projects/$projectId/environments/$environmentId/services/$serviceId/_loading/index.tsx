import { createFileRoute, redirect } from "@tanstack/react-router";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId/_loading/",
)({
	beforeLoad: ({ params }) => {
		throw redirect({
			to: "/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId/deployments",
			params,
			replace: true,
		})
	},
});
