import type { Node } from "@xyflow/react";
import type { ServiceResource } from "@/api";
import { ServiceNode } from "./ServiceNode";
import { LoadingNode } from "./LoadingNode";

// Node types
export type ServiceNodeType = Node<{ service: ServiceResource }, "service">;
export type LoadingNodeType = Node<Record<string, never>, "loading">;

export type CanvasNodeType = ServiceNodeType | LoadingNodeType;

// Node registry
export const nodeTypes = {
  service: ServiceNode,
  loading: LoadingNode,
} as const;

// Loading node constant for pending state
export const LOADING_NODE: LoadingNodeType = {
  id: "loading-placeholder",
  type: "loading",
  position: { x: 0, y: 0 },
  data: {},
};
