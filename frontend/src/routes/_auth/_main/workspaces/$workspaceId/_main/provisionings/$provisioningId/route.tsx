import { createFileRoute, notFound } from "@tanstack/react-router";

export const Route = createFileRoute(
  "/_auth/_main/workspaces/$workspaceId/_main/provisionings/$provisioningId",
)({
  beforeLoad: async ({ params, context: { db } }) => {
    await db.provisionings.preload();
    const provisioning = db.provisionings.get(params.provisioningId);
    if (!provisioning) throw notFound({});
    return { provisioning };
  },
});
