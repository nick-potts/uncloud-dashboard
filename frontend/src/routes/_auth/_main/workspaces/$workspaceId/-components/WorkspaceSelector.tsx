import { useLiveQuery } from "@tanstack/react-db";
import { getRouteApi, Link } from "@tanstack/react-router";
import { ChevronDown, Plus } from "lucide-react";
import Logo from "@/components/Logo";
import { Button } from "@/components/ui/button";
import {
	DropdownMenu,
	DropdownMenuContent,
	DropdownMenuItem,
	DropdownMenuRadioGroup,
	DropdownMenuRadioItem,
	DropdownMenuSeparator,
	DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";

const routeApi = getRouteApi("/_auth/_main/workspaces/$workspaceId");

interface WorkspaceSelectorProps {
	currentWorkspaceId: string;
}

export default function WorkspaceSelector({
	currentWorkspaceId,
}: WorkspaceSelectorProps) {
	const { db } = routeApi.useRouteContext();
	// Get all workspaces
	const { data: workspaces = [] } = useLiveQuery((q) =>
		q.from({ workspace: db.workspaces }),
	);

	const currentWorkspace =
		workspaces.find((w) => w.id === currentWorkspaceId) ||
		workspaces[0] ||
		undefined;

	return (
		<DropdownMenu>
			<DropdownMenuTrigger
				render={
					<Button variant="ghost" className="gap-2 font-semibold">
						<Logo src={currentWorkspace.avatar} name={currentWorkspace.name} />
						<span>{currentWorkspace.name}</span>
						<ChevronDown className="h-4 w-4 opacity-50" />
					</Button>
				}
			/>
			<DropdownMenuContent className="w-72" align="start">
				<div className="px-2 py-1.5">
					<p className="text-xs font-medium text-muted-foreground">
						Select a workspace
					</p>
				</div>
				<DropdownMenuRadioGroup value={currentWorkspaceId}>
					{workspaces.map((workspace) => (
						<Link
							to={"."}
							params={{ workspaceId: workspace.id }}
							key={workspace.id}
						>
							<DropdownMenuRadioItem key={workspace.id} value={workspace.id}>
								<div className="flex items-center gap-2 overflow-hidden">
									<Logo src={workspace.avatar} name={workspace.name} />
									<span className="whitespace-nowrap overflow-hidden text-ellipsis">
										{workspace.name}
									</span>
								</div>
							</DropdownMenuRadioItem>
						</Link>
					))}
				</DropdownMenuRadioGroup>
				<DropdownMenuSeparator />
				<Link to="/new" search={{ workspaceId: undefined, create: true }}>
					<DropdownMenuItem className="gap-2">
						<Plus className="h-4 w-4" />
						Create workspace asdf
					</DropdownMenuItem>
				</Link>
			</DropdownMenuContent>
		</DropdownMenu>
	);
}
