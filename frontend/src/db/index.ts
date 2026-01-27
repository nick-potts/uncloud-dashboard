import type { QueryClient } from "@tanstack/react-query";
import type Echo from "laravel-echo";
import { createProjectAction } from "./actions/createProject";
import { createProvisioningAction } from "./actions/createProvisioning";
import { createServiceAction } from "./actions/createService";
import { createSshKeyAction } from "./actions/createSshKey";
import { updateServerProvisioningAction } from "./actions/updateServerProvisioning";
import { createCanvasNodesCollection } from "./collections/canvas-nodes";
import { createEnvironmentsCollection } from "./collections/environments";
import { createProjectsCollection } from "./collections/projects";
import { createProvisioningsCollection } from "./collections/provisionings";
import { createServersCollection } from "./collections/servers";
import { createServicesCollection } from "./collections/services";
import { createSshKeysCollection } from "./collections/ssh-keys";
import { createWorkspacesCollection } from "./collections/workspaces";
import type {Collection} from "@tanstack/db";
// @ts-expect-error type error
import type {PusherPrivateChannel} from "laravel-echo/src/channel";

export type DB = ReturnType<typeof createDB>;



export function createDB(
  queryClient: QueryClient,
  echo: InstanceType<typeof Echo<"reverb">> | undefined,
) {
  // Add new collections here — events auto-subscribe using the Laravel model name
  const collections = {
    workspaces: { model: "Workspace", collection: createWorkspacesCollection(queryClient) },
    canvasNodes: { model: "CanvasNode", collection: createCanvasNodesCollection(queryClient) },
    environments: { model: "Environment", collection: createEnvironmentsCollection(queryClient) },
    projects: { model: "Project", collection: createProjectsCollection(queryClient) },
    servers: { model: "Server", collection: createServersCollection(queryClient) },
    services: { model: "Service", collection: createServicesCollection(queryClient) },
    sshKeys: { model: "SshKey", collection: createSshKeysCollection(queryClient) },
    provisionings: { model: "Provisioning", collection: createProvisioningsCollection(queryClient) },
  };

  // Preload all collections
  for (const { collection } of Object.values(collections)) {
    collection.preload().finally();
  }

  // Subscribe to workspace-scoped broadcast events
  function subscribeToWorkspace(workspaceId: string | number) {
    if (!echo) return;

    console.log("subscribing to workspace", workspaceId);

    const channel = echo.private(`workspaces.${workspaceId}`);

    for (const { model, collection } of Object.values(collections)) {
      subscribeCollection(channel, model, collection as unknown as Collection);
    }
  }

  function unsubscribeFromWorkspace(workspaceId: string | number) {
    echo?.leave(`workspaces.${workspaceId}`);
  }

  autoSubscribeWorkspaces(collections.workspaces.collection, subscribeToWorkspace, unsubscribeFromWorkspace);

  return {
    workspaces: collections.workspaces.collection,
    canvasNodes: collections.canvasNodes.collection,
    projects: collections.projects.collection,
    environments: collections.environments.collection,
    servers: collections.servers.collection,
    services: collections.services.collection,
    sshKeys: collections.sshKeys.collection,
    provisionings: collections.provisionings.collection,
    actions: {
      createProject: createProjectAction(collections.projects.collection, collections.environments.collection),
      createProvisioning: createProvisioningAction(collections.provisionings.collection),
      createService: createServiceAction(collections.services.collection, collections.canvasNodes.collection),
      createSshKey: createSshKeyAction(collections.sshKeys.collection),
      updateServerProvisioning: updateServerProvisioningAction(collections.provisionings.collection),
    },
  };
}


type BaseResource = { id: string; updated_at?: string | null };

function subscribeCollection(
  channel: PusherPrivateChannel<'reverb'>,
  model: string,
  collection: Collection,
) {
  channel
    .listen(`.${model}Created`, (e: { model: BaseResource }) => collection.utils.writeInsert(e.model))
    .listen(`.${model}Updated`, (e: { model: BaseResource }) => {
      const existing = collection.get(e.model.id);
      if (existing?.updated_at && e.model.updated_at && existing.updated_at >= e.model.updated_at) {
        return; // Skip stale update
      }
      collection.utils.writeUpsert(e.model);
    })
    .listen(`.${model}Deleted`, (e: { model: BaseResource }) => collection.utils.writeDelete(e.model.id));
}

function autoSubscribeWorkspaces(
  workspaces: { subscribeChanges: (cb: (changes: { type: string; value?: { id: string }; key?: unknown }[]) => void) => void },
  subscribe: (id: string) => void,
  unsubscribe: (id: string) => void,
) {
  const subscribedIds = new Set<string>();

  workspaces.subscribeChanges((changes) => {
    for (const change of changes) {
      if (change.type === "insert" && change.value?.id) {
        if (!subscribedIds.has(change.value.id)) {
          subscribedIds.add(change.value.id);
          subscribe(change.value.id);
        }
      } else if (change.type === "delete" && change.key) {
        const key = change.key as string;
        if (subscribedIds.has(key)) {
          subscribedIds.delete(key);
          unsubscribe(key);
        }
      }
    }
  });
}