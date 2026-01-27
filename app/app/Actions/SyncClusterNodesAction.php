<?php

namespace App\Actions;

use App\Models\Cluster;
use App\Models\Server;
use Illuminate\Support\Collection;

class SyncClusterNodesAction
{
    /**
     * @param  Collection<int, \App\Data\Cluster\MachineConfig>  $nodes
     */
    public function __invoke(Cluster $cluster, Collection $nodes): void
    {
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
}
