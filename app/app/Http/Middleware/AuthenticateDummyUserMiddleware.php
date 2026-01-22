<?php

namespace App\Http\Middleware;

use App\Actions\UserCreateAction;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticateDummyUserMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = User::first() ?? app(UserCreateAction::class)();
        Auth::login($user);

        return $next($request);
    }
}
