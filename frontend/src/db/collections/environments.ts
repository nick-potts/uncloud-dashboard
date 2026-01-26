import { queryCollectionOptions } from "@tanstack/query-db-collection";
import { createCollection } from "@tanstack/react-db";
import type { QueryClient } from "@tanstack/react-query";
import { liveListEnvironments } from "@/api/sdk.gen";
import type { EnvironmentResource } from "@/api/types.gen";

export function createEnvironmentsCollection(queryClient: QueryClient) {
  return createCollection(
    queryCollectionOptions({
      id: "environments",
      queryKey: ["live", "environments"],
      queryClient,
      getKey: (item: EnvironmentResource) => item.id,
      queryFn: async (): Promise<EnvironmentResource[]> => {
        const { data } = await liveListEnvironments({ throwOnError: true });
        return data;
      },
      refetchInterval: 30_000,
    }),
  );
}
export type EnvironmentCollection = ReturnType<
  typeof createEnvironmentsCollection
>;
