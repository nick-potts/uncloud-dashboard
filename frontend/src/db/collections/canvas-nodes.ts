import { queryCollectionOptions } from "@tanstack/query-db-collection";
import {
    createCollection,
    type Transaction
} from "@tanstack/react-db";
import type { QueryClient } from "@tanstack/react-query";
import { liveListCanvasNodes, updateCanvasNode } from "@/api/sdk.gen";
import type { CanvasNodeResource } from "@/api/types.gen";

export function createCanvasNodesCollection(queryClient: QueryClient) {
	const canvasCollection =  createCollection(
		queryCollectionOptions({
			id: "canvas-nodes",
			queryKey: ["live", "canvas-nodes"],
			queryClient,
			getKey: (item: CanvasNodeResource) => item.id,
			queryFn: async (): Promise<CanvasNodeResource[]> => {
				const { data } = await liveListCanvasNodes({ throwOnError: true });
				return data;
			},
			refetchInterval: 30_000,
            onUpdate: async ({ transaction }) => {
                    await updateCanvasNodeBackend(transaction, canvasCollection);

                    return { refetch: false }
            }
		}),
	);
    return canvasCollection;
}

export type CanvasNodesCollection = ReturnType<typeof createCanvasNodesCollection>;

export async function updateCanvasNodeBackend(transaction: Transaction<CanvasNodeResource>, collection: CanvasNodesCollection) {
    return await Promise.all(transaction.mutations.map(async (mutation) => {
        const node = mutation.modified as CanvasNodeResource;
        const data = (await updateCanvasNode({
            path: { canvasNode: node.id },
            body: {
                x: node.x,
                y: node.y,
            },
            throwOnError: true,
        })).data
        collection.utils.writeUpsert(data)
    }))
}