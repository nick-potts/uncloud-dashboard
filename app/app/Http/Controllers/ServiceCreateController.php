<?php

namespace App\Http\Controllers;

use App\Actions\ServiceCreateAction;
use App\Http\Requests\ServiceCreateRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Project;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;

#[Group('Service')]
class ServiceCreateController extends Controller
{
    public function __invoke(#[Authenticated] $user, Project $project, ServiceCreateRequest $request, ServiceCreateAction $action): ServiceResource
    {
        $environment = $request->environment();

        $service = $action(
            environment: $environment,
            name: $request->string('name'),
        );

        return ServiceResource::make($service);
    }
}
