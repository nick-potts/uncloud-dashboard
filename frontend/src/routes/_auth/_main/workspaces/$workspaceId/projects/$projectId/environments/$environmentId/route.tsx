import { eq } from "@tanstack/db";
import { useLiveQuery } from "@tanstack/react-db";
import { createFileRoute, notFound, Outlet } from "@tanstack/react-router";
import { ReactFlowProvider } from "@xyflow/react";
import reactFlowCss from "@xyflow/react/dist/style.css?url";
import { FlowContent } from "./-components/FlowContent";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId",
)({
	component: RouteComponent,
	head: () => ({
		links: [
			{
				rel: "stylesheet",
				href: reactFlowCss,
			},
		],
	}),
	beforeLoad: async ({ params, context: { db, project } }) => {
		// Validate that the environment exists in this project
		const environment = project.environments.find(
			(env: { id: string | number }) =>
				env.id.toString() === params.environmentId,
		);
		if (!environment) {
			throw notFound({});
		}

		// Preload services
		await db.services.preload();

		return { environment };
	},
});

function RouteComponent() {
	const { project } = Route.useRouteContext();
	const { workspaceId, environmentId } = Route.useParams();
	const { db } = Route.useRouteContext();
	const projectId = project.id.toString();

	// Live query for the project to get reactive updates
	useLiveQuery(
		(q) =>
			q
				.from({ project: db.projects })
				.where(({ project }) => eq(project.id, projectId))
				.findOne(),
		[projectId],
	);

	const flowId = "flow-root";

	return (
		<div id={flowId} className="relative">
			<ReactFlowProvider>
				<FlowContent
					db={db}
					workspaceId={workspaceId}
					environmentId={environmentId}
				/>
				<Outlet />
			</ReactFlowProvider>
		</div>
	);
}
