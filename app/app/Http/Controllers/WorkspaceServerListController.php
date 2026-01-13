<?php

namespace App\Http\Controllers;

use App\Http\Resources\ServerResource;
use App\Models\User;
use App\Models\Workspace;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Workspace')]
class WorkspaceServerListController extends Controller
{
    public function __invoke(#[Authenticated] User $user, Workspace $workspace): AnonymousResourceCollection
    {
        $servers = $workspace->servers()->get();

        return ServerResource::collection($servers);
    }
}
