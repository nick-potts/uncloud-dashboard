<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::routes(['middleware' => [\App\Http\Middleware\AuthenticateDummyUserMiddleware::class]]);

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('workspaces.{workspaceId}', function (User $user, string $workspaceId) {
    return true;
});
