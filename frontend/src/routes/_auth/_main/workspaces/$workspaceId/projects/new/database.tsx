import { createFileRoute } from "@tanstack/react-router";

export const Route = createFileRoute("/_auth/_main/workspaces/$workspaceId/projects/new/database")({
	component: RouteComponent,
});

function RouteComponent() {
	return <div>Hello "/_auth/new/database"!</div>;
}
