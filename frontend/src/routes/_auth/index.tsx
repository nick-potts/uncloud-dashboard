import { createFileRoute, redirect } from "@tanstack/react-router";
import { getCurrentUserOptions } from "@/api/@tanstack/react-query.gen";

export const Route = createFileRoute("/_auth/")({
	preload: false,
	loader: async ({ context: { queryClient, db } }) => {
		const user = await queryClient.ensureQueryData(getCurrentUserOptions());

		if (user.default_workspace_id) {
			throw redirect({
				to: "/workspaces/$workspaceId",
				params: { workspaceId: user.default_workspace_id.toString() },
                replace: true,
			});
		}

		await db.workspaces.preload();
		const workspaces = db.workspaces.toArray;

		if (workspaces.length === 0) {
            throw redirect({
                to: '/workspaces/new',
                replace: true,
            })
		}

		throw redirect({
			to: "/workspaces/$workspaceId",
			params: { workspaceId: workspaces[0].id },
			replace: true,
		});
	},
});
