import { Slash } from "lucide-react";
import EnvironmentSelector from "./EnvironmentSelector";
import ProjectSelector from "./ProjectSelector";

interface EnvironmentHeaderProps {
	workspaceId: string;
	projectId: string;
	environmentId: string;
}

export default function EnvironmentHeader({
	workspaceId,
	projectId,
	environmentId,
}: EnvironmentHeaderProps) {
	return (
		<div className="flex items-center gap-1">
			<ProjectSelector
				currentProjectId={projectId}
				workspaceId={workspaceId}
			/>

			<Slash className="size-5 text-muted-foreground/50 -rotate-12" />

			<EnvironmentSelector
				currentEnvironmentId={environmentId}
				workspaceId={workspaceId}
				projectId={projectId}
			/>

		</div>
	);
}