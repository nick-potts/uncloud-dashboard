<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Access\HandlesAuthorization;

class WorkspacePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool {}

    public function view(User $user, Workspace $workspace): bool {}

    public function create(User $user): bool {}

    public function update(User $user, Workspace $workspace): bool {}

    public function delete(User $user, Workspace $workspace): bool {}

    public function restore(User $user, Workspace $workspace): bool {}

    public function forceDelete(User $user, Workspace $workspace): bool {}
}
