import { createOptimisticAction, type Transaction } from "@tanstack/react-db";
import { createService, destroyService, storeCanvasNode } from "@/api/sdk.gen";
import type {
  CanvasNodeResource,
  ServiceResource,
} from "@/api/types.gen";
import type { CanvasNodesCollection } from "../collections/canvas-nodes";
import type { ServicesCollection } from "../collections/services";
import { uuidv7 } from "uuidv7";
import generateRandomName from "adjective-noun-generator";
import { NODE_DIMENSIONS } from "@/routes/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/-constants/node-dimensions";

type CreateServiceParams = {
  service: {
      id?: string;
      environment_id: string;
      project_id: string;
      workspace_id: string;
      name?: string;
  }
  canvas: {
    x: number;
    y: number;
  };
};

export function createServiceAction(
  services: ServicesCollection,
  canvasNodes: CanvasNodesCollection,
) {
  const action = createOptimisticAction<CreateServiceParams>({
    onMutate: ({ service, canvas }) => {
      const serviceId = service.id ?? uuidv7();
      const canvasNodeId = uuidv7();

      // Insert service optimistically
      services.insert({
        id: serviceId,
          ...service,
        name:
          service.name ?? generateRandomName({ separator: "-", caseStyle: "lower" }),
        status: "pending",
        schema: {},
        created_at: null,
        updated_at: null,
      } satisfies ServiceResource);

      // Insert canvas node optimistically
      canvasNodes.insert({
        id: canvasNodeId,
          type: 'service',
        canvasable_id: serviceId,
        x: Math.round(canvas.x),
        y: Math.round(canvas.y),
        width: NODE_DIMENSIONS.service.width,
        height: NODE_DIMENSIONS.service.height,
        created_at: null,
        updated_at: null,
      } satisfies CanvasNodeResource);
    },
    mutationFn: async (params, { transaction }) => {
      // Persist service to server
      const serviceResults = await Promise.all(
        transaction.mutations
          .filter((m) => m.collection.id === "services")
          .map(async (mutation) => {
            const modified = mutation.modified as ServiceResource;
            return createService({
              path: {
                  environment: params.service.environment_id
              },
              body: {
                id: modified.id,
                environment_id: modified.environment_id,
                name: modified.name,
              },
              throwOnError: true,
            });
          }),
      );

      const serviceData = serviceResults[0].data;
      services.utils.writeUpsert(serviceData);

      // Persist canvas node to server, rollback service if it fails
      try {
        const canvasNodeResults = await Promise.all(
          transaction.mutations
            .filter((m) => m.collection.id === "canvas-nodes")
            .map(async (mutation) => {
              const modified = mutation.modified as CanvasNodeResource;
              return storeCanvasNode({
                path: { service: serviceData.id },
                body: {
                  id: modified.id,
                  x: modified.x,
                    y: modified.y,
                },
                throwOnError: true,
              });
            }),
        );

        const canvasNodeData = canvasNodeResults[0].data;
        canvasNodes.utils.writeUpsert(canvasNodeData);

        return serviceData;
      } catch (error) {
        // Rollback: delete the service we just created
        await destroyService({
          path: { service: serviceData.id },
          throwOnError: true,
        });
        throw error;
      }
    },
  });

  return (params: CreateServiceParams) =>
    action(params) as unknown as Transaction<ServiceResource>;
}
