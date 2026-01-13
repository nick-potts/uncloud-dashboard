import { useMutation, useQuery, useSuspenseQuery } from "@tanstack/react-query";
import { createFileRoute } from "@tanstack/react-router";
import { useState } from "react";
import { ArrowLeftIcon, CloudIcon, PlusIcon, ServerIcon } from "lucide-react";
import {
	workspacesServerProvidersIndexOptions,
	workspacesServerProvidersRegionsOptions,
	workspacesServerProvidersServerTypesOptions,
	workspacesServerProvidersStoreMutation,
	workspacesServersIndexOptions,
	workspacesServersStoreMutation,
	workspacesSshKeysIndexOptions,
	workspacesSshKeysStoreMutation,
} from "@/api/@tanstack/react-query.gen";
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
import { Field, FieldError, FieldLabel } from "@/components/ui/field";
import { Group } from "@/components/ui/group";
import {
	Select,
	SelectContent,
	SelectItem,
	SelectSeparator,
	SelectTrigger,
	SelectValue,
} from "@/components/ui/select";

type ServerMode = "selection" | "own" | "provider";

const PROVIDER_OPTIONS: { value: ServerProviderType; label: string }[] = [
	{ value: "digitalocean", label: "DigitalOcean" },
	{ value: "hetzner", label: "Hetzner" },
];

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/_main/servers/new",
)({
	component: NewServerPage,
	loader: async ({ params, context: { queryClient } }) => {
		await Promise.all([
			queryClient.ensureQueryData(
				workspacesSshKeysIndexOptions({
					path: { workspace: Number(params.workspaceId) },
				}),
			),
			queryClient.ensureQueryData(
				workspacesServerProvidersIndexOptions({
					path: { workspace: Number(params.workspaceId) },
				}),
			),
		]);
	},
});

function NewServerPage() {
	const { workspaceId } = Route.useParams();
	const [mode, setMode] = useState<ServerMode>("selection");
	const [sshKeyDialogOpen, setSshKeyDialogOpen] = useState(false);
	const [providerDialogOpen, setProviderDialogOpen] = useState(false);

	const { data: sshKeys } = useSuspenseQuery(
		workspacesSshKeysIndexOptions({
			path: { workspace: Number(workspaceId) },
		}),
	);

	const { data: providers } = useSuspenseQuery(
		workspacesServerProvidersIndexOptions({
			path: { workspace: Number(workspaceId) },
		}),
	);

	const enabledProviders = providers.filter((p) => p.is_enabled);

	const handleProviderSelect = () => {
		if (enabledProviders.length === 0) {
			setProviderDialogOpen(true);
		} else {
			setMode("provider");
		}
	};

	return (
		<div className="container max-w-lg py-8">
			{mode === "selection" && (
				<ModeSelectionCards
					onSelectOwn={() => setMode("own")}
					onSelectProvider={handleProviderSelect}
				/>
			)}

			{mode === "own" && (
				<OwnServerForm
					workspaceId={workspaceId}
					sshKeys={sshKeys}
					onBack={() => setMode("selection")}
					onAddSshKey={() => setSshKeyDialogOpen(true)}
				/>
			)}

			{mode === "provider" && (
				<ProviderServerForm
					workspaceId={workspaceId}
					providers={enabledProviders}
					onBack={() => setMode("selection")}
					onAddProvider={() => setProviderDialogOpen(true)}
				/>
			)}

			<SshKeyDialog
				open={sshKeyDialogOpen}
				onOpenChange={setSshKeyDialogOpen}
				workspaceId={workspaceId}
			/>

			<AddProviderDialog
				open={providerDialogOpen}
				onOpenChange={setProviderDialogOpen}
				workspaceId={workspaceId}
				onSuccess={() => {
					setProviderDialogOpen(false);
					setMode("provider");
				}}
			/>
		</div>
	);
}

function ModeSelectionCards({
	onSelectOwn,
	onSelectProvider,
}: {
	onSelectOwn: () => void;
	onSelectProvider: () => void;
}) {
	return (
		<div className="space-y-6">
			<div className="text-center">
				<h1 className="text-2xl font-semibold">Add Server</h1>
				<p className="text-muted-foreground text-sm mt-1">
					Choose how you want to add a server to your workspace
				</p>
			</div>
			<div className="grid grid-cols-2 gap-4">
				<Card
					className="cursor-pointer transition-colors hover:border-primary"
					onClick={onSelectOwn}
				>
					<CardHeader className="text-center">
						<ServerIcon className="mx-auto size-8 mb-2" />
						<CardTitle className="text-base">Own Server</CardTitle>
						<CardDescription className="text-xs">
							Connect a server you already have using SSH credentials
						</CardDescription>
					</CardHeader>
				</Card>

				<Card
					className="cursor-pointer transition-colors hover:border-primary"
					onClick={onSelectProvider}
				>
					<CardHeader className="text-center">
						<CloudIcon className="mx-auto size-8 mb-2" />
						<CardTitle className="text-base">Server Provider</CardTitle>
						<CardDescription className="text-xs">
							Create a new server from a provider such as Hetzner, Vultr etc
						</CardDescription>
					</CardHeader>
				</Card>
			</div>
		</div>
	);
}

function OwnServerForm({
	workspaceId,
	sshKeys,
	onBack,
	onAddSshKey,
}: {
	workspaceId: string;
	sshKeys: { id: string; name: string }[];
	onBack: () => void;
	onAddSshKey: () => void;
}) {
	const { queryClient } = Route.useRouteContext();
	const nav = Route.useNavigate();
	const serverMutation = useMutation(workspacesServersStoreMutation());

	const form = useAppForm({
		defaultValues: {
			name: "",
			host: "",
			ssh_user: "root",
			port: 22,
			ssh_key_id: "",
		},
		onSubmit: async ({ value }) => {
			try {
				await serverMutation.mutateAsync({
					path: { workspace: Number(workspaceId) },
					body: {
						...value,
						ssh_key_id: Number(value.ssh_key_id),
					},
				});

				await queryClient.invalidateQueries(
					workspacesServersIndexOptions({
						path: { workspace: Number(workspaceId) },
					}),
				);

				await nav({
					to: "/workspaces/$workspaceId/servers",
					params: { workspaceId },
				});
			} catch (error) {
				setFormErrors(form, error);
			}
		},
	});

	return (
		<Card>
			<CardHeader>
				<div className="flex items-center gap-2">
					<Button variant="ghost" size="icon-sm" onClick={onBack}>
						<ArrowLeftIcon className="size-4" />
					</Button>
					<div>
						<CardTitle>Add Own Server</CardTitle>
						<CardDescription>
							Connect a server using SSH credentials
						</CardDescription>
					</div>
				</div>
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
							<field.TextField label="Server Name" placeholder="my-server" />
						)}
					</form.AppField>

					<form.AppField name="host">
						{(field) => (
							<field.TextField
								label="Host / IP Address"
								placeholder="192.168.1.100"
							/>
						)}
					</form.AppField>

					<div className="grid grid-cols-2 gap-4">
						<form.AppField name="ssh_user">
							{(field) => (
								<field.TextField label="SSH User" placeholder="root" />
							)}
						</form.AppField>

						<form.AppField name="port">
							{(field) => (
								<field.NumberField label="SSH Port" placeholder="22" />
							)}
						</form.AppField>
					</div>

					<form.AppField name="ssh_key_id">
						{(field) => (
							<Field>
								<FieldLabel>SSH Key</FieldLabel>
								<Group>
									<Select
										value={field.state.value || undefined}
										onValueChange={(value) => field.handleChange(value ?? "")}
									>
										<SelectTrigger className="flex-1">
											<SelectValue>
												{field.state.value
													? sshKeys.find((k) => k.id === field.state.value)
															?.name
													: "Select an SSH key"}
											</SelectValue>
										</SelectTrigger>
										<SelectContent>
											<SelectItem key="none" value={null}>
												Select an SSH key
											</SelectItem>
											<SelectSeparator />
											{sshKeys.map((key) => (
												<SelectItem key={key.id} value={key.id}>
													{key.name}
												</SelectItem>
											))}
										</SelectContent>
									</Select>
									<Button
										type="button"
										variant="outline"
										size="icon"
										onClick={onAddSshKey}
									>
										<PlusIcon />
									</Button>
								</Group>
								<FieldError>{field.state.meta.errors.join(", ")}</FieldError>
							</Field>
						)}
					</form.AppField>

					<form.AppForm>
						<form.SubmitButton>Add Server</form.SubmitButton>
					</form.AppForm>

					{serverMutation.error &&
						!isLaravelValidationError(serverMutation.error) && (
							<p className="text-destructive text-sm">
								{serverMutation.error.message}
							</p>
						)}
				</form>
			</CardContent>
		</Card>
	);
}

function ProviderServerForm({
	workspaceId,
	providers,
	onBack,
	onAddProvider,
}: {
	workspaceId: string;
	providers: ServerProviderResource[];
	onBack: () => void;
	onAddProvider: () => void;
}) {
	const { queryClient } = Route.useRouteContext();
	const nav = Route.useNavigate();
	const serverMutation = useMutation(workspacesServersStoreMutation());

	const [selectedProviderId, setSelectedProviderId] = useState<string>("");
	const [selectedRegion, setSelectedRegion] = useState<string>("");

	const { data: regionsData, isLoading: regionsLoading } = useQuery({
		...workspacesServerProvidersRegionsOptions({
			path: {
				workspace: Number(workspaceId),
				serverProvider: Number(selectedProviderId),
			},
		}),
		enabled: !!selectedProviderId,
	});

	const { data: serverTypesData, isLoading: serverTypesLoading } = useQuery({
		...workspacesServerProvidersServerTypesOptions({
			path: {
				workspace: Number(workspaceId),
				serverProvider: Number(selectedProviderId),
			},
			query: { region: selectedRegion },
		}),
		enabled: !!selectedProviderId && !!selectedRegion,
	});

	const form = useAppForm({
		defaultValues: {
			name: "",
			server_provider_id: "",
			region: "",
			server_type: "",
		},
		onSubmit: async ({ value }) => {
			try {
				await serverMutation.mutateAsync({
					path: { workspace: Number(workspaceId) },
					body: {
						name: value.name,
						server_provider_id: Number(value.server_provider_id),
						region: value.region,
						server_type: value.server_type,
					},
				});

				await queryClient.invalidateQueries(
					workspacesServersIndexOptions({
						path: { workspace: Number(workspaceId) },
					}),
				);

				await nav({
					to: "/workspaces/$workspaceId/servers",
					params: { workspaceId },
				});
			} catch (error) {
				setFormErrors(form, error);
			}
		},
	});

	const regions = (regionsData?.regions ?? []).filter((r) => r.available);
	const serverTypes = serverTypesData?.server_types ?? [];

	return (
		<Card>
			<CardHeader>
				<div className="flex items-center gap-2">
					<Button variant="ghost" size="icon-sm" onClick={onBack}>
						<ArrowLeftIcon className="size-4" />
					</Button>
					<div>
						<CardTitle>Create Server from Provider</CardTitle>
						<CardDescription>
							Select a provider to automatically create and configure a server
						</CardDescription>
					</div>
				</div>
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
							<field.TextField label="Server Name" placeholder="my-server" />
						)}
					</form.AppField>

					<form.AppField name="server_provider_id">
						{(field) => (
							<Field>
								<FieldLabel>Provider</FieldLabel>
								<Group>
									<Select
										value={field.state.value || undefined}
										onValueChange={(value) => {
											if (value === "__add_new__") {
												onAddProvider();
												return;
											}
											field.handleChange(value ?? "");
											setSelectedProviderId(value ?? "");
											form.setFieldValue("region", "");
											form.setFieldValue("server_type", "");
											setSelectedRegion("");
										}}
									>
										<SelectTrigger className="flex-1">
											<SelectValue>
												{field.state.value
													? providers.find(
															(p) => String(p.id) === field.state.value,
														)?.name
													: "Select a provider"}
											</SelectValue>
										</SelectTrigger>
										<SelectContent>
											<SelectItem key="none" value={null}>
												Select a provider
											</SelectItem>
											<SelectSeparator />
											{providers.map((provider) => (
												<SelectItem key={provider.id} value={String(provider.id)}>
													{provider.name} ({provider.provider_type_label})
												</SelectItem>
											))}
											<SelectSeparator />
											<SelectItem key="add" value="__add_new__">
												<span className="flex items-center gap-2">
													<PlusIcon className="size-4" />
													Add new provider
												</span>
											</SelectItem>
										</SelectContent>
									</Select>
								</Group>
								<FieldError>{field.state.meta.errors.join(", ")}</FieldError>
							</Field>
						)}
					</form.AppField>

					{selectedProviderId && (
						<form.AppField name="region">
							{(field) => (
								<Field>
									<FieldLabel>Region</FieldLabel>
									<Select
										value={field.state.value || undefined}
										disabled={regionsLoading}
										onValueChange={(value) => {
											field.handleChange(value ?? "");
											setSelectedRegion(value ?? "");
											form.setFieldValue("server_type", "");
										}}
									>
										<SelectTrigger>
											<SelectValue>
												{regionsLoading
													? "Loading regions..."
													: field.state.value
														? regions.find((r) => r.slug === field.state.value)
																?.name
														: "Select a region"}
											</SelectValue>
										</SelectTrigger>
										<SelectContent>
											<SelectItem key="none" value={null}>
												Select a region
											</SelectItem>
											<SelectSeparator />
											{regions.map((region) => (
												<SelectItem key={region.slug} value={region.slug}>
													{region.name}
												</SelectItem>
											))}
										</SelectContent>
									</Select>
									<FieldError>{field.state.meta.errors.join(", ")}</FieldError>
								</Field>
							)}
						</form.AppField>
					)}

					{selectedRegion && (
						<form.AppField name="server_type">
							{(field) => (
								<Field>
									<FieldLabel>Server Size</FieldLabel>
									<Select
										value={field.state.value || undefined}
										disabled={serverTypesLoading}
										onValueChange={(value) => field.handleChange(value ?? "")}
									>
										<SelectTrigger>
											<SelectValue>
												{serverTypesLoading
													? "Loading sizes..."
													: field.state.value
														? serverTypes.find(
																(t) => t.slug === field.state.value,
															)?.name
														: "Select a server size"}
											</SelectValue>
										</SelectTrigger>
										<SelectContent>
											<SelectItem key="none" value={null}>
												Select a server size
											</SelectItem>
											<SelectSeparator />
											{serverTypes.map((type) => (
												<SelectItem key={type.slug} value={type.slug}>
													{type.name} ({type.cores} vCPU, {type.memory_gb}GB RAM,{" "}
													{type.disk_gb}GB SSD) - ${type.price_monthly}/mo
												</SelectItem>
											))}
										</SelectContent>
									</Select>
									<FieldError>{field.state.meta.errors.join(", ")}</FieldError>
								</Field>
							)}
						</form.AppField>
					)}

					<form.AppForm>
						<form.SubmitButton>Create Server</form.SubmitButton>
					</form.AppForm>

					{serverMutation.error &&
						!isLaravelValidationError(serverMutation.error) && (
							<p className="text-destructive text-sm">
								{serverMutation.error.message}
							</p>
						)}
				</form>
			</CardContent>
		</Card>
	);
}

function SshKeyDialog({
	open,
	onOpenChange,
	workspaceId,
}: {
	open: boolean;
	onOpenChange: (open: boolean) => void;
	workspaceId: string;
}) {
	const { queryClient } = Route.useRouteContext();
	const sshKeyMutation = useMutation(workspacesSshKeysStoreMutation());

	const form = useAppForm({
		defaultValues: {
			name: "",
			public_key: "",
			private_key: "",
		},
		onSubmit: async ({ value }) => {
			try {
				await sshKeyMutation.mutateAsync({
					path: { workspace: Number(workspaceId) },
					body: value,
				});

				await queryClient.invalidateQueries(
					workspacesSshKeysIndexOptions({
						path: { workspace: Number(workspaceId) },
					}),
				);

				onOpenChange(false);
				form.reset();
			} catch (error) {
				setFormErrors(form, error);
			}
		},
	});

	return (
		<Dialog open={open} onOpenChange={onOpenChange}>
			<DialogPopup>
				<form
					className="contents"
					onSubmit={(e) => {
						e.preventDefault();
						form.handleSubmit();
					}}
				>
					<DialogHeader>
						<DialogTitle>Add SSH Key</DialogTitle>
						<DialogDescription>
							Add a new SSH key to use for server provisioning.
						</DialogDescription>
					</DialogHeader>
					<DialogPanel className="space-y-4">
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

						{sshKeyMutation.error &&
							!isLaravelValidationError(sshKeyMutation.error) && (
								<p className="text-destructive text-sm">
									{sshKeyMutation.error.message}
								</p>
							)}
					</DialogPanel>
					<DialogFooter variant="bare">
						<form.AppForm>
							<form.SubmitButton>Add SSH Key</form.SubmitButton>
						</form.AppForm>
					</DialogFooter>
				</form>
			</DialogPopup>
		</Dialog>
	);
}

function AddProviderDialog({
	open,
	onOpenChange,
	workspaceId,
	onSuccess,
}: {
	open: boolean;
	onOpenChange: (open: boolean) => void;
	workspaceId: string;
	onSuccess: () => void;
}) {
	const { queryClient } = Route.useRouteContext();
	const createMutation = useMutation(workspacesServerProvidersStoreMutation());

	const form = useAppForm({
		defaultValues: {
			name: "",
			provider_type: undefined as ServerProviderType | undefined,
			api_token: "",
		},
		onSubmit: async ({ value }) => {
			try {
				await createMutation.mutateAsync({
					path: { workspace: Number(workspaceId) },
					body: {
						name: value.name,
						provider_type: value.provider_type!,
						api_token: value.api_token,
					},
				});

				await queryClient.invalidateQueries(
					workspacesServerProvidersIndexOptions({
						path: { workspace: Number(workspaceId) },
					}),
				);

				form.reset();
				onSuccess();
			} catch (error) {
				setFormErrors(form, error);
			}
		},
	});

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

						<form.AppField name="provider_type">
							{(field) => (
								<field.SelectField
									label="Provider"
									placeholder="Select a provider"
									options={PROVIDER_OPTIONS}
								/>
							)}
						</form.AppField>

						<form.AppField name="api_token">
							{(field) => (
								<field.TextField
									label="API Token"
									placeholder="Enter your API token"
									type="password"
									autoComplete="off"
								/>
							)}
						</form.AppField>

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
	);
}
