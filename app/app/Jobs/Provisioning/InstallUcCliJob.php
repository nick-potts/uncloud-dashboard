<?php

namespace App\Jobs\Provisioning;

use App\Enums\ProvisioningStatus;
use App\Exceptions\Provisioning\CommandFailedException;
use App\Models\Server;
use App\Support\ServerExecutor;
use DateTime;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\Skip;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

class InstallUcCliJob implements ShouldQueue
{
    use Queueable;

    private const UC_DOWNLOAD_URL = 'https://github.com/psviderski/uncloud/releases/latest/download';

    public function __construct(public Server $server) {}

    /**
     * @return array<object>
     */
    public function middleware(): array
    {
        return [
            Skip::when(fn (): bool => $this->ucInstalled()),
            new WithoutOverlapping('server:'.$this->server->id),
        ];
    }

    public function retryUntil(): DateTime
    {
        return now()->addMinutes(10);
    }

    /**
     * @return array<int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function handle(ServerExecutor $executor): void
    {
        $process = $executor->on($this->server)->run([
            'ARCH=$(uname -m)',
            'case $ARCH in x86_64) FILE_ARCH="amd64";; aarch64) FILE_ARCH="arm64";; *) echo "Unsupported architecture: $ARCH" >&2; exit 1;; esac',
            'curl -fsSL -o /tmp/uncloud.tar.gz "'.self::UC_DOWNLOAD_URL.'/uncloud_linux_${FILE_ARCH}.tar.gz"',
            'tar -xf /tmp/uncloud.tar.gz -C /tmp',
            'install /tmp/uncloud /usr/local/bin/uc',
            'rm -f /tmp/uncloud.tar.gz /tmp/uncloud',
        ]);

        if (! $process->isSuccessful()) {
            throw new CommandFailedException(
                $this->server,
                'install uc cli',
                $process->getErrorOutput()
            );
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->server->latestProvisioning?->update([
            'status' => ProvisioningStatus::Failed,
            'completed_at' => now(),
        ]);
    }

    private function ucInstalled(): bool
    {
        return app(ServerExecutor::class)->on($this->server)->commandExists('uc');
    }
}
