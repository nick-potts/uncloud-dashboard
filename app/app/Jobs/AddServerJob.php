<?php

namespace App\Jobs;

use App\Concerns\HandlesProvisioning;
use App\Enums\ProvisioningStatus;
use App\Models\Provisioning;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AddServerJob implements ShouldBeUnique, ShouldQueue
{
    use HandlesProvisioning, Queueable;

    public int $timeout = 300;

    public int $maxExceptions = 1;

    public int $tries = 0;

    public function __construct(
        public Provisioning $provisioning,
        public string $host,
        public string $sshPrivateKey,
        public string $sshUser = 'root',
    ) {}

    public function handle(): void
    {
        $this->provisioning->update([
            'started_at' => now(),
            'status' => ProvisioningStatus::Running,
        ]);

        $workspace = $this->provisioning->workspace;
        $client = $workspace->cluster?->client();

        if ($client === null) {
            $this->failProvisioning('No cluster available for this workspace.');

            return;
        }

        $this->provisioning->logs()->create([
            'category' => 'info',
            'message' => "Adding server {$this->host} to cluster...",
            'is_output' => false,
            'created_at' => now(),
        ]);

        $client->addNode(
            host: $this->host,
            sshKey: $this->sshPrivateKey,
            user: $this->sshUser,
            publicIP: 'auto',
        );

        $this->provisioning->logs()->create([
            'category' => 'info',
            'message' => 'Server added to cluster successfully.',
            'is_output' => false,
            'created_at' => now(),
        ]);

        $this->provisioning->update([
            'status' => ProvisioningStatus::Completed,
            'completed_at' => now(),
        ]);
    }
}
