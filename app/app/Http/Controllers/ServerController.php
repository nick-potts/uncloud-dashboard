<?php

namespace App\Http\Controllers;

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
    public function index(#[Authenticated] User $user, Workspace $workspace): AnonymousResourceCollection
    {
        $cluster = $workspace->cluster;
        $client = $cluster?->client();

        if ($client === null) {
            return ServerResource::collection([]);
        }

        $nodes = collect($client->nodes()->wait());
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
