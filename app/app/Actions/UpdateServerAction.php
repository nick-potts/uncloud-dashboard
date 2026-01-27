<?php

namespace App\Actions;

use App\Enums\ProvisioningStatus;
use App\Jobs\UpdateServerJob;
use App\Models\Provisioning;
use App\Models\Server;
use App\Models\SshKey;

class UpdateServerAction
{
    public function __invoke(string $id, Server $server, ?SshKey $sshKey = null): Provisioning
    {
        $sshKeyToUse = $sshKey ?? $server->sshKey;

        if (! $sshKeyToUse) {
            throw new \InvalidArgumentException('Server has no SSH key configured and none was provided.');
        }

        $provisioning = $server->cluster->workspace->provisionings()->create([
            'id' => $id,
            'status' => ProvisioningStatus::Pending,
        ]);

        UpdateServerJob::dispatch(
            $provisioning,
            $server,
            $sshKeyToUse,
        );

        return $provisioning;
    }
}
