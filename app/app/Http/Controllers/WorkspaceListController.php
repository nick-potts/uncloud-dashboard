<?php

namespace App\Http\Controllers;

use App\Http\Resources\WorkspaceResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Workspace')]
class WorkspaceListController extends Controller
{
    public function __invoke(#[Authenticated] User $user): AnonymousResourceCollection
    {
        return WorkspaceResource::collection($user->workspaces);
    }
}
