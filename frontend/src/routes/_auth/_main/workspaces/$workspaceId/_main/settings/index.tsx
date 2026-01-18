import { createFileRoute, redirect } from "@tanstack/react-router";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/_main/settings/",
)({
	loader: ({ params }) => {
		throw redirect({
			to: "/workspaces/$workspaceId/settings/general",
			params,
		});
	},
});
