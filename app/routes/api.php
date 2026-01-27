<?php

use App\Http\Controllers\CanvasNodeController;
use App\Http\Controllers\EnvironmentController;
use App\Http\Controllers\LiveController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProvisioningController;
use App\Http\Controllers\ServerController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SshKeyController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::prefix('/api/v1')
    ->middleware(\App\Http\Middleware\AuthenticateDummyUserMiddleware::class)
    // ->middleware('auth:sanctum')
    ->group(function () {

        // Users
        Route::get('/users/me', [UserController::class, 'me'])->name('users.me');

        // Workspaces
        Route::apiResource('workspaces', WorkspaceController::class)->only(['index']);
        Route::apiResource('workspaces.projects', ProjectController::class)->only(['index', 'store', 'show'])->shallow();
        Route::apiResource('workspaces.ssh-keys', SshKeyController::class)->only(['index', 'store', 'show', 'destroy'])->shallow();
        Route::apiResource('workspaces.provisionings', ProvisioningController::class)->only(['index', 'store', 'show'])->shallow();
        Route::apiResource('workspaces.servers', ServerController::class)->only(['index']);
        Route::post('workspaces/{workspace}/servers/{server}/update', [ServerController::class, 'update'])->name('servers.update');

        // Project-scoped
        Route::apiResource('projects.environments', EnvironmentController::class)->only(['index', 'show'])->shallow();

        // Environment-scoped
        Route::apiResource('environments.services', ServiceController::class)->only(['index', 'store', 'show', 'update', 'destroy'])->shallow();

        // Service-scoped
        Route::apiResource('services.canvas-nodes', CanvasNodeController::class)->only(['index', 'store', 'show', 'update'])->shallow();

        // Live (cross-workspace aggregations)
        Route::prefix('/live')->name('live.')->group(function () {
            Route::get('/workspaces', [LiveController::class, 'workspaces'])->name('workspaces');
            Route::get('/projects', [LiveController::class, 'projects'])->name('projects');
            Route::get('/environments', [LiveController::class, 'environments'])->name('environments');
            Route::get('/services', [LiveController::class, 'services'])->name('services');
            Route::get('/ssh-keys', [LiveController::class, 'sshKeys'])->name('ssh-keys');
            Route::get('/provisionings', [LiveController::class, 'provisionings'])->name('provisionings');
            Route::get('/servers', [LiveController::class, 'servers'])->name('servers');
            Route::get('/canvas-nodes', [LiveController::class, 'canvasNodes'])->name('canvas-nodes');
        });
    });
