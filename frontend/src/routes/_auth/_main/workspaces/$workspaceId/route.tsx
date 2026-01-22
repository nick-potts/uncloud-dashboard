import { createFileRoute, notFound, Outlet } from "@tanstack/react-router";

export const Route = createFileRoute("/_auth/_main/workspaces/$workspaceId")({
	component: WorkspaceLayout,
	beforeLoad: async ({ params, context: { db } }) => {
		await db.workspaces.preload();
		const workspace = db.workspaces.get(params.workspaceId);

		if (!workspace) {
			throw notFound({});
		}

		return { workspace };
	},
});

function WorkspaceLayout() {
	return (
		<div className="min-h-screen min-w-0 w-full flex flex-col">
			<Outlet />
		</div>
	);
}
