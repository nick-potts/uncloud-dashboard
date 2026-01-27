import type { ServerResource } from "@/api/types.gen";
import { Badge } from "@/components/ui/badge";
import {
	Card,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card";
import { membershipStateBadgeVariant } from "@/lib/membership-state";

interface ServerCardProps {
	server: ServerResource;
}

export default function ServerCard({ server }: ServerCardProps) {
	return (
		<Card>
			<CardHeader>
				<div className="flex items-center justify-between">
					<CardTitle>{server.name}</CardTitle>
					<Badge variant={membershipStateBadgeVariant(server.status)}>
						{server.status}
					</Badge>
				</div>
				<CardDescription className="font-mono">{server.public_ip ?? "No IP"}</CardDescription>
			</CardHeader>
		</Card>
	);
}
