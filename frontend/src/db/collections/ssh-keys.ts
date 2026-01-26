import { queryCollectionOptions } from "@tanstack/query-db-collection";
import { createCollection } from "@tanstack/react-db";
import type { QueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { deleteSshKey, liveListSshKeys } from "@/api/sdk.gen";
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
      onDelete: async ({ transaction }) => {
        try {
          await Promise.all(
            transaction.mutations.map((mutation) =>
              deleteSshKey({
                path: { sshKey: Number(mutation.key) },
                throwOnError: true,
              }),
            ),
          );
        } catch (error) {
          toast.error("Failed to delete SSH key");
          throw error;
        }
      },
    }),
  );
}

export type SshKeysCollection = ReturnType<typeof createSshKeysCollection>;
