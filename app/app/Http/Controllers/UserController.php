<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;

#[Group('User')]
class UserController extends Controller
{
    /**
     * Get current user
     *
     * Returns the authenticated user.
     */
    #[Endpoint(operationId: 'getCurrentUser')]
    public function me(#[Authenticated] User $user): UserResource
    {
        return UserResource::make($user);
    }
}
