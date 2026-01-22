import { createFileRoute, useRouter } from "@tanstack/react-router";
import { ArrowRight } from "lucide-react";
import { useTransition } from "react";
import { CommandInput, CommandItem } from "@/components/ui/command";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects/new/",
)({
	component: RouteComponent,
});

function RouteComponent() {
	const { db } = Route.useRouteContext();
	const { workspaceId } = Route.useParams();
	const nav = Route.useNavigate();
	const router = useRouter();
	const [isPending, startTransition] = useTransition();

	const createProject = () => {
		startTransition(async () => {
			const project = await db.actions.createProject({
				path: { workspace: Number(workspaceId) },
			});
			await router.invalidate();

			await nav({
				to: "/workspaces/$workspaceId/projects/$projectId/environments/$environmentId",
				params: {
					workspaceId: project.workspace.id.toString(),
					projectId: project.id.toString(),
					environmentId: project.default_environment.id.toString(),
				},
			});
		});
	};

	return (
		<>
			<CommandInput placeholder="What would you like to deploy today?" />
			<Route.Link to="./git">
				<CommandItem>
					GitHub Repository
					<ArrowRight />
				</CommandItem>
			</Route.Link>
			<Route.Link to="./database">
				<CommandItem>
					Database
					<ArrowRight />
				</CommandItem>
			</Route.Link>
			<Route.Link to="./template">
				<CommandItem>
					Template
					<ArrowRight />
				</CommandItem>
			</Route.Link>
			<Route.Link to="./image">
				<CommandItem>
					Docker Image
					<ArrowRight />
				</CommandItem>
			</Route.Link>
			<CommandItem onSelect={createProject} disabled={isPending}>
				Empty Project
			</CommandItem>
		</>
	);
}
