import { createFileRoute } from "@tanstack/react-router";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId/_loading/deployments/",
)({});
