import { createFileRoute, notFound } from "@tanstack/react-router";

export const Route = createFileRoute(
  "/_auth/_main/workspaces/$workspaceId/projects/$projectId",
)({
  beforeLoad: async ({ params, context: { db } }) => {
    await db.projects.preload();
    const project = db.projects.get(params.projectId);
    if (!project) {
      console.log("env not found");
      throw notFound({});
    }
    return { project };
  },
});
