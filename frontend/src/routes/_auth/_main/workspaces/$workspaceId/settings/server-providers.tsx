import { revalidateLogic } from "@tanstack/react-form";
import { useMutation, useSuspenseQuery } from "@tanstack/react-query";
import { createFileRoute } from "@tanstack/react-router";
import type { QueryClient } from "@tanstack/react-query";
import { Cloud, PlusIcon, Trash2Icon } from "lucide-react";
import { useState } from "react";
import {
	workspacesServerProvidersIndexOptions,
	workspacesServerProvidersStoreMutation,
	workspacesServerProvidersDestroyMutation,
	workspacesServerProvidersToggleMutation,
} from "@/api/@tanstack/react-query.gen";
import { workspacesServerProvidersValidateToken } from "@/api/sdk.gen";
import type { ServerProviderResource, ServerProviderType } from "@/api/types.gen";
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
import {
	Dialog,
	DialogDescription,
	DialogFooter,
	DialogHeader,
	DialogPanel,
	DialogPopup,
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
import { Badge } from "@/components/ui/badge";
import { Switch } from "@/components/ui/switch";
import { zServerProviderCreateRequest } from "@/api/zod.gen.ts";
import type { z } from "zod";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/settings/server-providers",
)({
	component: ServerProvidersPage,
	loader: async ({context, params}) => {
		context.queryClient.ensureQueryData(workspacesServerProvidersIndexOptions({
			path: { workspace: Number(params.workspaceId) },
		}))
	}
});

const PROVIDER_OPTIONS: { value: ServerProviderType; label: string }[] = [
	{ value: "digitalocean", label: "DigitalOcean" },
	{ value: "hetzner", label: "Hetzner" },
];

function ServerProvidersPage() {
	const { workspaceId } = Route.useParams();
	const { queryClient } = Route.useRouteContext();
	const [dialogOpen, setDialogOpen] = useState(false);

	const { data: providers } = useSuspenseQuery(
		workspacesServerProvidersIndexOptions({
			path: { workspace: Number(workspaceId) },
		}),
	)

	return (
		<div className="space-y-6">
			<PageHeader onAddClick={() => setDialogOpen(true)} />

			{providers.length === 0 ? (
				<EmptyState onAddClick={() => setDialogOpen(true)} />
			) : (
				<ProvidersTable
					providers={providers}
					workspaceId={workspaceId}
					queryClient={queryClient}
				/>
			)}

			<AddProviderDialog
				open={dialogOpen}
				onOpenChange={setDialogOpen}
				workspaceId={workspaceId}
				queryClient={queryClient}
			/>
		</div>
	)
}

function PageHeader({ onAddClick }: { onAddClick: () => void }) {
	return (
		<div className="flex items-center justify-between">
			<div>
				<h1 className="text-2xl font-semibold">Server Providers</h1>
				<p className="text-muted-foreground text-sm">
					Connect cloud providers to automatically provision servers
				</p>
			</div>
			<Button onClick={onAddClick}>
				<PlusIcon className="size-4" />
				Add Provider
			</Button>
		</div>
	)
}

function EmptyState({ onAddClick }: { onAddClick: () => void }) {
	return (
		<Card>
			<CardContent className="py-12">
				<Empty>
					<EmptyMedia>
						<Cloud className="size-12" />
					</EmptyMedia>
					<EmptyHeader>
						<EmptyTitle>No Server Providers</EmptyTitle>
						<EmptyDescription>
							Connect a cloud provider like DigitalOcean or Hetzner to
							automatically provision servers.
						</EmptyDescription>
					</EmptyHeader>
					<Button onClick={onAddClick}>
						<PlusIcon className="size-4" />
						Add Provider
					</Button>
				</Empty>
			</CardContent>
		</Card>
	)
}

function ProvidersTable({
	providers,
	workspaceId,
	queryClient,
}: {
	providers: ServerProviderResource[];
	workspaceId: string;
	queryClient: QueryClient;
}) {
	const deleteMutation = useMutation(
		workspacesServerProvidersDestroyMutation(),
	)
	const toggleMutation = useMutation(
		workspacesServerProvidersToggleMutation(),
	)

	const handleDelete = async (providerId: number) => {
		await deleteMutation.mutateAsync({
			path: {
				workspace: Number(workspaceId),
				serverProvider: providerId,
			},
		})

		await queryClient.invalidateQueries(
			workspacesServerProvidersIndexOptions({
				path: { workspace: Number(workspaceId) },
			}),
		)
	}

	const handleToggle = async (providerId: number) => {
		await toggleMutation.mutateAsync({
			path: {
				workspace: Number(workspaceId),
				serverProvider: providerId,
			},
		})

		await queryClient.invalidateQueries(
			workspacesServerProvidersIndexOptions({
				path: { workspace: Number(workspaceId) },
			}),
		)
	}

	return (
		<Card>
			<CardHeader>
				<CardTitle>Connected Providers</CardTitle>
				<CardDescription>
					Manage your cloud provider integrations for server provisioning
				</CardDescription>
			</CardHeader>
			<CardContent>
				<Table>
					<TableHeader>
						<TableRow>
							<TableHead>Name</TableHead>
							<TableHead>Provider</TableHead>
							<TableHead>Region</TableHead>
							<TableHead>Status</TableHead>
							<TableHead className="w-[100px]">Actions</TableHead>
						</TableRow>
					</TableHeader>
					<TableBody>
						{providers.map((provider) => (
							<TableRow key={provider.id}>
								<TableCell className="font-medium">{provider.name}</TableCell>
								<TableCell>
									<Badge variant="secondary">
										{provider.provider_type_label}
									</Badge>
								</TableCell>
								<TableCell>
									{provider.region || (
										<span className="text-muted-foreground">Not set</span>
									)}
								</TableCell>
								<TableCell>
									<Switch
										checked={provider.is_enabled}
										onCheckedChange={() => handleToggle(provider.id)}
									/>
								</TableCell>
								<TableCell>
									<Button
										variant="ghost"
										size="icon-sm"
										onClick={() => handleDelete(provider.id)}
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
	)
}

function AddProviderDialog({
	open,
	onOpenChange,
	workspaceId,
	queryClient,
}: {
	open: boolean;
	onOpenChange: (open: boolean) => void;
	workspaceId: string;
	queryClient: QueryClient;
}) {
	const createMutation = useMutation(workspacesServerProvidersStoreMutation());

	const form = useAppForm({
		defaultValues: {
			name: "",
			provider_type: null as unknown as ServerProviderType,
			api_token: "",
			region: null,
		} as z.infer<typeof zServerProviderCreateRequest>,
		validationLogic: revalidateLogic(),
		validators: {
			onDynamic: zServerProviderCreateRequest,
		},
		onSubmit: async ({ value }) => {
			try {
				await createMutation.mutateAsync({
					path: { workspace: Number(workspaceId) },
					body: value,
				})

				await queryClient.invalidateQueries(
					workspacesServerProvidersIndexOptions({
						path: { workspace: Number(workspaceId) },
					}),
				)

				onOpenChange(false);
				form.reset();
			} catch (error) {
				setFormErrors(form, error);
			}
		},
	})

	return (
		<Dialog open={open} onOpenChange={onOpenChange}>
			<DialogPopup>
				<form
					className="contents"
					autoComplete="off"
					onSubmit={(e) => {
						e.preventDefault();
						form.handleSubmit();
					}}
				>
					<DialogHeader>
						<DialogTitle>Add Server Provider</DialogTitle>
						<DialogDescription>
							Connect a cloud provider to enable automatic server provisioning.
						</DialogDescription>
					</DialogHeader>
					<DialogPanel className="space-y-4">
						<form.AppField name="name">
							{(field) => (
								<field.TextField
									label="Name"
									placeholder="My Hetzner Account"
								/>
							)}
						</form.AppField>

						<form.AppField
							name="provider_type"
							listeners={{
								onChange: ({ fieldApi }) => {
									fieldApi.form.validateField("api_token", "blur");
								},
							}}
						>
							{(field) => (
								<field.SelectField
									label="Provider"
									placeholder="Select a provider"
									options={PROVIDER_OPTIONS}
								/>
							)}
						</form.AppField>

						<form.Subscribe selector={(state) => state.values.provider_type}>
							{(providerType) => (
								<form.AppField
									name="api_token"
									validators={{
										onBlurAsync: async ({ value, fieldApi }) => {
											const pt = fieldApi.form.getFieldValue("provider_type");
											if (!value || !pt) return undefined;

											try {
												const { data } =
													await workspacesServerProvidersValidateToken({
														path: { workspace: Number(workspaceId) },
														body: { provider_type: pt, api_token: value },
													})
												if (!data?.valid) {
													return "Invalid API token"
												}
											} catch {
												return "Failed to validate token"
											}
											return undefined
										},
									}}
								>
									{(field) => (
										<field.TextField
											label="API Token"
											placeholder="Enter your API token"
											type="password"
											autoComplete="off"
											disabled={!providerType}
										/>
									)}
								</form.AppField>
							)}
						</form.Subscribe>

						{createMutation.error &&
							!isLaravelValidationError(createMutation.error) && (
								<p className="text-destructive text-sm">
									{createMutation.error.message}
								</p>
							)}
					</DialogPanel>
					<DialogFooter variant="bare">
						<form.AppForm>
							<form.SubmitButton>Add Provider</form.SubmitButton>
						</form.AppForm>
					</DialogFooter>
				</form>
			</DialogPopup>
		</Dialog>
	)
}
