<?php

namespace App\Http\Controllers;

use App\Http\Resources\WorkspaceResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Workspace')]
class WorkspaceController extends Controller
{
    /**
     * List workspaces
     *
     * Returns all workspaces for the authenticated user.
     */
    #[Endpoint(operationId: 'listWorkspaces')]
    public function index(#[Authenticated] User $user): AnonymousResourceCollection
    {
        return WorkspaceResource::collection($user->workspaces);
    }
}
