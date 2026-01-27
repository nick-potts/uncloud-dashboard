import { useEffect, useState } from "react";
import { Copy, Settings, Trash2 } from "lucide-react";
import {
	DropdownMenu,
	DropdownMenuContent,
	DropdownMenuGroup,
	DropdownMenuItem,
	DropdownMenuLabel,
	DropdownMenuSeparator,
} from "@/components/ui/dropdown-menu";
import type { CanvasNodeType } from "./nodes";

interface NodeContextMenuState {
	open: boolean;
	position: { x: number; y: number };
	node: CanvasNodeType | null;
}

export function NodeContextMenu() {
	const [menu, setMenu] = useState<NodeContextMenuState>({
		open: false,
		position: { x: 0, y: 0 },
		node: null,
	});

	useEffect(() => {
		const handleNodeContextMenu = (event: CustomEvent) => {
			setMenu({
				open: true,
				position: { x: event.detail.clientX, y: event.detail.clientY },
				node: event.detail.node,
			});
		};

		window.addEventListener(
			"reactflow-node-contextmenu",
			handleNodeContextMenu as EventListener,
		);
		return () =>
			window.removeEventListener(
				"reactflow-node-contextmenu",
				handleNodeContextMenu as EventListener,
			);
	}, []);

	const handleDelete = () => {
		if (!menu.node) return;
		console.log("Delete node:", menu.node.id);
		setMenu((prev) => ({ ...prev, open: false }));
	};

	const handleDuplicate = () => {
		if (!menu.node) return;
		console.log("Duplicate node:", menu.node.id);
		setMenu((prev) => ({ ...prev, open: false }));
	};

	const handleSettings = () => {
		if (!menu.node) return;
		console.log("Settings for node:", menu.node.id);
		setMenu((prev) => ({ ...prev, open: false }));
	};

	const getNodeLabel = () => {
		if (!menu.node) return "Node";
		if (menu.node.type === "service" && menu.node.data?.service) {
			return menu.node.data.service.name || "Service";
		}
		return "Node";
	};

	return (
		<DropdownMenu
			open={menu.open}
			onOpenChange={(open: boolean) => setMenu((prev) => ({ ...prev, open }))}
		>
			<DropdownMenuContent
				style={{
					position: "fixed",
					top: menu.position.y,
					left: menu.position.x,
					width: 180,
				}}
			>
				<DropdownMenuGroup>
					<DropdownMenuLabel>{getNodeLabel()}</DropdownMenuLabel>
					<DropdownMenuItem onClick={handleSettings}>
						<Settings />
						Settings
					</DropdownMenuItem>
					<DropdownMenuItem onClick={handleDuplicate}>
						<Copy />
						Duplicate
					</DropdownMenuItem>
					<DropdownMenuSeparator />
					<DropdownMenuItem onClick={handleDelete} className="text-destructive">
						<Trash2 />
						Delete
					</DropdownMenuItem>
				</DropdownMenuGroup>
			</DropdownMenuContent>
		</DropdownMenu>
	);
}
