<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticateDummyUserMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = User::first() ?? User::factory()->create();
        Auth::login($user);

        return $next($request);
    }
}
