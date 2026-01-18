import { queryCollectionOptions } from "@tanstack/query-db-collection";
import { createCollection } from "@tanstack/react-db";
import type { QueryClient } from "@tanstack/react-query";
import { workspacesServersIndex, workspacesServersStore } from "@/api/sdk.gen";
import type { ServerCreateRequest, ServerResource } from "@/api/types.gen";

export function createServersCollection(
	queryClient: QueryClient,
	workspaceId: string,
) {
	return createCollection(
		queryCollectionOptions({
			id: `servers-${workspaceId}`,
			queryKey: ["workspaces", workspaceId, "servers"],
			queryClient,
			getKey: (item: ServerResource) => item.id,
			queryFn: async (): Promise<ServerResource[]> => {
				const { data } = await workspacesServersIndex({
					path: { workspace: Number(workspaceId) },
					throwOnError: true,
				});
				return data;
			},
			onInsert: async ({ transaction, collection }) => {
				const mutation = transaction.mutations[0];
				const server = mutation.modified as ServerResource &
					ServerCreateRequest;

				const { data } = await workspacesServersStore({
					path: { workspace: Number(workspaceId) },
					body: {
						name: server.name,
						server_provider_id: server.server_provider_id,
						region: server.region,
						server_type: server.server_type,
						host: server.host,
						ssh_user: server.ssh_user,
						port: server.port,
						ssh_key_id: server.ssh_key_id,
					},
					throwOnError: true,
				});

				collection.utils.writeUpdate(data);
				return { refetch: false };
			},
			refetchInterval: 30_000,
		}),
	);
}

export type ServersCollection = ReturnType<typeof createServersCollection>;
