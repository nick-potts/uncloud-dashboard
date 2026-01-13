<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\Authenticated;

#[Group('User')]
class UserGetCurrentController extends Controller
{
    public function __invoke(#[Authenticated] User $user)
    {
        return UserResource::make($user);
    }
}
