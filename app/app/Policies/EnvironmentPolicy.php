<?php

namespace App\Policies;

use App\Models\Environment;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EnvironmentPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool {}

    public function view(User $user, Environment $environment): bool {}

    public function create(User $user): bool {}

    public function update(User $user, Environment $environment): bool {}

    public function delete(User $user, Environment $environment): bool {}

    public function restore(User $user, Environment $environment): bool {}

    public function forceDelete(User $user, Environment $environment): bool {}
}
