import type { QueryClient } from "@tanstack/react-query";
import type Echo from "laravel-echo";
import { createProjectAction } from "./actions/createProject";
import { createProvisioningAction } from "./actions/createProvisioning";
import { createServiceAction } from "./actions/createService";
import { createSshKeyAction } from "./actions/createSshKey";
import { createEnvironmentsCollection } from "./collections/environments";
import { createProjectsCollection } from "./collections/projects";
import { createProvisioningsCollection } from "./collections/provisionings";
import { createServersCollection } from "./collections/servers";
import { createServicesCollection } from "./collections/services";
import { createSshKeysCollection } from "./collections/ssh-keys";
import { createWorkspacesCollection } from "./collections/workspaces";
import type {
  EnvironmentResource,
  ProjectResource,
  ProvisioningResource,
  ServiceResource,
  SshKeyResource,
  WorkspaceResource,
} from "@/api";

export type DB = ReturnType<typeof createDB>;

export function createDB(
  queryClient: QueryClient,
  echo: InstanceType<typeof Echo<"reverb">> | undefined,
) {
  // Global collections
  const workspaces = createWorkspacesCollection(queryClient);
  const environments = createEnvironmentsCollection(queryClient);
  const projects = createProjectsCollection(queryClient);
  const servers = createServersCollection(queryClient);
  const services = createServicesCollection(queryClient);
  const sshKeys = createSshKeysCollection(queryClient);
  const provisionings = createProvisioningsCollection(queryClient);

  // Eagerly preload all collections (fire and forget)
  workspaces.preload();
  projects.preload();
  environments.preload();
  services.preload();
  sshKeys.preload();
  provisionings.preload();
  servers.preload();

  // Subscribe to workspace-scoped broadcast events
  function subscribeToWorkspace(workspaceId: string | number) {
    if (!echo) return;

    console.log("subscribing to workspace", workspaceId);

    echo
      .private(`workspaces.${workspaceId}`)
      // Workspace events
      .listen(".WorkspaceCreated", (e: { model: WorkspaceResource }) =>
        workspaces.utils.writeInsert(e.model),
      )
      .listen(".WorkspaceUpdated", (e: { model: WorkspaceResource }) =>
        workspaces.utils.writeUpsert(e.model),
      )
      .listen(".WorkspaceDeleted", (e: { model: WorkspaceResource }) =>
        workspaces.utils.writeDelete(e.model.id),
      )
      // Project events
      .listen(".ProjectCreated", (e: { model: ProjectResource }) =>
        projects.utils.writeInsert(e.model),
      )
      .listen(".ProjectUpdated", (e: { model: ProjectResource }) =>
        projects.utils.writeUpsert(e.model),
      )
      .listen(".ProjectDeleted", (e: { model: ProjectResource }) =>
        projects.utils.writeDelete(e.model.id),
      )
      // Environment events
      .listen(".EnvironmentCreated", (e: { model: EnvironmentResource }) =>
        environments.utils.writeInsert(e.model),
      )
      .listen(".EnvironmentUpdated", (e: { model: EnvironmentResource }) =>
        environments.utils.writeUpsert(e.model),
      )
      .listen(".EnvironmentDeleted", (e: { model: EnvironmentResource }) =>
        environments.utils.writeDelete(e.model.id),
      )
      // Service events
      .listen(".ServiceCreated", (e: { model: ServiceResource }) =>
        services.utils.writeInsert(e.model),
      )
      .listen(".ServiceUpdated", (e: { model: ServiceResource }) =>
        services.utils.writeUpsert(e.model),
      )
      .listen(".ServiceDeleted", (e: { model: ServiceResource }) =>
        services.utils.writeDelete(e.model.id),
      )
      // SshKey events
      .listen(".SshKeyCreated", (e: { model: SshKeyResource }) =>
        sshKeys.utils.writeInsert(e.model),
      )
      .listen(".SshKeyUpdated", (e: { model: SshKeyResource }) =>
        sshKeys.utils.writeUpsert(e.model),
      )
      .listen(".SshKeyDeleted", (e: { model: SshKeyResource }) =>
        sshKeys.utils.writeDelete(e.model.id),
      )
      // Provisioning events
      .listen(".ProvisioningCreated", (e: { model: ProvisioningResource }) =>
        provisionings.utils.writeInsert(e.model),
      )
      .listen(".ProvisioningUpdated", (e: { model: ProvisioningResource }) => {
        console.log("[ProvisioningUpdated]", e.model);
        provisionings.utils.writeUpsert(e.model);
      })
      .listen(".ProvisioningDeleted", (e: { model: ProvisioningResource }) =>
        provisionings.utils.writeDelete(e.model.id),
      );
  }

  function unsubscribeFromWorkspace(workspaceId: string | number) {
    echo?.leave(`workspaces.${workspaceId}`);
  }

  // Auto-subscribe to all workspaces
  if (echo) {
    const subscribedIds = new Set<string>();

    workspaces.subscribeChanges((changes) => {
      for (const change of changes) {
        if (change.type === "insert" && change.value?.id) {
          if (!subscribedIds.has(change.value.id)) {
            subscribedIds.add(change.value.id);
            subscribeToWorkspace(change.value.id);
          }
        } else if (change.type === "delete" && change.key) {
          const key = change.key as string;
          if (subscribedIds.has(key)) {
            subscribedIds.delete(key);
            unsubscribeFromWorkspace(key);
          }
        }
      }
    });
  }

  return {
    workspaces,
    projects,
    environments,
    servers,
    services,
    sshKeys,
    provisionings,
    subscribeToWorkspace,
    unsubscribeFromWorkspace,
    actions: {
      createProject: createProjectAction(projects, environments),
      createProvisioning: createProvisioningAction(provisionings),
      createService: createServiceAction(services),
      createSshKey: createSshKeyAction(sshKeys),
    },
  };
}
