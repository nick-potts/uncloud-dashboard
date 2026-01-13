<?php

namespace App\Http\Controllers;

use App\Http\Resources\ServiceResource;
use App\Models\Workspace;
use Dedoc\Scramble\Attributes\Group;

#[Group('Workspace')]
class WorkspaceServiceListController extends Controller
{
    public function __invoke(Workspace $workspace)
    {
        return ServiceResource::collection($workspace->services);
    }
}
