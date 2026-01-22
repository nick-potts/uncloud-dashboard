import type { ServerResource } from "@/api/types.gen";
import {
	Card,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card";

interface ServerCardProps {
	server: ServerResource;
}

export default function ServerCard({ server }: ServerCardProps) {
	return (
		<Card>
			<CardHeader>
				<CardTitle>{server.name}</CardTitle>
				<CardDescription className="font-mono">{server.public_ip ?? "No IP"}</CardDescription>
			</CardHeader>
		</Card>
	);
}
