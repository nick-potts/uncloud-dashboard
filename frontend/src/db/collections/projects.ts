import { queryCollectionOptions } from "@tanstack/query-db-collection";
import { createCollection } from "@tanstack/react-db";
import type { QueryClient } from "@tanstack/react-query";
import { createProject, liveListProjects } from "@/api/sdk.gen";
import type { ProjectResource } from "@/api/types.gen";
import type { EnvironmentCollection } from "./environments";

export function createProjectsCollection(queryClient: QueryClient) {
  return createCollection(
    queryCollectionOptions({
      id: "projects",
      queryKey: ["live", "projects"],
      queryClient,
      getKey: (item: ProjectResource) => item.id,
      queryFn: async (): Promise<ProjectResource[]> => {
        const { data } = await liveListProjects({ throwOnError: true });
        return data;
      },
      refetchInterval: 30_000,
    }),
  );
}

export type ProjectsCollection = ReturnType<typeof createProjectsCollection>;
