<?php

namespace App\Http\Controllers;

use App\Http\Resources\ServerResource;
use App\Models\User;
use App\Models\Workspace;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Server')]
class ServerController extends Controller
{
    /**
     * List servers
     *
     * Returns all servers in a workspace cluster.
     */
    #[Endpoint(operationId: 'listServers')]
    public function index(#[Authenticated] User $user, Workspace $workspace): AnonymousResourceCollection
    {
        $cluster = $workspace->cluster();

        if ($cluster === null) {
            return ServerResource::collection([]);
        }

        $nodes = $cluster->nodes();

        return ServerResource::collection($nodes);
    }
}
