import { eq } from "@tanstack/db";
import { useLiveQuery } from "@tanstack/react-db";
import { useNavigate, useParams } from "@tanstack/react-router";
import {
	Background,
	Controls,
	type Edge,
	type Node,
	Panel,
	ReactFlow,
} from "@xyflow/react";
import { Settings } from "lucide-react";
import { Button } from "@/components/ui/button";
import type { DB } from "@/db";
import { getLayoutedElements } from "./layout";
import { nodeTypes } from "./ServiceNode";

interface FlowContentProps {
	db: DB;
	workspaceId: string;
	environmentId: string;
}

export function FlowContent({
	db,
	workspaceId,
	environmentId,
}: FlowContentProps) {
	const navigate = useNavigate();
	const params = useParams({ strict: false });
	const projectId = params.projectId as string;

	const { data: services = [] } = useLiveQuery(
		(q) =>
			q
				.from({ service: db.services })
				.where(({ service }) => eq(service.environment_id, environmentId)),
		[environmentId],
	);

	// Compute layout directly from services - no intermediate state
	const { nodes: layoutedNodes, edges } = (() => {
		const serviceNodes: Node[] = services.map((service) => ({
			id: service.id.toString(),
			type: "service",
			position: { x: 0, y: 0 },
			data: { label: service.name || `Service ${service.id}` },
		}));
		const serviceEdges: Edge[] = [];
		return getLayoutedElements(serviceNodes, serviceEdges, "LR");
	})();

	const onNodeClick = (_event: React.MouseEvent, node: Node) => {
		navigate({
			to: "/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId",
			params: {
				workspaceId,
				projectId,
				environmentId,
				serviceId: node.id,
			},
		});
	};

	return (
		<div style={{ width: "100vw", height: "100vh" }}>
			<ReactFlow
                colorMode={'dark'}
				key={services.map((s) => s.id).join(",")}
				nodes={layoutedNodes}
				edges={edges}
				nodeTypes={nodeTypes}
				onNodeClick={onNodeClick}
				onPaneContextMenu={(event) => {
					event.preventDefault();
					window.dispatchEvent(
						new CustomEvent("reactflow-contextmenu", {
							detail: { clientX: event.clientX, clientY: event.clientY },
						}),
					);
				}}
				nodesDraggable={false}
				nodesConnectable={false}
				elementsSelectable={true}
				connectOnClick={false}
				fitView
				width={1920}
				height={1080}
			>
				<Background />
				<Controls style={{ backgroundColor: 'black' }} />
				{/*<Panel position="top-left">*/}
				{/*	<div className="flex items-center h-14 px-4 bg-background/80 backdrop-blur-sm border-b border-border/50 rounded-br-lg">*/}
				{/*	*/}
				{/*	</div>*/}
				{/*</Panel>*/}
				<Panel position="top-right">
					<div className="flex items-center gap-2 h-14 px-4 bg-background/80 backdrop-blur-sm border-b border-border/50 rounded-bl-lg">
						<Button variant="ghost" size="icon" className="size-9">
							<Settings className="size-5" />
						</Button>
					</div>
				</Panel>
			</ReactFlow>
		</div>
	);
}
