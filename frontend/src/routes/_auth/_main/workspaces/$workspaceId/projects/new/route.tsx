import { createFileRoute, Outlet } from "@tanstack/react-router";
import { Command, CommandList } from "@/components/ui/command";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects/new",
)({
	component: RouteComponent,
});

function RouteComponent() {
	return (
		<div>
			<p>New project</p>
			<p>Let's deploy your first service to production</p>

			<Command className="max-w-xs mx-auto">
				<CommandList>
					<Outlet />
				</CommandList>
			</Command>
		</div>
	);
}
