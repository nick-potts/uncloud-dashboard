import { createOptimisticAction, Transaction } from "@tanstack/react-db";
import { createService } from "@/api/sdk.gen";
import type { CreateServiceData, ServiceResource } from "@/api/types.gen";
import type { ServicesCollection } from "../collections/services";
import { uuidv7 } from "uuidv7";
import generateRandomName from "adjective-noun-generator";

type CreateServiceParams = Pick<CreateServiceData, "path"> & {
  body: Omit<CreateServiceData["body"], "environment_id"> & {
    workspace_id: string;
    project_id: string;
  };
};

export function createServiceAction(services: ServicesCollection) {
  const action = createOptimisticAction<CreateServiceParams>({
    onMutate: ({ path, body }) => {
      services.insert({
        id: uuidv7(),
        environment_id: path.environment,
        workspace_id: body.workspace_id,
        project_id: body.project_id,
        name: body.name ?? generateRandomName({ separator: "-", caseStyle: "lower" }),
        status: "pending",
        schema: [],
        created_at: null,
        updated_at: null,
      } satisfies ServiceResource);
    },
    mutationFn: async (params, { transaction }) => {
      const results = await Promise.all(
        transaction.mutations
          .filter((m) => m.collection.id === "services")
          .map(async (mutation) => {
            const modified = mutation.modified as ServiceResource;
            return createService({
              path: params.path,
              body: {
                environment_id: modified.environment_id,
                name: modified.name,
              },
              throwOnError: true,
            });
          }),
      );

      const data = results[0].data;
      services.utils.writeUpsert(data);
      return data;
    },
  });

  return (params: CreateServiceParams) =>
    action(params) as unknown as Transaction<ServiceResource>;
}
