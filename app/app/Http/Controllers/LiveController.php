<?php

namespace App\Http\Controllers;

use App\Http\Resources\EnvironmentResource;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\ProvisioningResource;
use App\Http\Resources\ServerResource;
use App\Http\Resources\ServiceResource;
use App\Http\Resources\SshKeyResource;
use App\Http\Resources\WorkspaceResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Concurrency;

#[Group('Live')]
class LiveController extends Controller
{
    /**
     * List all workspaces (live)
     *
     * Returns all workspaces across the account.
     */
    #[Endpoint(operationId: 'liveListWorkspaces')]
    public function workspaces(#[Authenticated] User $user): AnonymousResourceCollection
    {
        return WorkspaceResource::collection($user->workspaces);
    }

    /**
     * List all projects (live)
     *
     * Returns all projects across all workspaces.
     */
    #[Endpoint(operationId: 'liveListProjects')]
    public function projects(#[Authenticated] User $user): AnonymousResourceCollection
    {
        $projects = $user->workspaces
            ->load('projects.workspace', 'projects.environments', 'projects.services')
            ->flatMap->projects;

        return ProjectResource::collection($projects);
    }

    /**
     * List all environments (live)
     *
     * Returns all environments across all workspaces.
     */
    #[Endpoint(operationId: 'liveListEnvironments')]
    public function environments(#[Authenticated] User $user): AnonymousResourceCollection
    {
        $environments = $user->workspaces
            ->load('projects.environments.project')
            ->flatMap->projects
            ->flatMap->environments;

        return EnvironmentResource::collection($environments);
    }

    /**
     * List all services (live)
     *
     * Returns all services across all workspaces.
     */
    #[Endpoint(operationId: 'liveListServices')]
    public function services(#[Authenticated] User $user): AnonymousResourceCollection
    {
        $services = $user->workspaces
            ->load('services.envVars', 'services.httpEndpoints', 'services.imageSource', 'services.deploymentConfigs')
            ->flatMap->services;

        return ServiceResource::collection($services);
    }

    /**
     * List all SSH keys (live)
     *
     * Returns all SSH keys across all workspaces.
     */
    #[Endpoint(operationId: 'liveListSshKeys')]
    public function sshKeys(#[Authenticated] User $user): AnonymousResourceCollection
    {
        $sshKeys = $user->workspaces
            ->load('sshKeys')
            ->flatMap->sshKeys;

        return SshKeyResource::collection($sshKeys);
    }

    /**
     * List all provisionings (live)
     *
     * Returns all provisioning runs across all workspaces.
     */
    #[Endpoint(operationId: 'liveListProvisionings')]
    public function provisionings(#[Authenticated] User $user): AnonymousResourceCollection
    {
        $provisionings = $user->workspaces
            ->load('provisionings')
            ->flatMap->provisionings;

        return ProvisioningResource::collection($provisionings);
    }

    /**
     * List all servers (live)
     *
     * Returns all servers/nodes from all workspace clusters.
     */
    #[Endpoint(operationId: 'liveListServers')]
    public function servers(#[Authenticated] User $user): AnonymousResourceCollection
    {
        $workspaces = $user->workspaces;

        $tasks = $workspaces
            ->filter(fn ($workspace) => $workspace->cluster() !== null)
            ->mapWithKeys(fn ($workspace) => [
                $workspace->id => fn () => $workspace->cluster()->nodes() ?? [],
            ])
            ->all();

        $results = Concurrency::run($tasks);

        $nodes = collect($results)->flatten(1)->all();

        return ServerResource::collection($nodes);
    }
}
