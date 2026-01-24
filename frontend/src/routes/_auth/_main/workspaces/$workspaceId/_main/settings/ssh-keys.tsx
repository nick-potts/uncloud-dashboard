import { useMutation, useSuspenseQuery } from "@tanstack/react-query";
import { createFileRoute } from "@tanstack/react-router";
import { KeyRound, PlusIcon, Trash2Icon } from "lucide-react";
import { useState } from "react";
import {
	createSshKeyMutation,
	listSshKeysOptions,
} from "@/api/@tanstack/react-query.gen";
import type { SshKeyResource } from "@/api/types.gen";
import {
	isLaravelValidationError,
	setFormErrors,
	useAppForm,
} from "@/components/form";
import { Button } from "@/components/ui/button";
import {
	Card,
	CardContent,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card";
import { ConfirmDeleteDialog } from "@/components/ui/confirm-delete-dialog";
import {
	Dialog,
	DialogContent,
	DialogDescription,
	DialogFooter,
	DialogHeader,
	DialogTitle,
} from "@/components/ui/dialog";
import {
	Empty,
	EmptyDescription,
	EmptyHeader,
	EmptyMedia,
	EmptyTitle,
} from "@/components/ui/empty";
import {
	Table,
	TableBody,
	TableCell,
	TableHead,
	TableHeader,
	TableRow,
} from "@/components/ui/table";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/_main/settings/ssh-keys",
)({
	component: SshKeysPage,
});

function SshKeysPage() {
	const { workspaceId } = Route.useParams();
	const { queryClient, db } = Route.useRouteContext();
	const [dialogOpen, setDialogOpen] = useState(false);
	const [keyToDelete, setKeyToDelete] = useState<SshKeyResource | null>(null);

	const { data: sshKeys } = useSuspenseQuery(
		listSshKeysOptions({
			path: { workspace: Number(workspaceId) },
		}),
	);

	const createMutation = useMutation(createSshKeyMutation());

	const handleDelete = () => {
		if (!keyToDelete) return;
		// Optimistic delete - item removed immediately, rolls back on error
		db.sshKeys.delete(keyToDelete.id);
		setKeyToDelete(null);
	};

	const form = useAppForm({
		defaultValues: {
			name: "",
			public_key: "",
			private_key: "",
		},
		onSubmit: async ({ value }) => {
			try {
				await createMutation.mutateAsync({
					path: { workspace: Number(workspaceId) },
					body: value,
				});

				await queryClient.invalidateQueries(
					listSshKeysOptions({
						path: { workspace: Number(workspaceId) },
					}),
				);

				setDialogOpen(false);
				form.reset();
			} catch (error) {
				setFormErrors(form, error);
			}
		},
	});

	return (
		<div className="space-y-6">
			<div className="flex items-center justify-between">
				<div>
					<h1 className="text-2xl font-semibold">SSH Keys</h1>
					<p className="text-muted-foreground text-sm">
						Manage SSH keys for server provisioning
					</p>
				</div>
				<Button onClick={() => setDialogOpen(true)}>
					<PlusIcon className="size-4" />
					Add SSH Key
				</Button>
			</div>

			{(sshKeys as SshKeyResource[]).length === 0 ? (
				<Card>
					<CardContent className="py-12">
						<Empty>
							<EmptyMedia>
								<KeyRound className="size-12" />
							</EmptyMedia>
							<EmptyHeader>
								<EmptyTitle>No SSH Keys</EmptyTitle>
								<EmptyDescription>
									Add an SSH key to provision servers in your workspace.
								</EmptyDescription>
							</EmptyHeader>
							<Button onClick={() => setDialogOpen(true)}>
								<PlusIcon className="size-4" />
								Add SSH Key
							</Button>
						</Empty>
					</CardContent>
				</Card>
			) : (
				<Card>
					<CardHeader>
						<CardTitle>Your SSH Keys</CardTitle>
						<CardDescription>
							SSH keys are used for secure server access during provisioning
						</CardDescription>
					</CardHeader>
					<CardContent>
						<Table>
							<TableHeader>
								<TableRow>
									<TableHead>Name</TableHead>
									<TableHead className="w-[100px]">Actions</TableHead>
								</TableRow>
							</TableHeader>
							<TableBody>
								{(sshKeys as SshKeyResource[]).map((key) => (
									<TableRow key={key.id}>
										<TableCell className="font-medium">{key.name}</TableCell>
										<TableCell>
											<Button
												variant="ghost"
												size="icon-sm"
												onClick={() => setKeyToDelete(key)}
											>
												<Trash2Icon className="size-4" />
											</Button>
										</TableCell>
									</TableRow>
								))}
							</TableBody>
						</Table>
					</CardContent>
				</Card>
			)}
			<Dialog open={dialogOpen} onOpenChange={(open) => setDialogOpen(open)}>
				<form
					className="contents"
					onSubmit={(e) => {
						e.preventDefault();
						form.handleSubmit();
					}}
				>
					{/*<DialogTrigger render={<Button variant="outline">Open Dialog</Button>} />*/}
					<DialogContent className="sm:max-w-[425px]">
						<DialogHeader>
							<DialogTitle>Add SSH Key</DialogTitle>
							<DialogDescription>
								Add a new SSH key to use for server provisioning.
							</DialogDescription>
						</DialogHeader>
						<form.AppField name="name">
							{(field) => (
								<field.TextField label="Key Name" placeholder="my-key" />
							)}
						</form.AppField>

						<form.AppField name="public_key">
							{(field) => (
								<field.TextareaField
									label="Public Key"
									placeholder="ssh-rsa AAAA..."
									rows={3}
								/>
							)}
						</form.AppField>

						<form.AppField name="private_key">
							{(field) => (
								<field.TextareaField
									label="Private Key"
									placeholder="-----BEGIN OPENSSH PRIVATE KEY-----"
									rows={5}
								/>
							)}
						</form.AppField>
						{createMutation.error &&
							!isLaravelValidationError(createMutation.error) && (
								<p className="text-destructive text-sm">
									{createMutation.error.message}
								</p>
							)}
						<DialogFooter>
							<form.AppForm>
								<form.SubmitButton>Add SSH Key</form.SubmitButton>
							</form.AppForm>
						</DialogFooter>
					</DialogContent>
				</form>
			</Dialog>

			<ConfirmDeleteDialog
				open={keyToDelete !== null}
				onOpenChange={(open) => !open && setKeyToDelete(null)}
				onConfirm={handleDelete}
				title="Delete SSH Key"
				description="This action cannot be undone. This will permanently delete the SSH key and remove it from your workspace."
				confirmPhrase={keyToDelete?.name ?? ""}
			/>
		</div>
	);
}
