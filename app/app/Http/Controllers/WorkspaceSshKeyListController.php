<?php

namespace App\Http\Controllers;

use App\Http\Resources\SshKeyResource;
use App\Models\User;
use App\Models\Workspace;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Workspace')]
class WorkspaceSshKeyListController extends Controller
{
    public function __invoke(#[Authenticated] User $user, Workspace $workspace): AnonymousResourceCollection
    {
        $sshKeys = $workspace->sshKeys()->get();

        return SshKeyResource::collection($sshKeys);
    }
}
