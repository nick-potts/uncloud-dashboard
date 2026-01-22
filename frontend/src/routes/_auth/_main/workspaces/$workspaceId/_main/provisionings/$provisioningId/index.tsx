import { createFileRoute } from "@tanstack/react-router";
import { CheckCircle2, Circle, Loader2, XCircle } from "lucide-react";
import {
	Card,
	CardContent,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card";
import type { ProvisioningCategoryResource } from "@/api/types.gen";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/_main/provisionings/$provisioningId/",
)({
	component: ProvisioningPage,
});

const stages = [
	{ key: "connecting", label: "Connecting" },
	{ key: "verifying", label: "Verifying" },
	{ key: "installing", label: "Installing" },
	{ key: "initializing", label: "Initializing" },
	{ key: "deploying", label: "Deploying" },
	{ key: "ready", label: "Ready" },
] as const;

function ProvisioningPage() {
	const { provisioning } = Route.useRouteContext();

	return (
		<>
			<Card>
				<CardHeader>
					<CardTitle>Progress</CardTitle>
					<CardDescription>
						{provisioning.started_at
							? `Started ${new Date(provisioning.started_at).toLocaleString()}`
							: "Waiting to start..."}
					</CardDescription>
				</CardHeader>
				<CardContent className="space-y-4">
					{stages.map((stage) => {
						const log = provisioning.logs[stage.key];
						return (
							<StageItem
								key={stage.key}
								label={stage.label}
								log={log}
								status={provisioning.status}
							/>
						);
					})}
				</CardContent>
			</Card>

			{provisioning.completed_at && (
				<p className="text-muted-foreground text-sm text-center">
					Completed {new Date(provisioning.completed_at).toLocaleString()}
				</p>
			)}
		</>
	);
}

function StageItem({
	label,
	log,
	status,
}: {
	label: string;
	log: ProvisioningCategoryResource | null;
	status: string;
}) {
	const isComplete = log !== null;
	const isFailed = status === "failed" && !isComplete;

	return (
		<div className="flex items-start gap-3">
			<div className="mt-0.5">
				{isComplete ? (
					<CheckCircle2 className="size-5 text-green-500" />
				) : isFailed ? (
					<XCircle className="size-5 text-destructive" />
				) : status === "running" ? (
					<Loader2 className="size-5 text-muted-foreground animate-spin" />
				) : (
					<Circle className="size-5 text-muted-foreground" />
				)}
			</div>
			<div className="flex-1 min-w-0">
				<p className="font-medium">{label}</p>
				{log?.message && (
					<p className="text-muted-foreground text-sm">{log.message}</p>
				)}
				{log?.output && log.output.length > 0 && (
					<pre className="mt-2 p-2 bg-muted rounded text-xs overflow-x-auto">
						{log.output.join("\n")}
					</pre>
				)}
			</div>
		</div>
	);
}
