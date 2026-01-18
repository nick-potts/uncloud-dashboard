import { createFileRoute, redirect } from "@tanstack/react-router";
import {
	selectedWorkspaceQueryOptions,
	setSelectedWorkspace,
} from "@/data/workspace-cookie";

export const Route = createFileRoute("/_auth/")({
	preload: false,
	loader: async ({ context: { queryClient, db } }) => {
		const lastSelectedWorkspaceId = await queryClient.ensureQueryData(
			selectedWorkspaceQueryOptions(),
		);

		if (lastSelectedWorkspaceId) {
			throw redirect({
				to: "/workspaces/$workspaceId",
				params: { workspaceId: lastSelectedWorkspaceId },
			});
		}

		await db.workspaces.preload();
		const workspaces = db.workspaces.toArray;

		if (workspaces.length === 0) {
			await setSelectedWorkspace(
				null,
				queryClient,
				"_auth/index:no-workspaces",
			);
			throw redirect({
				to: "/new",
				replace: true,
			});
		}

		throw redirect({
			to: "/workspaces/$workspaceId",
			params: { workspaceId: workspaces[0].id },
			replace: true,
		});
	},
});
