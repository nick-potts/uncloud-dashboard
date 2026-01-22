import { createFileRoute } from "@tanstack/react-router";

export const Route = createFileRoute("/_auth/_main/workspaces/$workspaceId/projects/new/template")({
	component: RouteComponent,
});

function RouteComponent() {
	return <div>Hello "/_auth/new/template"!</div>;
}
