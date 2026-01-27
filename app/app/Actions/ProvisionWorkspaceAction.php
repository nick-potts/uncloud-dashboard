<?php

namespace App\Actions;

use App\Enums\ProvisioningStatus;
use App\Jobs\AddServerJob;
use App\Jobs\InitClusterJob;
use App\Models\Provisioning;
use App\Models\SshKey;
use App\Models\Workspace;

class ProvisionWorkspaceAction
{
    public function __invoke(string $id, Workspace $workspace, string $host, SshKey $sshKey, string $sshUser = 'root'): Provisioning
    {
        if (Provisioning::query()->where('id', $id)->exists()) {
            throw new \InvalidArgumentException('Provisioning already exists.');
        }

        $provisioning = $workspace->provisionings()->create([
            'id' => $id,
            'status' => ProvisioningStatus::Pending,
        ]);

        if ($workspace->cluster?->isAvailable()) {
            AddServerJob::dispatch(
                $provisioning,
                $host,
                $sshKey->private_key,
                $sshUser,
            );
        } else {
            InitClusterJob::dispatch(
                $provisioning,
                $host,
                $sshKey->private_key,
                $sshUser,
            );
        }

        return $provisioning;
    }
}
