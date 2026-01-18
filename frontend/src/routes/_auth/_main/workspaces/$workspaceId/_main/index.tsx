import { eq } from "@tanstack/db";
import { useLiveQuery } from "@tanstack/react-db";
import { createFileRoute, Link } from "@tanstack/react-router";
import {
	Card,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/_main/",
)({
	component: ProjectsPage,
	loader: async ({ context: { db } }) => {
		await db.projects.preload();
	},
});

function ProjectsPage() {
	const { workspaceId } = Route.useParams();
	const { db } = Route.useRouteContext();

	const { data: projects = [] } = useLiveQuery(
		(q) =>
			q
				.from({ project: db.projects })
				.where(({ project }) => eq(project.workspace.id, workspaceId)),
		[workspaceId],
	);

	return (
		<div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
			{projects.map((project) => (
				<Link
					key={project.id}
					to="/workspaces/$workspaceId/projects/$projectId/environments/$environmentId"
					params={{
						workspaceId,
						projectId: project.id.toString(),
						environmentId: project.environments[0]?.id?.toString() ?? "",
					}}
				>
					<Card>
						<CardHeader>
							<CardTitle>{project.name}</CardTitle>
							<CardDescription>
								{project.environments.length}{" "}
								{project.environments.length === 1
									? "environment"
									: "environments"}
							</CardDescription>
						</CardHeader>
					</Card>
				</Link>
			))}
		</div>
	);
}
