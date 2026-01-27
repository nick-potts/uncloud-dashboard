import { createFileRoute } from "@tanstack/react-router";
import { useLiveSuspenseQuery } from "@tanstack/react-db";
import { eq } from "@tanstack/react-db";
import { Separator } from "@/components/ui/separator.tsx";
import {
	FieldGroup,
	FieldLegend,
	FieldSet,
} from "@/components/ui/field.tsx";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId/_loading/settings",
)({
	component: RouteComponent,
});

function RouteComponent() {
	const { db } = Route.useRouteContext();
	const { serviceId } = Route.useParams();

	const { data: service } = useLiveSuspenseQuery(
		(q) =>
			q
				.from({ service: db.services })
				.where(({ service }) => eq(service.id, serviceId))
				.findOne(),
		[serviceId],
	);

	return (
		<div className="space-y-8">
			<FieldSet>
				<FieldLegend>Source</FieldLegend>
				<FieldGroup></FieldGroup>
			</FieldSet>

			<Separator />

			<FieldSet>
				<FieldLegend>Networking</FieldLegend>
				<FieldGroup></FieldGroup>
			</FieldSet>
		</div>
	);
}
