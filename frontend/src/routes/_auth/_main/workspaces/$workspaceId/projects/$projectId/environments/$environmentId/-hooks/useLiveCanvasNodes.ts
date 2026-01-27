import { useEffect, useState } from "react";
import { debounceStrategy, eq } from "@tanstack/db";
import { useLiveSuspenseQuery, usePacedMutations } from "@tanstack/react-db";
import {
  applyNodeChanges,
  type Edge,
  type NodeChange,
  type OnNodeDrag,
  type OnNodesChange,
} from "@xyflow/react";
import type { CanvasNodeResource } from "@/api";
import type { DB } from "@/db";
import { updateCanvasNodeBackend } from "@/db/collections/canvas-nodes";
import type { CanvasNodeType } from "../-components/nodes";

type NodeMutation =
  | { type: "position"; id: string; x: number; y: number }
  | { type: "dimensions"; id: string; width: number; height: number };

interface UseLiveCanvasNodesProps {
  db: DB;
  environmentId: string;
  selectedServiceId?: string | null;
}

interface UseLiveCanvasNodesReturn {
  nodes: CanvasNodeType[];
  edges: Edge[];
  onNodesChange: OnNodesChange<CanvasNodeType>;
  onEdgesChange: () => void;
  onNodeDragStop: OnNodeDrag<CanvasNodeType>;
}

export function useLiveCanvasNodes({
  db,
  environmentId,
  selectedServiceId,
}: UseLiveCanvasNodesProps): UseLiveCanvasNodesReturn {
  // TanStack DB is the source of truth for persisted data
  const { data: liveNodes } = useLiveSuspenseQuery(
    (q) =>
      q
        .from({ node: db.canvasNodes })
        .innerJoin(
          { service: db.services },
          ({ node, service }) => eq(node.canvasable_id, service.id),
        )
        .where(({ service }) => eq(service.environment_id, environmentId))
        .select(({ service, node }) => ({
          id: node.id,
          type: "service" as const,
          position: { x: node.x, y: node.y },
          width: node.width,
          height: node.height,
          data: { service },
        })),
    [environmentId],
  );

  // Local state for React Flow internal state (dragging, selection, position during drag)
  const [localNodeMap, setLocalNodeMap] = useState<Map<string, CanvasNodeType>>(
    () => new Map(liveNodes.map((node) => [node.id, node])),
  );

  // Sync localNodeMap when liveNodes changes (add new, remove deleted)
  useEffect(() => {
    setLocalNodeMap((prev) => {
      const liveIds = new Set(liveNodes.map((n) => n.id));
      const changes: NodeChange<CanvasNodeType>[] = [];

      // Add new nodes from live
      for (const node of liveNodes) {
        if (!prev.has(node.id)) {
          changes.push({ type: "add", item: node });
        }
      }

      // Remove nodes no longer in live
      for (const id of prev.keys()) {
        if (!liveIds.has(id)) {
          changes.push({ type: "remove", id });
        }
      }

      if (changes.length === 0) return prev;

      const updated = applyNodeChanges(changes, Array.from(prev.values()));
      return new Map(updated.map((node) => [node.id, node]));
    });
  }, [liveNodes]);

  // Merge live data with local state - live wins except position during drag
  const nodes = liveNodes.map((node) => {
    const localNode = localNodeMap.get(node.id);
    return {
      ...localNode,
      ...node,
      position: localNode?.dragging ? localNode.position : node.position,
      selected: node.type === "service" && node.data.service.id === selectedServiceId,
    };
  });

  const mutateNode = usePacedMutations<NodeMutation, CanvasNodeResource>({
    onMutate: (mutation) => {
      if (mutation.type === "position") {
        db.canvasNodes.update(mutation.id, (draft) => {
          draft.x = Math.round(mutation.x);
          draft.y = Math.round(mutation.y);
        });
      } else if (mutation.type === "dimensions") {
        db.canvasNodes.update(mutation.id, (draft) => {
          draft.width = Math.round(mutation.width);
          draft.height = Math.round(mutation.height);
        });
      }
    },
    mutationFn: async ({ transaction }) => {
      await updateCanvasNodeBackend(transaction, db.canvasNodes);
    },
    strategy: debounceStrategy({ wait: 500, trailing: true }),
  });

  const onNodesChange: OnNodesChange<CanvasNodeType> = (changes) => {
    setLocalNodeMap((prev) => {
      const updated = applyNodeChanges(changes, Array.from(prev.values()));
      return new Map(updated.map((node) => [node.id, node]));
    });
  };

  const onEdgesChange = () => {
    // no-op for now
  };

  const onNodeDragStop: OnNodeDrag<CanvasNodeType> = (_event, node) => {
    mutateNode({
      type: "position",
      id: node.id,
      x: node.position.x,
      y: node.position.y,
    });
  };

  return {
    nodes,
    edges: [],
    onNodesChange,
    onEdgesChange,
    onNodeDragStop,
  };
}
