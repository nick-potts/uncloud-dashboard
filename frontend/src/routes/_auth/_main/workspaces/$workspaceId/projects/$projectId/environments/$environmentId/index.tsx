import { eq } from "@tanstack/db";
import { useLiveQuery } from "@tanstack/react-db";
import { createFileRoute } from "@tanstack/react-router";
import { useReactFlow } from "@xyflow/react";
import { Box, Database, GitBranch, Layers, Terminal } from "lucide-react";
import { useEffect, useState } from "react";
import { uuidv7 } from "uuidv7";
import {
	DropdownMenu,
	DropdownMenuContent,
	DropdownMenuGroup,
	DropdownMenuItem,
	DropdownMenuLabel,
} from "@/components/ui/dropdown-menu";
import { submitAction } from "@/lib/submit-action";
import { NODE_DIMENSIONS } from "./-constants/node-dimensions";
import { findPlacement } from "./-utils/node-placement";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/",
)({
	component: RouteComponent,
});

function RouteComponent() {
	const { workspaceId, projectId, environmentId } = Route.useParams();
	const { db } = Route.useRouteContext();
	const navigate = Route.useNavigate();
	const { screenToFlowPosition } = useReactFlow();

	const [menuOpen, setMenuOpen] = useState(false);
	const [menuPosition, setMenuPosition] = useState({ x: 0, y: 0 });

	// Query existing canvas nodes for placement calculations
	const { data: canvasNodes = [] } = useLiveQuery(
		(q) =>
			q
				.from({ node: db.canvasNodes })
				.innerJoin(
					{ service: db.services },
					({ node, service }) => eq(node.canvasable_id, service.id),
				)
				.where(({ service }) => eq(service.environment_id, environmentId)),
		[environmentId],
	);

	useEffect(() => {
		const handleContextMenu = (event: CustomEvent) => {
			setMenuPosition({ x: event.detail.clientX, y: event.detail.clientY });
			setMenuOpen(true);
		};

		window.addEventListener(
			"reactflow-contextmenu",
			handleContextMenu as EventListener,
		);
		return () =>
			window.removeEventListener(
				"reactflow-contextmenu",
				handleContextMenu as EventListener,
			);
	}, []);

	const handleCreateBlankService = async () => {
		// Convert screen position to flow position
		const flowPosition = screenToFlowPosition({
			x: menuPosition.x,
			y: menuPosition.y,
		});

		// Find placement that doesn't overlap existing nodes
		const existingRects = canvasNodes.map(({ node }) => ({
			x: node.x,
			y: node.y,
			width: node.width,
			height: node.height,
		}));
		const placement = findPlacement(flowPosition, NODE_DIMENSIONS.service, existingRects);

		// Generate ID upfront so we can navigate immediately (optimistic)
		const serviceId = uuidv7();

		await submitAction(
			() =>
				db.actions.createService({
					service: {
						id: serviceId,
						project_id: projectId,
						environment_id: environmentId,
						workspace_id: workspaceId,
					},
					canvas: {
						x: Math.round(placement.x),
						y: Math.round(placement.y),
					},
				}),
			null,
			{ optimistic: true },
		);

		setMenuOpen(false);

		void navigate({
			to: "/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId",
			params: {
				workspaceId,
				projectId,
				environmentId,
				serviceId,
			},
		});
	};

	return (
		<DropdownMenu
			open={menuOpen}
			onOpenChange={(open: boolean) => setMenuOpen(open)}
		>
			<DropdownMenuContent
				style={{
					position: "fixed",
					top: menuPosition.y,
					left: menuPosition.x,
					width: 200,
				}}
			>
				<DropdownMenuGroup>
					<DropdownMenuLabel>Add New Service</DropdownMenuLabel>
					<DropdownMenuItem disabled onClick={() => console.log("GitHub Repo")}>
						<GitBranch />
						GitHub Repo
					</DropdownMenuItem>
					<DropdownMenuItem disabled onClick={() => console.log("Template")}>
						<Layers />
						Template
					</DropdownMenuItem>
					<DropdownMenuItem disabled onClick={() => console.log("Database")}>
						<Database />
						Database
					</DropdownMenuItem>
					<DropdownMenuItem disabled onClick={() => console.log("Docker Image")}>
						<Box />
						Docker Image
					</DropdownMenuItem>
					<DropdownMenuItem onClick={handleCreateBlankService}>
						<Terminal />
						Empty Service
					</DropdownMenuItem>
				</DropdownMenuGroup>
			</DropdownMenuContent>
		</DropdownMenu>
	);
}
