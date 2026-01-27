<?php

namespace App\Http\Controllers;

use App\Actions\SyncClusterNodesAction;
use App\Actions\UpdateServerAction;
use App\Http\Resources\ProvisioningResource;
use App\Http\Resources\ServerResource;
use App\Models\Server;
use App\Models\User;
use App\Models\Workspace;
use App\Rules\NotExists;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Server')]
class ServerController extends Controller
{
    /**
     * List servers
     *
     * Returns all servers in a workspace cluster, synced from the cluster API.
     */
    #[Endpoint(operationId: 'listServers')]
    public function index(#[Authenticated] User $user, Workspace $workspace, SyncClusterNodesAction $sync): AnonymousResourceCollection
    {
        $cluster = $workspace->cluster;
        $client = $cluster?->client();

        if ($client === null) {
            return ServerResource::collection([]);
        }

        $nodes = collect($client->nodes()->wait());
        $sync($cluster, $nodes);

        return ServerResource::collection($cluster->servers()->get());
    }

    /**
     * Update server
     *
     * Triggers an update on a server by running provision-cluster-remote.sh.
     */
    #[Endpoint(operationId: 'updateServer')]
    public function update(Request $request, Workspace $workspace, Server $server, UpdateServerAction $action): ProvisioningResource
    {
        $validated = $request->validate([
            'id' => ['required', 'uuid', new NotExists('provisionings', 'id')],
            'ssh_key_id' => ['sometimes', 'uuid', 'exists:ssh_keys,id'],
        ]);

        $newSshKey = isset($validated['ssh_key_id'])
            ? $workspace->sshKeys()->findOrFail($validated['ssh_key_id'])
            : null;

        $provisioning = $action(
            $validated['id'],
            $server,
            $newSshKey,
        );

        return ProvisioningResource::make($provisioning);
    }
}
