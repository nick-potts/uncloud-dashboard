import { useState } from "react";
import { useLiveSuspenseQuery, eq } from "@tanstack/react-db";
import { createFileRoute, useNavigate } from "@tanstack/react-router";
import { Globe, Network, RefreshCw, Server } from "lucide-react";
import { submitAction } from "@/lib/submit-action";
import {
	Card,
	CardContent,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import {
	AlertDialog,
	AlertDialogAction,
	AlertDialogCancel,
	AlertDialogContent,
	AlertDialogDescription,
	AlertDialogFooter,
	AlertDialogHeader,
	AlertDialogTitle,
} from "@/components/ui/alert-dialog";
import {
	Select,
	SelectContent,
	SelectItem,
	SelectTrigger,
	SelectValue,
} from "@/components/ui/select";
import { Label } from "@/components/ui/label";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/_main/servers/$serverId/",
)({
	component: ServerPage,
});

function ServerPage() {
	const { workspaceId, serverId } = Route.useParams();
	const { server, db } = Route.useRouteContext();
	const navigate = useNavigate();
	const [dialogOpen, setDialogOpen] = useState(false);
	const [selectedSshKeyId, setSelectedSshKeyId] = useState<string>("");
	const [isLoading, setIsLoading] = useState(false);

	const { data: sshKeys = [] } = useLiveSuspenseQuery(
		(q) =>
			q
				.from({ sshKey: db.sshKeys })
				.where(({ sshKey }) => eq(sshKey.workspace_id, workspaceId)),
		[workspaceId],
	);

	const handleUpdate = async (sshKeyId?: string) => {
		setIsLoading(true);
		const result = await submitAction(
			() =>
				db.actions.updateServerProvisioning({
					path: { workspace: workspaceId, server: serverId },
					body: sshKeyId ? { ssh_key_id: sshKeyId } : {},
				}),
			null,
		);
		setIsLoading(false);
		if (result.success) {
			setDialogOpen(false);
			navigate({
				to: "/workspaces/$workspaceId/provisionings/$provisioningId",
				params: { workspaceId, provisioningId: result.data.id },
			});
		}
	};

	const handleUpdateClick = () => {
		if (server.ssh_key_id) {
			handleUpdate();
		} else {
			setDialogOpen(true);
		}
	};

	return (
		<>
			<div className="flex justify-end mb-4">
				<Button onClick={handleUpdateClick} disabled={isLoading}>
					<RefreshCw className="size-4" />
					{isLoading ? "Updating..." : "Update"}
				</Button>
			</div>

			<div className="grid gap-4 md:grid-cols-2">
				<Card>
					<CardHeader className="flex flex-row items-center gap-3">
						<Globe className="size-5 text-muted-foreground" />
						<div>
							<CardTitle className="text-base">Public IP</CardTitle>
							<CardDescription>External network address</CardDescription>
						</div>
					</CardHeader>
					<CardContent>
						<p className="font-mono text-lg">
							{server.public_ip ?? "Not assigned"}
						</p>
					</CardContent>
				</Card>

				<Card>
					<CardHeader className="flex flex-row items-center gap-3">
						<Network className="size-5 text-muted-foreground" />
						<div>
							<CardTitle className="text-base">Subnet</CardTitle>
							<CardDescription>Internal network range</CardDescription>
						</div>
					</CardHeader>
					<CardContent>
						<p className="font-mono text-lg">
							{server.subnet ?? "Not configured"}
						</p>
					</CardContent>
				</Card>

				<Card>
					<CardHeader className="flex flex-row items-center gap-3">
						<Server className="size-5 text-muted-foreground" />
						<div>
							<CardTitle className="text-base">Management IP</CardTitle>
							<CardDescription>Internal management address</CardDescription>
						</div>
					</CardHeader>
					<CardContent>
						<p className="font-mono text-lg">
							{server.management_ip ?? "Not assigned"}
						</p>
					</CardContent>
				</Card>
			</div>

			<AlertDialog open={dialogOpen} onOpenChange={setDialogOpen}>
				<AlertDialogContent>
					<AlertDialogHeader>
						<AlertDialogTitle>Select SSH Key</AlertDialogTitle>
						<AlertDialogDescription>
							This server doesn't have an SSH key configured. Please select one to
							proceed with the update.
						</AlertDialogDescription>
					</AlertDialogHeader>
					<div className="space-y-2">
						<Label htmlFor="ssh-key-select">SSH Key</Label>
						<Select value={selectedSshKeyId} onValueChange={(v) => setSelectedSshKeyId(v ?? "")}>
							<SelectTrigger className="w-full" id="ssh-key-select">
								<SelectValue placeholder="Select an SSH key" />
							</SelectTrigger>
							<SelectContent>
								{sshKeys.map((key) => (
									<SelectItem key={key.id} value={key.id}>
										{key.name}
									</SelectItem>
								))}
							</SelectContent>
						</Select>
					</div>
					<AlertDialogFooter>
						<AlertDialogCancel disabled={isLoading}>Cancel</AlertDialogCancel>
						<AlertDialogAction
							onClick={() => handleUpdate(selectedSshKeyId)}
							disabled={!selectedSshKeyId || isLoading}
						>
							{isLoading ? "Updating..." : "Update Server"}
						</AlertDialogAction>
					</AlertDialogFooter>
				</AlertDialogContent>
			</AlertDialog>
		</>
	);
}
