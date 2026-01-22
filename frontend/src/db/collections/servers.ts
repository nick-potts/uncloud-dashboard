import { queryCollectionOptions } from "@tanstack/query-db-collection";
import { createCollection } from "@tanstack/react-db";
import type { QueryClient } from "@tanstack/react-query";
import { liveListServers } from "@/api/sdk.gen";
import type { ServerResource } from "@/api/types.gen";

export function createServersCollection(queryClient: QueryClient) {
	return createCollection(
		queryCollectionOptions({
			id: "servers",
			queryKey: ["live", "servers"],
			queryClient,
			getKey: (item: ServerResource) => item.id,
			queryFn: async (): Promise<ServerResource[]> => {
				const { data } = await liveListServers({ throwOnError: true });
				return data;
			},
			refetchInterval: 30_000,
		}),
	);
}