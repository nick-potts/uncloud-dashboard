import { createFileRoute } from "@tanstack/react-router";
import { Box, Database, GitBranch, Layers, Terminal } from "lucide-react";
import { useEffect, useState } from "react";
import { submitAction } from "@/lib/submit-action";
import {
	DropdownMenu,
	DropdownMenuContent,
	DropdownMenuGroup,
	DropdownMenuItem,
	DropdownMenuLabel,
} from "@/components/ui/dropdown-menu";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/",
)({
	component: RouteComponent,
});

function RouteComponent() {
	const { workspaceId, projectId, environmentId } = Route.useParams();
	const { db } = Route.useRouteContext();

	const [menuOpen, setMenuOpen] = useState(false);
	const [menuPosition, setMenuPosition] = useState({ x: 0, y: 0 });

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

	const handleCreateBlankService = () => {
		submitAction(
			() =>
				db.actions.createService({
					path: { environment: environmentId },
					body: { workspace_id: workspaceId, project_id: projectId },
				}),
			null,
			{ optimistic: true },
		);
		setMenuOpen(false);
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
					<DropdownMenuItem onClick={() => console.log("GitHub Repo")}>
						<GitBranch />
						GitHub Repo
					</DropdownMenuItem>
					<DropdownMenuItem onClick={() => console.log("Template")}>
						<Layers />
						Template
					</DropdownMenuItem>
					<DropdownMenuItem onClick={() => console.log("Database")}>
						<Database />
						Database
					</DropdownMenuItem>
					<DropdownMenuItem onClick={() => console.log("Docker Image")}>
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
