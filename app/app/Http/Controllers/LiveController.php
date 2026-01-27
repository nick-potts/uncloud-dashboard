<?php

namespace App\Http\Controllers;

use App\Http\Resources\CanvasNodeResource;
use App\Http\Resources\EnvironmentResource;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\ProvisioningResource;
use App\Http\Resources\ServerResource;
use App\Http\Resources\ServiceResource;
use App\Http\Resources\SshKeyResource;
use App\Http\Resources\WorkspaceResource;
use App\Models\CanvasNode;
use App\Models\Server;
use App\Models\User;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use GuzzleHttp\Promise\Utils;
use Illuminate\Container\Attributes\Authenticated;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;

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
            ->load(['projects' => fn ($q) => $q->with('environments')->withCount(['services', 'environments'])])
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
            ->load('cluster', 'services.envVars', 'services.httpEndpoints', 'services.imageSource', 'services.deploymentConfigs', 'services.workspace.cluster')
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
     * Returns all servers/nodes from all workspace clusters, synced from the cluster API.
     *
     * @response AnonymousResourceCollection<ServerResource>
     */
    #[Endpoint(operationId: 'liveListServers')]
    public function servers(#[Authenticated] User $user): AnonymousResourceCollection
    {
        $workspaces = $user->workspaces->load('cluster');

        $clustersWithClients = $workspaces
            ->filter(fn ($workspace) => $workspace->cluster?->client() !== null)
            ->pluck('cluster');

        if ($clustersWithClients->isEmpty()) {
            return ServerResource::collection([]);
        }

        $promises = $clustersWithClients
            ->mapWithKeys(fn ($cluster) => [$cluster->id => $cluster->client()->nodes()])
            ->all();

        $results = Utils::settle($promises)->wait();

        foreach ($results as $clusterId => $result) {
            $cluster = $clustersWithClients->firstWhere('id', $clusterId);

            if ($result['state'] === 'rejected') {
                Log::warning('Failed to fetch nodes for cluster', [
                    'cluster_id' => $clusterId,
                    'error' => $result['reason']->getMessage(),
                ]);

                continue;
            }

            $nodes = collect($result['value']);
            $existingMachineIds = [];

            foreach ($nodes as $node) {
                $existingMachineIds[] = $node->id;

                Server::updateOrCreate(
                    [
                        'cluster_id' => $cluster->id,
                        'machine_id' => $node->id,
                    ],
                    [
                        'name' => $node->name,
                        'public_ip' => $node->publicIp,
                        'management_ip' => $node->managementIp,
                        'subnet' => $node->subnet,
                        'status' => $node->status,
                    ]
                );
            }

            $cluster->servers()
                ->whereNotIn('machine_id', $existingMachineIds)
                ->delete();
        }

        $clusterIds = $clustersWithClients->pluck('id');
        /** @var Server[] $servers */
        $servers = Server::whereIn('cluster_id', $clusterIds)->get();

        return ServerResource::collection($servers);
    }

    /**
     * List all canvas nodes (live)
     *
     * Returns all canvas nodes across all workspaces.
     */
    #[Endpoint(operationId: 'liveListCanvasNodes')]
    public function canvasNodes(#[Authenticated] User $user): AnonymousResourceCollection
    {
        $serviceIds = $user->workspaces
            ->load('services')
            ->flatMap->services
            ->pluck('id');

        $canvasNodes = CanvasNode::query()
            ->where('canvasable_type', \App\Models\Service::class)
            ->whereIn('canvasable_id', $serviceIds)
            ->get();

        return CanvasNodeResource::collection($canvasNodes);
    }
}
