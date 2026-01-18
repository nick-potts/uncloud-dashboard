import type { QueryClient } from "@tanstack/react-query";
import { projectsServicesStore, projectsStore } from "@/api/sdk.gen";
import type { ProjectResource, ServiceResource } from "@/api/types.gen";
import {
	createProjectsCollection,
	type ProjectsCollection,
} from "./collections/projects";
import {
	createServersCollection,
	type ServersCollection,
} from "./collections/servers";
import {
	createServicesCollection,
	type ServicesCollection,
} from "./collections/services";
import {
	createWorkspacesCollection,
	type WorkspacesCollection,
} from "./collections/workspaces";

export interface CreateProjectParams {
	workspaceId?: string;
	name?: string;
}

export interface CreateServiceParams {
	projectId: string;
	environmentId: string;
	name?: string;
}

export interface DB {
	// Global collections (using live endpoints)
	workspaces: WorkspacesCollection;
	projects: ProjectsCollection;
	services: ServicesCollection;

	// Servers still workspace-scoped (no live endpoint)
	getServersCollection: (workspaceId: string) => ServersCollection;

	// Actions that coordinate across collections
	actions: {
		createProject: (params: CreateProjectParams) => Promise<ProjectResource>;
		createService: (params: CreateServiceParams) => Promise<ServiceResource>;
	};
}

export function createDB(queryClient: QueryClient): DB {
	// Global collections
	const workspaces = createWorkspacesCollection(queryClient);
	const projects = createProjectsCollection(queryClient);
	const services = createServicesCollection(queryClient);

	// Cached workspace-scoped collections for servers
	const serversCache = new Map<string, ServersCollection>();

	const getServersCollection = (workspaceId: string): ServersCollection => {
		let collection = serversCache.get(workspaceId);
		if (!collection) {
			collection = createServersCollection(queryClient, workspaceId);
			serversCache.set(workspaceId, collection);
		}
		return collection;
	};

	// Actions
	const createProject = async (
		params: CreateProjectParams,
	): Promise<ProjectResource> => {
		const { data } = await projectsStore({
			body: {
				workspace_id: params.workspaceId,
				name: params.name,
			},
			throwOnError: true,
		});

		// Update the projects collection
		projects.utils.writeUpsert(data);
		workspaces.utils.writeUpsert(data.workspace);

		return data;
	};

	const createService = async (
		params: CreateServiceParams,
	): Promise<ServiceResource> => {
		const { data } = await projectsServicesStore({
			path: { user: Number(params.projectId) },
			body: {
				environment_id: params.environmentId,
				name: params.name,
			},
			throwOnError: true,
		});

		// Update the services collection
		services.utils.writeUpsert(data);

		return data;
	};

	return {
		workspaces,
		projects,
		services,
		getServersCollection,
		actions: {
			createProject,
			createService,
		},
	};
}
