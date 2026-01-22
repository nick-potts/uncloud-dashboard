import { queryCollectionOptions } from "@tanstack/query-db-collection";
import { createCollection } from "@tanstack/react-db";
import type { QueryClient } from "@tanstack/react-query";
import { liveListSshKeys } from "@/api/sdk.gen";
import type { SshKeyResource } from "@/api/types.gen";

export function createSshKeysCollection(queryClient: QueryClient) {
	return createCollection(
		queryCollectionOptions({
			id: "ssh-keys",
			queryKey: ["live", "ssh-keys"],
			queryClient,
			getKey: (item: SshKeyResource) => item.id,
			queryFn: async (): Promise<SshKeyResource[]> => {
				const { data } = await liveListSshKeys({ throwOnError: true });
				return data;
			},
			refetchInterval: 30_000,
		}),
	);
}

