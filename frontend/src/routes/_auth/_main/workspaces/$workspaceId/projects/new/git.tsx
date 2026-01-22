import { createFileRoute } from "@tanstack/react-router";

export const Route = createFileRoute("/_auth/_main/workspaces/$workspaceId/projects/new/git")({
	component: RouteComponent,
});

function RouteComponent() {
	return undefined;
}
