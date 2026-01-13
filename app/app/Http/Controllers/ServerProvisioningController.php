<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProvisioningResource;
use App\Models\Server;
use Dedoc\Scramble\Attributes\Group;

#[Group('Server')]
class ServerProvisioningController extends Controller
{
    public function __invoke(Server $server): ProvisioningResource
    {
        return new ProvisioningResource($server->latestProvisioning);
    }
}
