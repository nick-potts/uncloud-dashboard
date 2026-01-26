<?php

namespace App\Jobs;

use App\Enums\ProvisioningStatus;
use App\Models\Cluster;
use App\Models\Provisioning;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Throwable;

class InitClusterJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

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

    public function uniqueId(): string
    {
        return 'init-cluster:'.$this->provisioning->id;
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

        $keyPath = $this->writeKeyToTempFile($this->sshPrivateKey);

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

    private function parseLine(string $line): void
    {
        if (empty($line)) {
            return;
        }

        // Parse special api_url line: [api_url] https://...
        if (preg_match('/^\[api_url\]\s*(.+)$/', $line, $matches)) {
            $this->apiUrl = trim($matches[1]);

            return;
        }

        // Parse: [category] message or [category:output] message
        if (preg_match('/^\[([^\]]+)\]\s*(.+)$/', $line, $matches)) {
            $category = $matches[1];
            $message = $matches[2];

            $this->provisioning->logs()->create([
                'category' => str_replace(':output', '', $category),
                'message' => $message,
                'is_output' => str_contains($category, ':output'),
                'created_at' => now(),
            ]);
        }
    }

    private function writeKeyToTempFile(string $privateKey): string
    {
        $keyPath = tempnam(sys_get_temp_dir(), 'ssh_key_');
        file_put_contents($keyPath, $privateKey);
        chmod($keyPath, 0600);

        return $keyPath;
    }
}
