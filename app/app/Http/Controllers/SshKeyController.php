<?php

namespace App\Http\Controllers;

use App\Http\Requests\SshKeyCreateRequest;
use App\Http\Resources\SshKeyResource;
use App\Models\SshKey;
use App\Models\User;
use App\Models\Workspace;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('SSH Key')]
class SshKeyController extends Controller
{
    /**
     * List SSH keys
     *
     * Returns all SSH keys in a workspace.
     */
    #[Endpoint(operationId: 'listSshKeys')]
    public function index(#[Authenticated] User $user, Workspace $workspace): AnonymousResourceCollection
    {
        return SshKeyResource::collection($workspace->sshKeys);
    }

    /**
     * Create SSH key
     *
     * Creates a new SSH key in a workspace.
     */
    #[Endpoint(operationId: 'createSshKey')]
    public function store(Workspace $workspace, SshKeyCreateRequest $request): SshKeyResource
    {
        $sshKey = $workspace->sshKeys()->create([
            'name' => $request->input('name'),
            'private_key' => $request->input('private_key'),
            'public_key' => $request->input('public_key'),
        ]);

        return SshKeyResource::make($sshKey);
    }

    /**
     * Get SSH key
     *
     * Returns a single SSH key by ID.
     */
    #[Endpoint(operationId: 'getSshKey')]
    public function show(SshKey $sshKey): SshKeyResource
    {
        return SshKeyResource::make($sshKey);
    }

    /**
     * Delete SSH key
     *
     * Deletes an SSH key by ID.
     */
    #[Endpoint(operationId: 'deleteSshKey')]
    public function destroy(SshKey $sshKey): \Illuminate\Http\Response
    {
        $sshKey->delete();

        return response()->noContent();
    }
}
