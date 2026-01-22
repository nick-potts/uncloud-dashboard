<?php

namespace App\Http\Controllers;

use App\Http\Resources\EnvironmentResource;
use App\Models\Environment;
use App\Models\Project;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Environment')]
class EnvironmentController extends Controller
{
    /**
     * List environments
     *
     * Returns all environments in a project.
     */
    #[Endpoint(operationId: 'listEnvironments')]
    public function index(Project $project): AnonymousResourceCollection
    {
        return EnvironmentResource::collection($project->environments);
    }

    /**
     * Get environment
     *
     * Returns a single environment by ID.
     */
    #[Endpoint(operationId: 'getEnvironment')]
    public function show(Environment $environment): EnvironmentResource
    {
        return EnvironmentResource::make($environment);
    }
}
