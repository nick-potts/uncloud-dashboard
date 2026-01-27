<?php

namespace App\Jobs;

use App\Enums\ProvisioningStatus;
use App\Models\Provisioning;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class AddServerJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public int $maxExceptions = 1;

    public int $tries = 0;

    public function __construct(
        public Provisioning $provisioning,
        public string $host,
        public string $sshPrivateKey,
        public string $sshUser = 'root',
    ) {}

    public function uniqueId(): string
    {
        return 'add-server:'.$this->provisioning->id;
    }

    public function uniqueFor(): int
    {
        return 300;
    }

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

    public function failed(?Throwable $exception): void
    {
        $errorMessage = $exception?->getMessage() ?? 'Unknown error';

        $this->provisioning->logs()->create([
            'category' => 'error',
            'message' => $errorMessage,
            'is_output' => false,
            'created_at' => now(),
        ]);

        $this->provisioning->update([
            'status' => ProvisioningStatus::Failed,
            'error_message' => $errorMessage,
            'completed_at' => now(),
        ]);
    }

    private function failProvisioning(string $message): void
    {
        $this->provisioning->update([
            'status' => ProvisioningStatus::Failed,
            'error_message' => $message,
            'completed_at' => now(),
        ]);
    }
}
