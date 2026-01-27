<?php

namespace App\Jobs;

use App\Concerns\HandlesProvisioning;
use App\Enums\ProvisioningStatus;
use App\Models\Provisioning;
use App\Models\Server;
use App\Models\SshKey;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Process;

class UpdateServerJob implements ShouldBeUnique, ShouldQueue
{
    use HandlesProvisioning, Queueable;

    public int $timeout = 600;

    public int $maxExceptions = 1;

    public int $tries = 0;

    public function __construct(
        public Provisioning $provisioning,
        public Server $server,
        public SshKey $sshKey,
    ) {}

    public function uniqueFor(): int
    {
        return 600;
    }

    public function handle(): void
    {
        $this->provisioning->update([
            'started_at' => now(),
            'status' => ProvisioningStatus::Running,
        ]);

        $cluster = $this->server->cluster;

        if (! $cluster?->isAvailable()) {
            $this->failProvisioning('Cluster is not available.');

            return;
        }

        $host = $this->server->host;
        if (! $host) {
            $this->failProvisioning('Server has no IP address configured.');

            return;
        }

        $keyPath = static::writeKeyToTempFile($this->sshKey->private_key);

        try {
            $target = "{$this->server->ssh_user}@{$host}";
            $script = base_path('bin/provision-cluster.sh');

            $cmd = [$script, $target, $keyPath];

            $this->provisioning->logs()->create([
                'category' => 'info',
                'message' => "Updating server {$this->server->name} ({$host})...",
                'is_output' => false,
                'created_at' => now(),
            ]);

            $result = Process::timeout($this->timeout)
                ->env(['UNCLOUD_API_KEY' => $cluster->api_key])
                ->run($cmd, function (string $type, string $line) {
                    foreach (explode("\n", $line) as $singleLine) {
                        $this->parseLine(trim($singleLine));
                    }
                });

            if (! $result->successful()) {
                throw new \RuntimeException(sprintf(
                    "Update script failed (exit %d)\nSTDOUT: %s\nSTDERR: %s",
                    $result->exitCode(),
                    $result->output(),
                    $result->errorOutput(),
                ));
            }

            $this->server->update(['ssh_key_id' => $this->sshKey->id]);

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
}
