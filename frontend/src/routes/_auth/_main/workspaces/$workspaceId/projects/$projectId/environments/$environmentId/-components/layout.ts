import dagre from "@dagrejs/dagre";
import {type Edge, type Node, Position} from "@xyflow/react";

export const getLayoutedElements = (
	nodes: Node[],
	edges: Edge[],
	direction = "TB",
) => {
	const dagreGraph = new dagre.graphlib.Graph().setDefaultEdgeLabel(() => ({}));
	const isHorizontal = direction === "LR";
	dagreGraph.setGraph({ rankdir: direction });

	nodes.forEach((node) => {
		dagreGraph.setNode(node.id, { width: node.width, height: node.height });
	});

	edges.forEach((edge) => {
		dagreGraph.setEdge(edge.source, edge.target);
	});

	dagre.layout(dagreGraph);

	const newNodes = nodes.map((node) => {
		const nodeWithPosition = dagreGraph.node(node.id);
		return {
			...node,
			targetPosition: isHorizontal ? Position.Left : Position.Top,
			sourcePosition: isHorizontal ? Position.Right : Position.Bottom,
			position: {
				x: nodeWithPosition.x - (node.width ?? 0) / 2,
				y: nodeWithPosition.y - (node.height ?? 0) / 2,
			},
		} satisfies Node
	});

	return { nodes: newNodes, edges };
};
