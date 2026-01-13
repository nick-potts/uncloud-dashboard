<?php

namespace App\Http\Controllers;

use App\Actions\ValidateServer;
use App\Enums\ProvisioningStatus;
use App\Http\Requests\ServerCreateRequest;
use App\Http\Resources\ServerResource;
use App\Jobs\Provisioning\CreateProviderServerJob;
use App\Jobs\ProvisionServerJob;
use App\Models\Provisioning;
use App\Models\Workspace;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Group('Server')]
class ServerCreateController extends Controller
{
    public function __invoke(
        Workspace $workspace,
        ServerCreateRequest $request,
        ValidateServer $validateServer,
    ): ServerResource {
        return DB::transaction(function () use ($workspace, $request, $validateServer) {
            // Lock workspace to prevent race conditions during bootstrap
            $workspace->lockForUpdate();
            $workspace->refresh();

            $this->ensureCanProvision($workspace);

            if ($request->input('server_provider_id')) {
                return $this->createProviderServer($workspace, $request);
            }

            return $this->createOwnServer($workspace, $request, $validateServer);
        });
    }

    private function createOwnServer(
        Workspace $workspace,
        ServerCreateRequest $request,
        ValidateServer $validateServer,
    ): ServerResource {
        $sshKey = $workspace->sshKeys()->findOrFail($request->input('ssh_key_id'));

        $validateServer(
            host: $request->input('host'),
            privateKey: $sshKey->private_key,
            user: $request->input('ssh_user', 'root'),
            port: $request->input('port', 22),
        );

        $server = $workspace->servers()->create([
            'ssh_key_id' => $sshKey->id,
            'name' => $request->input('name'),
            'host' => $request->input('host'),
            'ssh_user' => $request->input('ssh_user', 'root'),
            'port' => $request->input('port', 22),
        ]);

        $server->provisionings()->create([
            'status' => ProvisioningStatus::Pending,
        ]);

        ProvisionServerJob::dispatch($server);

        return new ServerResource($server->load('latestProvisioning'));
    }

    private function createProviderServer(
        Workspace $workspace,
        ServerCreateRequest $request,
    ): ServerResource {
        $provider = $workspace->serverProviders()->findOrFail($request->input('server_provider_id'));

        $server = $workspace->servers()->create([
            'server_provider_id' => $provider->id,
            'name' => $request->input('name'),
            'region' => $request->input('region'),
            'server_type' => $request->input('server_type'),
            'ssh_user' => 'root',
            'port' => 22,
        ]);

        $server->provisionings()->create([
            'status' => ProvisioningStatus::Pending,
        ]);

        CreateProviderServerJob::dispatch($server);

        return new ServerResource($server->load('latestProvisioning'));
    }

    private function ensureCanProvision(Workspace $workspace): void
    {
        if ($workspace->api_url) {
            return;
        }

        $hasActiveProvisioning = Provisioning::query()
            ->whereHas('server', fn ($q) => $q->where('workspace_id', $workspace->id))
            ->whereIn('status', ProvisioningStatus::active())
            ->exists();

        if ($hasActiveProvisioning) {
            throw ValidationException::withMessages([
                'server' => 'A server is already being provisioned. Please wait for the cluster to be bootstrapped before adding more servers.',
            ]);
        }
    }
}
