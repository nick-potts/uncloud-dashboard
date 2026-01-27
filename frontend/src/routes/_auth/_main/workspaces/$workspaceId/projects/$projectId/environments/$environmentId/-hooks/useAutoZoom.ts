import { useMatch } from "@tanstack/react-router";
import {useReactFlow, useViewport} from "@xyflow/react";
import { useEffect, useRef } from "react";
import type { CanvasNodeType } from "../-components/nodes";

export function useAutoZoom(nodes: CanvasNodeType[]) {
  const flow = useReactFlow();
  const prevServiceId = useRef<string | null>(null);

  const serviceMatch = useMatch({
    from: "/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId",
    shouldThrow: false,
  });

  const currentServiceId = serviceMatch?.params.serviceId ?? null;

  useEffect(() => {
      const zoomLevel = 1.5;
      const currentZoom = flow.getViewport().zoom;

    if (nodes.length === 0) return;
    if (prevServiceId.current === currentServiceId && currentZoom ===zoomLevel) return;

    if (currentServiceId) {
      // Zoom in to service node
      const node = nodes.find(
        (n) => n.type === "service" && n.data?.service?.id === currentServiceId,
      );
      if (node) {
        const x = node.position.x + 378; // offset for drawer
        flow.setCenter(x, node.position.y, { duration: 300, zoom: zoomLevel });
        console.log(node, currentServiceId)
      }
    } else if (prevServiceId.current) {
      // Leaving service route → zoom out
      flow.fitView({ duration: 300 });
    }

    prevServiceId.current = currentServiceId;
  }, [currentServiceId, flow, nodes]);
}
