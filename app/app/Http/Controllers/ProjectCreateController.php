<?php

namespace App\Http\Controllers;

use App\Actions\ProjectCreateAction;
use App\Http\Requests\ProjectCreateRequest;
use App\Http\Resources\ProjectResource;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;

#[Group('Project')]
class ProjectCreateController extends Controller
{
    public function __invoke(#[Authenticated] $user, ProjectCreateRequest $request, ProjectCreateAction $action): ProjectResource
    {
        $workspace = $request->workspaceOrNull();

        $project = $action(
            workspace: $workspace,
            name: $request->string('name'),
        );

        return ProjectResource::make($project);
    }
}
