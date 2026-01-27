import { createOptimisticAction, type Transaction } from "@tanstack/react-db";
import { createProject } from "@/api/sdk.gen";
import type { ProjectResource, EnvironmentResource } from "@/api/types.gen";
import type { ProjectsCollection } from "../collections/projects";
import type { EnvironmentCollection } from "../collections/environments";
import { uuidv7 } from "uuidv7";
import generateRandomName from "adjective-noun-generator";

type CreateProjectInput = {
  workspace_id: string;
  name?: string;
};

export function createProjectAction(
  projects: ProjectsCollection,
  environments: EnvironmentCollection,
) {
  const action = createOptimisticAction<CreateProjectInput>({
    onMutate: ({ workspace_id, name }) => {
      const projectId = uuidv7();
      const environmentId = uuidv7();

      // Insert project optimistically
      projects.insert({
        id: projectId,
        default_environment_id: environmentId,
        name:
          name ?? generateRandomName({ separator: "-", caseStyle: "lower" }),
        workspace_id,
        environments_count: 1,
        services_count: 0,
        created_at: null,
        updated_at: null,
      } satisfies ProjectResource);

      // Insert environment optimistically
      environments.insert({
        id: environmentId,
        project_id: projectId,
        workspace_id,
        name: "Production",
        created_at: null,
        updated_at: null,
      } satisfies EnvironmentResource);
    },
    mutationFn: async (_, { transaction }) => {
      // Persist to server
      console.log(transaction.mutations);
      const request = await Promise.all(
        transaction.mutations
          .filter((m) => m.collection.id === "projects")
          .map(async (mutation) => {
            const modified = mutation.modified as ProjectResource;
            return createProject({
              body: {
                id: modified.id,
                default_environment_id: modified.default_environment_id!,
                maybe_name: modified.name,
              },
              path: {
                workspace: modified.workspace_id,
              },
              throwOnError: true,
            });
          }),
      );

      const data = request[0].data;
      projects.utils.writeUpsert(data);
      if (data.default_environment) {
        environments.utils.writeUpsert(data.default_environment);
      }

      // not needed but why not?
      Promise.all([projects.utils.refetch(), environments.utils.refetch()]);
    },
  });

  return (workspace_id: string, name?: string) =>
    action({ workspace_id, name }) as unknown as Transaction<ProjectResource>;
}
