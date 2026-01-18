<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProjectResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Live')]
class LiveProjectListController extends Controller
{
    public function __invoke(#[Authenticated] User $user): AnonymousResourceCollection
    {
        $projects = $user->workspaces
            ->load('projects.workspace', 'projects.environments', 'projects.services')
            ->flatMap->projects;

        return ProjectResource::collection($projects);
    }
}
