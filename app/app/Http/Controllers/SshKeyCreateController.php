<?php

namespace App\Http\Controllers;

use App\Http\Requests\SshKeyCreateRequest;
use App\Http\Resources\SshKeyResource;
use App\Models\Workspace;
use Dedoc\Scramble\Attributes\Group;

#[Group('SSH Key')]
class SshKeyCreateController extends Controller
{
    public function __invoke(Workspace $workspace, SshKeyCreateRequest $request): SshKeyResource
    {
        $sshKey = $workspace->sshKeys()->create([
            'name' => $request->input('name'),
            'private_key' => $request->input('private_key'),
            'public_key' => $request->input('public_key'),
        ]);

        return new SshKeyResource($sshKey);
    }
}
