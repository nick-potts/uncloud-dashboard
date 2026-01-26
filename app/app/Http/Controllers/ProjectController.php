<?php

namespace App\Http\Controllers;

use App\Actions\ProjectCreateAction;
use App\Http\Requests\ProjectCreateRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Project')]
class ProjectController extends Controller
{
    /**
     * List projects
     *
     * Returns all projects in a workspace.
     */
    #[Endpoint(operationId: 'listProjects')]
    public function index(#[Authenticated] User $user, Workspace $workspace): AnonymousResourceCollection
    {
        $projects = $workspace
            ->projects()
            ->with('environments')
            ->withCount(['services', 'environments'])
            ->get();

        return ProjectResource::collection($projects);
    }

    /**
     * Create project
     *
     * Creates a new project in a workspace.
     */
    #[Endpoint(operationId: 'createProject')]
    public function store(#[Authenticated] User $user, Workspace $workspace, ProjectCreateRequest $request, ProjectCreateAction $action): ProjectResource
    {
        $project = $action(
            workspace: $workspace,
            id: $request->id,
            name: $request->maybe_name,
            default_environment_id: $request->default_environment_id,
        );

        $project->loadCount(['services', 'environments'])->load('defaultEnvironment');

        return ProjectResource::make($project);
    }

    /**
     * Get project
     *
     * Returns a single project by ID.
     */
    #[Endpoint(operationId: 'getProject')]
    public function show(#[Authenticated] User $user, Project $project): ProjectResource
    {
        $project->loadCount(['services', 'environments'])->load('environments');

        return ProjectResource::make($project);
    }
}
