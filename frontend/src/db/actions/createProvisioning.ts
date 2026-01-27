import { createOptimisticAction, type Transaction } from "@tanstack/react-db";
import { createProvisioning } from "@/api/sdk.gen";
import type {
  CreateProvisioningData,
  ProvisioningResource,
} from "@/api/types.gen";
import type { ProvisioningsCollection } from "../collections/provisionings";
import { uuidv7 } from "uuidv7";

type CreateProvisioningParams = Pick<CreateProvisioningData, "path"> & {
  body: Omit<CreateProvisioningData["body"], "id">;
};

export type ProvisioningData = CreateProvisioningParams["body"];

export function createProvisioningAction(
  provisionings: ProvisioningsCollection,
) {
  const action = createOptimisticAction<CreateProvisioningParams>({
    onMutate: ({ path }) => {
      provisionings.insert({
        id: uuidv7(),
        workspace_id: path.workspace,
        status: "pending",
        started_at: null,
        completed_at: null,
        error_message: null,
        logs: {
          connecting: null,
          verifying: null,
          installing: null,
          initializing: { message: "Getting things started", output: [] },
          deploying: null,
          ready: null,
        },
      } satisfies ProvisioningResource);
    },
    mutationFn: async (params, { transaction }) => {
      const results = await Promise.all(
        transaction.mutations
          .filter((m) => m.collection.id === "provisionings")
          .map(async (mutation) => {
            const modified = mutation.modified as ProvisioningResource;
            return createProvisioning({
              path: params.path,
              body: {
                id: modified.id,
                ...params.body,
              },
              throwOnError: true,
            });
          }),
      );

      const data = results[0].data;
      provisionings.utils.writeUpsert(data);
      return data;
    },
  });

  return (params: CreateProvisioningParams) =>
    action(params) as unknown as Transaction<ProvisioningResource>;
}
