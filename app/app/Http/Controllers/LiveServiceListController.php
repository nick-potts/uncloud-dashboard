<?php

namespace App\Http\Controllers;

use App\Http\Resources\ServiceResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Live')]
class LiveServiceListController extends Controller
{
    public function __invoke(#[Authenticated] User $user): AnonymousResourceCollection
    {
        $services = $user->workspaces
            ->load('services.envVars', 'services.httpEndpoints', 'services.imageSource', 'services.deploymentConfigs')
            ->flatMap->services;

        return ServiceResource::collection($services);
    }
}
