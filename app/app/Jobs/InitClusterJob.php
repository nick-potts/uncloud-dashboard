<?php

namespace App\Jobs;

use App\Concerns\HandlesProvisioning;
use App\Enums\ProvisioningStatus;
use App\Models\Cluster;
use App\Models\Provisioning;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

class InitClusterJob implements ShouldBeUnique, ShouldQueue
{
    use HandlesProvisioning, Queueable;

    public int $timeout = 600;

    public int $maxExceptions = 1;

    public int $tries = 0;

    private string $apiKey;

    private ?string $apiUrl = null;

    public function __construct(
        public Provisioning $provisioning,
        public string $host,
        public string $sshPrivateKey,
        public string $sshUser = 'root',
    ) {
        $this->apiKey = Str::random(32);
    }

    public function uniqueFor(): int
    {
        return 600;
    }

    public function handle(): void
    {
        $this->provisioning->update([
            'started_at' => now(),
        ]);

        $workspace = $this->provisioning->workspace;

        if ($workspace->cluster) {
            $this->failProvisioning('Cluster already exists for this workspace.');

            return;
        }

        $existingProvisioning = Provisioning::query()
            ->where('workspace_id', $workspace->id)
            ->where('id', '!=', $this->provisioning->id)
            ->where(function ($query) {
                $query->where('status', ProvisioningStatus::Pending)
                    ->orWhere(function ($query) {
                        $query->where('status', ProvisioningStatus::Running)
                            ->where(function ($query) {
                                $query->whereNull('started_at')
                                    ->orWhere('started_at', '>=', now()->subMinutes(10));
                            });
                    });
            })
            ->first();

        if ($existingProvisioning) {
            $this->failProvisioning('Another cluster initialization is already in progress.');

            return;
        }

        Provisioning::query()
            ->where('workspace_id', $workspace->id)
            ->where('id', '!=', $this->provisioning->id)
            ->where('status', ProvisioningStatus::Running)
            ->where('started_at', '<', now()->subMinutes(10))
            ->update([
                'status' => ProvisioningStatus::Failed,
                'error_message' => 'Provisioning timed out.',
                'completed_at' => now(),
            ]);

        $this->provisioning->update([
            'status' => ProvisioningStatus::Running,
        ]);

        $keyPath = static::writeKeyToTempFile($this->sshPrivateKey);

        try {
            $target = "{$this->sshUser}@{$this->host}";
            $script = base_path('bin/provision-cluster.sh');

            $cmd = [$script, $target, $keyPath];

            $result = Process::timeout($this->timeout)
                ->env(['UNCLOUD_API_KEY' => $this->apiKey])
                ->run($cmd, function (string $type, string $line) {
                    foreach (explode("\n", $line) as $singleLine) {
                        $this->parseLine(trim($singleLine));
                    }
                });

            if (! $result->successful()) {
                throw new \RuntimeException(sprintf(
                    "Provisioning script failed (exit %d)\nSTDOUT: %s\nSTDERR: %s",
                    $result->exitCode(),
                    $result->output(),
                    $result->errorOutput(),
                ));
            }

            if (! $this->apiUrl) {
                throw new \RuntimeException('Provisioning completed but no api_url was received');
            }

            Cluster::create([
                'workspace_id' => $workspace->id,
                'name' => $workspace->name,
                'api_url' => $this->apiUrl,
                'api_key' => $this->apiKey,
                'status' => 'available',
            ]);

            $this->provisioning->update([
                'status' => ProvisioningStatus::Completed,
                'completed_at' => now(),
            ]);
        } finally {
            if ($keyPath && file_exists($keyPath)) {
                unlink($keyPath);
            }
        }
    }

    protected function handleApiUrlLine(string $url): void
    {
        $this->apiUrl = $url;
    }
}
