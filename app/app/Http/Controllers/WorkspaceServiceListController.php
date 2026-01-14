<?php

namespace App\Http\Controllers;

use App\Http\Resources\ServiceResource;
use App\Models\Workspace;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Workspace')]
class WorkspaceServiceListController extends Controller
{
    public function __invoke(Workspace $workspace): AnonymousResourceCollection
    {
        return ServiceResource::collection($workspace->services);
    }
}
