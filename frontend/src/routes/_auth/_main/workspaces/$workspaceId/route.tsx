import { createFileRoute, notFound, Outlet } from "@tanstack/react-router";
import Header from "@/components/Header";
import { setSelectedWorkspace } from "@/data/workspace-cookie.ts";

export const Route = createFileRoute("/_auth/_main/workspaces/$workspaceId")({
	component: WorkspaceLayout,
	beforeLoad: async ({ params, context: { db, queryClient } }) => {
		await db.workspaces.preload();
		const workspace = db.workspaces.get(params.workspaceId);

		if (!workspace) {
			await setSelectedWorkspace(null, queryClient, "workspace:beforeLoad");
			throw notFound({});
		}

		return { workspace };
	},
	loader: async ({ params, context: { queryClient }, cause }) => {
		if (cause === "enter") {
			setSelectedWorkspace(
				params.workspaceId,
				queryClient,
				"$workspaceId/route:loader",
			);
		}
	},
});

function WorkspaceLayout() {
	return (
		<div className="min-h-screen min-w-0 w-full flex flex-col">
			<Header />
			<Outlet />
		</div>
	);
}
