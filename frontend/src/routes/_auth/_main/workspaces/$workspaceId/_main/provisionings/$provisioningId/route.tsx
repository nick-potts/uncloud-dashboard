import { createFileRoute, notFound, Outlet } from "@tanstack/react-router";
import { PageHeader } from "@/components/PageHeader";
import { Badge } from "@/components/ui/badge";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/_main/provisionings/$provisioningId",
)({
	beforeLoad: async ({ params, context: { db } }) => {
		await db.provisionings.preload();
		const provisioning = db.provisionings.get(params.provisioningId);
		if (!provisioning) throw notFound({});
		return { provisioning };
	},
	component: ProvisioningLayout,
});

function ProvisioningLayout() {
	const { workspaceId } = Route.useParams();
	const { provisioning } = Route.useRouteContext();

	return (
		<div className="space-y-6">
			<PageHeader
				title="Provisioning"
				description="Server provisioning in progress"
				to="/workspaces/$workspaceId/servers"
				params={{ workspaceId }}
				actions={<StatusBadge status={provisioning.status} />}
			/>
			<Outlet />
		</div>
	);
}

function StatusBadge({ status }: { status: string }) {
	switch (status) {
		case "completed":
			return <Badge variant="default">Completed</Badge>;
		case "failed":
			return <Badge variant="destructive">Failed</Badge>;
		case "running":
			return <Badge variant="secondary">Running</Badge>;
		default:
			return <Badge variant="outline">Pending</Badge>;
	}
}
