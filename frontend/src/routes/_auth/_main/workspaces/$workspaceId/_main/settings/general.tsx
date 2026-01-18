import { eq } from "@tanstack/db";
import { useLiveQuery } from "@tanstack/react-db";
import { createFileRoute } from "@tanstack/react-router";
import { useAppForm } from "@/components/form";
import {
	Card,
	CardContent,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/_main/settings/general",
)({
	component: GeneralSettingsPage,
});

function GeneralSettingsPage() {
	const { workspaceId } = Route.useParams();
	const { db } = Route.useRouteContext();

	const { data: workspace } = useLiveQuery(
		(q) =>
			q
				.from({ workspace: db.workspaces })
				.where(({ workspace }) => eq(workspace.id, workspaceId))
				.findOne(),
		[workspaceId],
	);

	const form = useAppForm({
		defaultValues: {
			name: workspace?.name ?? "",
			avatar: workspace?.avatar ?? "",
		},
		onSubmit: async ({ value }) => {
			// TODO: Implement workspace update API
			console.log("Update workspace:", value);
		},
	});

	return (
		<div className="space-y-6">
			<div>
				<h1 className="text-2xl font-semibold">General Settings</h1>
				<p className="text-muted-foreground text-sm">
					Manage your workspace settings
				</p>
			</div>

			<Card>
				<CardHeader>
					<CardTitle>Workspace Information</CardTitle>
					<CardDescription>
						Update your workspace name and avatar
					</CardDescription>
				</CardHeader>
				<CardContent>
					<form
						onSubmit={(e) => {
							e.preventDefault();
							form.handleSubmit();
						}}
						className="space-y-4"
					>
						<form.AppField name="name">
							{(field) => (
								<field.TextField label="Name" placeholder="My Workspace" />
							)}
						</form.AppField>

						<form.AppField name="avatar">
							{(field) => (
								<field.TextField
									label="Avatar URL"
									placeholder="https://example.com/avatar.png"
								/>
							)}
						</form.AppField>

						<form.AppForm>
							<form.SubmitButton>Update Profile</form.SubmitButton>
						</form.AppForm>
					</form>
				</CardContent>
			</Card>
		</div>
	);
}
