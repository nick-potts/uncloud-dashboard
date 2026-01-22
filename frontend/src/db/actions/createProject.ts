import { createProject } from "@/api/sdk.gen";
import type { CreateProjectData, ProjectResource } from "@/api/types.gen";
import type { ProjectsCollection } from "../collections/projects";
import type { WorkspacesCollection } from "../collections/workspaces";

export function createProjectAction(
	projects: ProjectsCollection,
	workspaces: WorkspacesCollection,
) {
	return async (
		data: Pick<CreateProjectData, "path" | "body">,
	): Promise<ProjectResource> => {
		const { data: project } = await createProject({
			...data,
			throwOnError: true,
		});

		// Update the projects collection
		await projects.preload();
		projects.utils.writeUpsert(project);
		await workspaces.preload();
		workspaces.utils.writeUpsert(project.workspace);

		return project;
	};
}
