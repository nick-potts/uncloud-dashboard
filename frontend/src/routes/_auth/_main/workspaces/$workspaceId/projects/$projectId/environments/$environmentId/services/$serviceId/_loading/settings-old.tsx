import { createFileRoute } from "@tanstack/react-router";
import {
	CheckIcon,
	Container,
	ExternalLinkIcon,
	Link,
	MapPinIcon,
	MinusIcon,
	Network,
	PlusIcon,
	Trash2Icon,
} from "lucide-react";
import { useId } from "react";
import { Badge } from "@/components/ui/badge.tsx";
import { Button } from "@/components/ui/button.tsx";
import {
	Field,
	FieldContent,
	FieldDescription,
	FieldGroup,
	FieldLabel,
	FieldLegend,
	FieldSeparator,
	FieldSet,
	FieldTitle,
} from "@/components/ui/field.tsx";
import { Input } from "@/components/ui/input.tsx";
import {
	InputGroup,
	InputGroupAddon,
	InputGroupInput,
	InputGroupText,
} from "@/components/ui/input-group.tsx";
import {
	Select,
	SelectContent,
	SelectItem,
	SelectTrigger,
	SelectValue,
} from "@/components/ui/select.tsx";
import { Separator } from "@/components/ui/separator.tsx";
import { Slider } from "@/components/ui/slider.tsx";
import { Switch } from "@/components/ui/switch.tsx";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/projects/$projectId/environments/$environmentId/services/$serviceId/_loading/settings-old",
)({
	component: RouteComponent,
});

function RouteComponent() {
	const autoUpdatesId = useId();
	const githubTokenId = useId();
	const domainId = useId();
	const dnsEndpointId = useId();
	const staticOutboundId = useId();
	const metalBuildId = useId();
	const startCommandId = useId();
	const replicasId = useId();
	const teardownId = useId();
	const cpuId = useId();
	const memoryId = useId();
	const cronId = useId();
	const healthcheckId = useId();
	const serverlessId = useId();
	const restartPolicyId = useId();
	const maxRetriesId = useId();

	return (
		<div className="space-y-8">
			{/* Source Section */}
			<FieldSet>
				<FieldLegend>Source</FieldLegend>
				<FieldGroup>
					<Field orientation="horizontal">
						<Container className="size-8 text-muted-foreground" />
						<FieldContent>
							<FieldTitle>Source Image</FieldTitle>
							<FieldDescription>
								ghcr.io/cashdash-pro/postsell:latest
							</FieldDescription>
						</FieldContent>
					</Field>

					<Field orientation="horizontal">
						<Switch id={autoUpdatesId} />
						<FieldContent>
							<FieldLabel htmlFor={autoUpdatesId}>
								Configure auto updates
							</FieldLabel>
						</FieldContent>
					</Field>

					<Field>
						<Button variant="outline">Disconnect</Button>
					</Field>

					<FieldSeparator />

					<Field>
						<FieldLabel>Registry Credentials</FieldLabel>
						<FieldDescription>
							Private Docker Registry credentials used to deploy your Docker
							image.
						</FieldDescription>
					</Field>

					<Field>
						<FieldLabel htmlFor={githubTokenId}>GitHub Access Token</FieldLabel>
						<Input
							id={githubTokenId}
							type="password"
							value="••••••••••••••••••••••••••••••••••••••••"
							readOnly
						/>
						<FieldDescription>
							To learn more about authenticating with GitHub Container Registry,
							visit the{" "}
							<a
								href="https://docs.github.com/en/packages/working-with-a-github-packages-registry/working-with-the-container-registry"
								target="_blank"
								rel="noopener noreferrer"
							>
								GitHub documentation <ExternalLinkIcon className="inline size-3" />
							</a>
						</FieldDescription>
					</Field>
				</FieldGroup>
			</FieldSet>

			<Separator />

			{/* Networking Section */}
			<FieldSet>
				<FieldLegend>Networking</FieldLegend>
				<FieldGroup>
					<FieldSet>
						<FieldLegend variant="label">Public Networking</FieldLegend>
						<FieldDescription>
							Access your application over HTTP with the following domains
						</FieldDescription>
						<FieldGroup>
							<Field>
								<div className="flex items-center gap-2">
									<span className="text-sm">
										scheduler-production-ff26.up.railway.app
									</span>
									<Badge variant="secondary">Metal Edge</Badge>
								</div>
							</Field>

							<Field>
								<FieldLabel htmlFor={domainId}>Domain</FieldLabel>
								<InputGroup>
									<InputGroupInput
										id={domainId}
										defaultValue="scheduler-production-ff26"
									/>
									<InputGroupAddon align="inline-end">
										<InputGroupText>.up.railway.app</InputGroupText>
									</InputGroupAddon>
								</InputGroup>
								<FieldDescription>
									Edit Port · Update your domain or choose a target port
								</FieldDescription>
							</Field>

							<Field>
								<div className="flex gap-2">
									<Button variant="outline">Cancel</Button>
									<Button>Update</Button>
								</div>
							</Field>

							<Field>
								<div className="flex gap-2">
									<Button variant="outline">
										<Link className="size-4" />
										Custom Domain
									</Button>
									<Button variant="outline">
										<Network className="size-4" />
										TCP Proxy
									</Button>
								</div>
							</Field>
						</FieldGroup>
					</FieldSet>

					<FieldSeparator />

					<FieldSet>
						<FieldLegend variant="label">Private Networking</FieldLegend>
						<FieldDescription>
							Communicate with this service from within the Railway network.
						</FieldDescription>
						<FieldGroup>
							<Field>
								<div className="flex items-center gap-2">
									<span className="text-sm">scheduler.railway.internal</span>
									<Badge variant="secondary">IPv6</Badge>
								</div>
								<FieldDescription>
									Ready to talk privately · You can also simply call me{" "}
									<code className="text-foreground">scheduler</code>.
								</FieldDescription>
							</Field>

							<Field>
								<FieldLabel htmlFor={dnsEndpointId}>DNS</FieldLabel>
								<InputGroup>
									<InputGroupInput id={dnsEndpointId} defaultValue="scheduler" />
									<InputGroupAddon align="inline-end">
										<InputGroupText>.railway.internal</InputGroupText>
									</InputGroupAddon>
								</InputGroup>
								<FieldDescription>
									<CheckIcon className="inline size-3 text-green-500" /> Endpoint
									name available!
								</FieldDescription>
							</Field>

							<Field>
								<div className="flex gap-2">
									<Button variant="outline">Cancel</Button>
									<Button>Update</Button>
								</div>
							</Field>
						</FieldGroup>
					</FieldSet>

					<FieldSeparator />

					<Field orientation="horizontal">
						<Switch id={staticOutboundId} />
						<FieldContent>
							<FieldLabel htmlFor={staticOutboundId}>
								Static Outbound IPs
							</FieldLabel>
							<FieldDescription>
								This will assign a permanent IP address which your service will
								use for outbound traffic, however it cannot be used for inbound
								traffic.
							</FieldDescription>
						</FieldContent>
					</Field>
				</FieldGroup>
			</FieldSet>

			<Separator />

			{/* Build Section */}
			<FieldSet>
				<FieldLegend>Build</FieldLegend>
				<FieldGroup>
					<Field orientation="horizontal">
						<Switch id={metalBuildId} defaultChecked />
						<FieldContent>
							<FieldLabel htmlFor={metalBuildId}>
								Metal Build Environment
							</FieldLabel>
							<FieldDescription>
								Use our new Metal-based build environment. The new Metal build
								environment is faster and will be the default for all builds in
								the coming months.
							</FieldDescription>
						</FieldContent>
					</Field>
				</FieldGroup>
			</FieldSet>

			<Separator />

			{/* Deploy Section */}
			<FieldSet>
				<FieldLegend>Deploy</FieldLegend>
				<FieldGroup>
					<Field>
						<FieldLabel htmlFor={startCommandId}>
							Custom Start Command
						</FieldLabel>
						<FieldDescription>
							Command that will be run to start new deployments.{" "}
							<a href="#" target="_blank" rel="noopener noreferrer">
								Docs <ExternalLinkIcon className="inline size-3" />
							</a>
						</FieldDescription>
						<Input
							id={startCommandId}
							placeholder="Start command"
							defaultValue="./deploy/scheduler.sh"
						/>
						<Button variant="link" className="w-fit p-0">
							<PlusIcon className="size-3" />
							Add pre-deploy step (
							<a href="#" target="_blank" rel="noopener noreferrer">
								Docs <ExternalLinkIcon className="inline size-3" />
							</a>
							)
						</Button>
					</Field>

					<FieldSeparator />

					<Field>
						<FieldLabel>Regions</FieldLabel>
						<FieldDescription>
							Configure how many instances of this service are deployed in each
							region.
						</FieldDescription>
					</Field>

					<Field orientation="horizontal">
						<MapPinIcon className="size-4 text-muted-foreground" />
						<FieldContent>
							<FieldTitle>US East (Virginia, USA)</FieldTitle>
						</FieldContent>
					</Field>

					<Field>
						<FieldLabel htmlFor={replicasId}>Replicas</FieldLabel>
						<div className="flex items-center gap-2">
							<Button variant="outline" size="icon-sm">
								<MinusIcon className="size-4" />
							</Button>
							<Input
								id={replicasId}
								type="number"
								defaultValue="1"
								className="w-16 text-center"
							/>
							<Button variant="outline" size="icon-sm">
								<PlusIcon className="size-4" />
							</Button>
							<span className="text-muted-foreground text-sm">Instance</span>
						</div>
					</Field>

					<Button variant="outline" className="w-fit">
						<PlusIcon className="size-4" />
						Add Region
					</Button>

					<FieldSeparator />

					<Field orientation="horizontal">
						<Switch id={teardownId} />
						<FieldContent>
							<FieldLabel htmlFor={teardownId}>Teardown</FieldLabel>
							<FieldDescription>
								Configure old deployment termination when a new one is started.{" "}
								<a href="#" target="_blank" rel="noopener noreferrer">
									Docs <ExternalLinkIcon className="inline size-3" />
								</a>
							</FieldDescription>
						</FieldContent>
					</Field>

					<FieldSeparator />

					<Field>
						<FieldLabel>Resource Limits</FieldLabel>
						<FieldDescription>
							Max amount of vCPU and Memory to allocate to each replica for this
							service.
						</FieldDescription>
					</Field>

					<Field>
						<FieldLabel htmlFor={cpuId}>CPU: 32 vCPU</FieldLabel>
						<Slider id={cpuId} defaultValue={[32]} min={0} max={32} />
						<FieldDescription>Plan limit: 32 vCPU</FieldDescription>
					</Field>

					<Field>
						<FieldLabel htmlFor={memoryId}>Memory: 32 GB</FieldLabel>
						<Slider id={memoryId} defaultValue={[32]} min={0} max={32} />
						<FieldDescription>Plan limit: 32 GB</FieldDescription>
					</Field>

					<Button variant="link" className="w-fit p-0">
						Increase your resources
					</Button>

					<FieldSeparator />

					<Field>
						<FieldLabel htmlFor={cronId}>Cron Schedule</FieldLabel>
						<FieldDescription>
							Run the service according to the specified cron schedule.
						</FieldDescription>
						<InputGroup>
							<InputGroupInput id={cronId} placeholder="Add Schedule" disabled />
						</InputGroup>
						<FieldDescription>
							Cron schedules are not available for serverless services.
						</FieldDescription>
					</Field>

					<FieldSeparator />

					<Field>
						<FieldLabel htmlFor={healthcheckId}>Healthcheck Path</FieldLabel>
						<FieldDescription>
							Endpoint to be called before a deploy completes to ensure the new
							deployment is live.{" "}
							<a href="#" target="_blank" rel="noopener noreferrer">
								Docs <ExternalLinkIcon className="inline size-3" />
							</a>
						</FieldDescription>
						<Input id={healthcheckId} placeholder="Healthcheck Path" />
					</Field>

					<FieldSeparator />

					<Field orientation="horizontal">
						<Switch id={serverlessId} />
						<FieldContent>
							<FieldLabel htmlFor={serverlessId}>Serverless</FieldLabel>
							<FieldDescription>
								Containers will scale down to zero and then scale up based on
								traffic. Requests while the container is sleeping will be queued
								and served when the container wakes up.{" "}
								<a href="#" target="_blank" rel="noopener noreferrer">
									Docs <ExternalLinkIcon className="inline size-3" />
								</a>
							</FieldDescription>
						</FieldContent>
					</Field>

					<FieldSeparator />

					<Field>
						<FieldLabel htmlFor={restartPolicyId}>Restart Policy</FieldLabel>
						<FieldDescription>
							Configure what to do when the process exits.{" "}
							<a href="#" target="_blank" rel="noopener noreferrer">
								Docs <ExternalLinkIcon className="inline size-3" />
							</a>
						</FieldDescription>
						<Select defaultValue="on-failure">
							<SelectTrigger id={restartPolicyId} className="w-48">
								<SelectValue placeholder="Select policy" />
							</SelectTrigger>
							<SelectContent>
								<SelectItem value="never">Never</SelectItem>
								<SelectItem value="on-failure">On Failure</SelectItem>
								<SelectItem value="always">Always</SelectItem>
							</SelectContent>
						</Select>
						<FieldDescription>
							Restart the container if it exits with a non-zero exit code.
						</FieldDescription>
					</Field>

					<Field>
						<FieldLabel htmlFor={maxRetriesId}>Max restart retries</FieldLabel>
						<FieldDescription>
							Number of times to try and restart the service if it stopped due
							to an error.
						</FieldDescription>
						<Input
							id={maxRetriesId}
							type="number"
							defaultValue="10"
							className="w-24"
						/>
					</Field>
				</FieldGroup>
			</FieldSet>

			<Separator />

			{/* Delete Service Section */}
			<FieldSet>
				<FieldLegend>Delete Service</FieldLegend>
				<FieldGroup>
					<FieldDescription>
						Deleting this service will permanently delete all its deployments
						and remove it from this environment. This cannot be undone.
					</FieldDescription>
					<Button variant="destructive">
						<Trash2Icon className="size-4" />
						Delete service
					</Button>
				</FieldGroup>
			</FieldSet>
		</div>
	)
}
