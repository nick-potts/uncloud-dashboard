import { queryCollectionOptions } from "@tanstack/query-db-collection";
import { createCollection } from "@tanstack/react-db";
import type { QueryClient } from "@tanstack/react-query";
import { liveListProvisionings } from "@/api/sdk.gen";
import type { ProvisioningResource } from "@/api/types.gen";

export function createProvisioningsCollection(queryClient: QueryClient) {
  return createCollection(
    queryCollectionOptions({
      id: "provisionings",
      queryKey: ["live", "provisionings"],
      queryClient,
      getKey: (item: ProvisioningResource) => item.id,
      queryFn: async (): Promise<ProvisioningResource[]> => {
        const { data } = await liveListProvisionings({ throwOnError: true });
        return data;
      },
    }),
  );
}

export type ProvisioningsCollection = ReturnType<
  typeof createProvisioningsCollection
>;
