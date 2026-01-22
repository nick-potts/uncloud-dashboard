import { createFileRoute } from "@tanstack/react-router";
import { Globe, Network, Server } from "lucide-react";
import {
	Card,
	CardContent,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card";

export const Route = createFileRoute(
	"/_auth/_main/workspaces/$workspaceId/_main/servers/$serverId/",
)({
	component: ServerPage,
});

function ServerPage() {
	const { server } = Route.useRouteContext();

	return (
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
	);
}
