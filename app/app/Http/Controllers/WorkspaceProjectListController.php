<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProjectResource;
use App\Models\User;
use App\Models\Workspace;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Workspace')]
class WorkspaceProjectListController extends Controller
{
    public function __invoke(#[Authenticated] User $user, Workspace $workspace): AnonymousResourceCollection
    {
        $projects = $workspace
            ->projects()
            ->with('services')
            ->get();

        return ProjectResource::collection($projects);
    }
}
