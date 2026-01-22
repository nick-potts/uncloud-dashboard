import { eq } from "@tanstack/db";
import { useLiveQuery } from "@tanstack/react-db";
import { getRouteApi, Link } from "@tanstack/react-router";
import { ChevronDown, Circle, Plus } from "lucide-react";
import { Button } from "@/components/ui/button";
import {
	DropdownMenu,
	DropdownMenuContent,
	DropdownMenuItem,
	DropdownMenuSeparator,
	DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";

const routeApi = getRouteApi(
	"/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId",
);

interface ServicesMenuProps {
	environmentId: string;
	workspaceId: string;
	projectId: string;
}

export default function ServicesMenu({
	environmentId,
	workspaceId,
	projectId,
}: ServicesMenuProps) {
	const { db } = routeApi.useRouteContext();

	const { data: services = [] } = useLiveQuery(
		(q) =>
			q
				.from({ service: db.services })
				.where(({ service }) => eq(service.environment_id, environmentId)),
		[environmentId],
	);

	const getStatusColor = (status: string) => {
		switch (status) {
			case "running":
				return "text-green-500";
			case "stopped":
				return "text-muted-foreground";
			case "error":
				return "text-destructive";
			default:
				return "text-muted-foreground";
		}
	};

	return (
		<DropdownMenu>
			<DropdownMenuTrigger
				render={
					<Button variant="ghost" className="gap-1.5 px-2">
						<span>Services</span>
						<span className="text-muted-foreground">({services.length})</span>
						<ChevronDown className="size-4 opacity-50" />
					</Button>
				}
			/>
			<DropdownMenuContent className="w-64" align="start">
				<div className="px-2 py-1.5">
					<p className="text-xs font-medium text-muted-foreground">
						Services in this environment
					</p>
				</div>
				{services.length === 0 ? (
					<div className="px-2 py-4 text-center text-sm text-muted-foreground">
						No services yet
					</div>
				) : (
					services.map((service) => (
						<Link
							to="/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId"
							params={{
								workspaceId,
								projectId,
								environmentId,
								serviceId: service.id,
							}}
							key={service.id}
						>
							<DropdownMenuItem className="gap-2">
								<Circle
									className={`size-2 fill-current ${getStatusColor(service.status)}`}
								/>
								<span className="whitespace-nowrap overflow-hidden text-ellipsis flex-1">
									{service.name}
								</span>
								<span className="text-xs text-muted-foreground capitalize">
									{service.status}
								</span>
							</DropdownMenuItem>
						</Link>
					))
				)}
				<DropdownMenuSeparator />
				<DropdownMenuItem
					className="gap-2"
					onClick={() => {
						window.dispatchEvent(
							new CustomEvent("reactflow-contextmenu", {
								detail: { clientX: window.innerWidth / 2, clientY: window.innerHeight / 2 },
							}),
						);
					}}
				>
					<Plus className="size-4" />
					Add Service
				</DropdownMenuItem>
			</DropdownMenuContent>
		</DropdownMenu>
	);
}