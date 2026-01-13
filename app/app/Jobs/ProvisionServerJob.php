<?php

namespace App\Jobs;

use App\Enums\ProvisioningStatus;
use App\Jobs\Provisioning\CreateProviderServerJob;
use App\Jobs\Provisioning\DeployUncloudApiJob;
use App\Jobs\Provisioning\InitClusterJob;
use App\Jobs\Provisioning\InstallUcCliJob;
use App\Jobs\Provisioning\InstallUncloudJob;
use App\Jobs\Provisioning\JoinClusterJob;
use App\Jobs\Provisioning\SetupSshJob;
use App\Jobs\Provisioning\ValidateServerConnectionJob;
use App\Jobs\Provisioning\WaitForServerReadyJob;
use App\Models\Server;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\Skip;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Bus;
use Throwable;

class ProvisionServerJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public Server $server) {}

    /**
     * @return array<object>
     */
    public function middleware(): array
    {
        return [
            Skip::when(fn (): bool => $this->alreadyCompleted()),
            new WithoutOverlapping('provision-server:'.$this->server->id),
        ];
    }

    public function handle(): void
    {
        $this->server->latestProvisioning?->update([
            'status' => ProvisioningStatus::Running,
            'started_at' => now(),
        ]);

        $jobs = [];

        // Provider-managed server creation (e.g., Hetzner, DigitalOcean)
        if ($this->server->server_provider_id) {
            $jobs[] = new CreateProviderServerJob($this->server);
            $jobs[] = new WaitForServerReadyJob($this->server);
        }

        // Validate SSH connection
        $jobs[] = new ValidateServerConnectionJob($this->server);

        // Bootstrap vs Join
        if (! $this->server->workspace->api_url) {
            // First server - bootstrap cluster
            $jobs[] = new InstallUncloudJob($this->server);
            $jobs[] = new InstallUcCliJob($this->server);
            $jobs[] = new SetupSshJob($this->server);
            $jobs[] = new InitClusterJob($this->server);
            $jobs[] = new DeployUncloudApiJob($this->server);
        } else {
            // Additional server - join existing cluster
            $jobs[] = new InstallUncloudJob($this->server);
            $jobs[] = new InstallUcCliJob($this->server);
            $jobs[] = new JoinClusterJob($this->server);
        }

        Bus::chain($jobs)
            ->catch(function (Throwable $e): void {
                $this->server->latestProvisioning?->update([
                    'status' => ProvisioningStatus::Failed,
                    'completed_at' => now(),
                ]);
            })
            ->dispatch();
    }

    private function alreadyCompleted(): bool
    {
        return $this->server->latestProvisioning?->status === ProvisioningStatus::Completed;
    }
}
