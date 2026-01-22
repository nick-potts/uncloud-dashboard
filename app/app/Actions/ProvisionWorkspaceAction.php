<?php

namespace App\Actions;

use App\Enums\ProvisioningStatus;
use App\Jobs\InitClusterJob;
use App\Models\Provisioning;
use App\Models\SshKey;
use App\Models\Workspace;

class ProvisionWorkspaceAction
{
    public function __invoke(Workspace $workspace, string $host, SshKey $sshKey, string $sshUser = 'root'): Provisioning
    {
        $provisioning = $workspace->provisionings()->create([
            'status' => ProvisioningStatus::Pending,
        ]);

        if ($workspace->cluster()) {
            // TODO: add server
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
