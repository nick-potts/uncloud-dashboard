import { queryCollectionOptions } from "@tanstack/query-db-collection";
import { createCollection } from "@tanstack/react-db";
import type { QueryClient } from "@tanstack/react-query";
import { liveListWorkspaces } from "@/api/sdk.gen";
import type { WorkspaceResource } from "@/api/types.gen";

export function createWorkspacesCollection(queryClient: QueryClient) {
	return createCollection(
		queryCollectionOptions({
			id: "workspaces",
			queryKey: ["live", "workspaces"],
			queryClient,
			getKey: (item: WorkspaceResource) => item.id,
			queryFn: async (): Promise<WorkspaceResource[]> => {
				const { data } = await liveListWorkspaces({ throwOnError: true });
				return data;
			},
			refetchInterval: 30_000,
		}),
	);
}

export type WorkspacesCollection = ReturnType<typeof createWorkspacesCollection>;
