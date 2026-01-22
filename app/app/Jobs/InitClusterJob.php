<?php

namespace App\Jobs;

use App\Enums\ProvisioningStatus;
use App\Models\Provisioning;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Process;
use Throwable;

class InitClusterJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public int $maxExceptions = 1;

    public int $tries = 0;

    public function __construct(
        public Provisioning $provisioning,
        public string $host,
        public string $sshPrivateKey,
        public string $sshUser = 'root',
    ) {}

    /**
     * @return array<object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('init-cluster:'.$this->provisioning->workspace_id))
                ->expireAfter(10 * 60)
                ->dontRelease(),
        ];
    }

    public function handle(): void
    {
        $this->provisioning->update([
            'status' => ProvisioningStatus::Running,
            'started_at' => now(),
        ]);

        $keyPath = $this->writeKeyToTempFile($this->sshPrivateKey);

        try {
            $target = "{$this->sshUser}@{$this->host}";
            $script = base_path('bin/provision-cluster.sh');

            $cmd = [$script, $target, $keyPath];

            $result = Process::timeout($this->timeout)
                ->env(['UNCLOUD_API_KEY' => $this->provisioning->workspace->api_key])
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
        $this->provisioning->logs()->create([
            'category' => 'error',
            'message' => $exception?->getMessage() ?? 'Unknown error',
            'is_output' => false,
            'created_at' => now(),
        ]);

        $this->provisioning->update([
            'status' => ProvisioningStatus::Failed,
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
            $this->provisioning->workspace->update([
                'api_url' => trim($matches[1]),
            ]);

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
