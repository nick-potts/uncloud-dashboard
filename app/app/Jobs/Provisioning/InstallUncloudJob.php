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

class InstallUncloudJob implements ShouldQueue
{
    use Queueable;

    private const INSTALL_URL = 'https://raw.githubusercontent.com/psviderski/uncloud/refs/heads/main/scripts/install.sh';

    public function __construct(public Server $server) {}

    /**
     * @return array<object>
     */
    public function middleware(): array
    {
        return [
            Skip::when(fn (): bool => $this->uncloudInstalled()),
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
            'curl -fsSL "'.self::INSTALL_URL.'" | bash',
        ]);

        if (! $process->isSuccessful()) {
            throw new CommandFailedException(
                $this->server,
                'install uncloud',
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

    private function uncloudInstalled(): bool
    {
        return app(ServerExecutor::class)->on($this->server)->commandExists('uncloudd');
    }
}
