<?php

namespace App\Http\Controllers;

use App\Actions\ProvisionWorkspaceAction;
use App\Http\Resources\ProvisioningResource;
use App\Models\Provisioning;
use App\Models\Workspace;
use App\Rules\NotExists;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Provisioning')]
class ProvisioningController extends Controller
{
    /**
     * List provisionings
     *
     * Returns all provisioning runs in a workspace.
     */
    #[Endpoint(operationId: 'listProvisionings')]
    public function index(Workspace $workspace): AnonymousResourceCollection
    {
        return ProvisioningResource::collection(
            $workspace->provisionings()->latest()->get()
        );
    }

    /**
     * Create provisioning
     *
     * Starts a new server provisioning run.
     */
    #[Endpoint(operationId: 'createProvisioning')]
    public function store(Request $request, Workspace $workspace, ProvisionWorkspaceAction $action): ProvisioningResource
    {
        $validated = $request->validate([
            'id' => ['required', 'uuid', new NotExists('provisionings', 'id')],
            'host' => ['required', 'string'],
            'ssh_key_id' => ['required', 'uuid', 'exists:ssh_keys,id'],
            'ssh_user' => ['sometimes', 'string'],
        ]);

        $sshKey = $workspace->sshKeys()->findOrFail($validated['ssh_key_id']);

        $provisioning = $action(
            $validated['id'],
            $workspace,
            $validated['host'],
            $sshKey,
            $validated['ssh_user'] ?? 'root'
        );

        return ProvisioningResource::make($provisioning);
    }

    /**
     * Get provisioning
     *
     * Returns a single provisioning run by ID.
     */
    #[Endpoint(operationId: 'getProvisioning')]
    public function show(Provisioning $provisioning): ProvisioningResource
    {
        return ProvisioningResource::make($provisioning);
    }
}
