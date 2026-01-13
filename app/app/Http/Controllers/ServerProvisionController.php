<?php

namespace App\Http\Controllers;

use App\Enums\ProvisioningStatus;
use App\Http\Resources\ProvisioningResource;
use App\Jobs\ProvisionServerJob;
use App\Models\Server;
use Dedoc\Scramble\Attributes\Group;

#[Group('Server')]
class ServerProvisionController extends Controller
{
    public function __invoke(Server $server): ProvisioningResource
    {
        $provisioning = $server->provisionings()->create([
            'status' => ProvisioningStatus::Pending,
        ]);

        ProvisionServerJob::dispatch($server);

        return new ProvisioningResource($provisioning);
    }
}
