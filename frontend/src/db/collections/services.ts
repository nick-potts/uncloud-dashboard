import { queryCollectionOptions } from "@tanstack/query-db-collection";
import { createCollection } from "@tanstack/react-db";
import type { QueryClient } from "@tanstack/react-query";
import { liveListServices } from "@/api/sdk.gen";
import type { ServiceResource } from "@/api/types.gen";

export function createServicesCollection(queryClient: QueryClient) {
	return createCollection(
		queryCollectionOptions({
			id: "services",
			queryKey: ["live", "services"],
			queryClient,
			getKey: (item: ServiceResource) => item.id,
			queryFn: async (): Promise<ServiceResource[]> => {
				const { data } = await liveListServices({ throwOnError: true });
				return data;
			},
			refetchInterval: 30_000,
		}),
	);
}

export type ServicesCollection = ReturnType<typeof createServicesCollection>;
