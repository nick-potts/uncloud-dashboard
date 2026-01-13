<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;

#[Group('Project')]
class ProjectGetController extends Controller
{
    public function __invoke(#[Authenticated] User $user, Project $project): ProjectResource
    {
        return ProjectResource::make($project);
    }
}
