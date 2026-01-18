<?php

use App\Http\Controllers\LiveProjectListController;
use App\Http\Controllers\LiveServiceListController;
use App\Http\Controllers\LiveWorkspaceListController;
use App\Http\Controllers\ProjectCreateController;
use App\Http\Controllers\ProjectGetController;
use App\Http\Controllers\ServerCreateController;
use App\Http\Controllers\ServerProvisionController;
use App\Http\Controllers\ServerProvisioningController;
use App\Http\Controllers\ServiceCreateController;
use App\Http\Controllers\SshKeyCreateController;
use App\Http\Controllers\UserGetCurrentController;
use App\Http\Controllers\WorkspaceListController;
use App\Http\Controllers\WorkspaceProjectListController;
use App\Http\Controllers\WorkspaceServerListController;
use App\Http\Controllers\WorkspaceServiceListController;
use App\Http\Controllers\WorkspaceSshKeyListController;
use Illuminate\Support\Facades\Route;

Route::prefix('/api/v1')
    ->middleware(\App\Http\Middleware\AuthenticateDummyUserMiddleware::class)
    // ->middleware('auth:sanctum')
    ->group(function () {

        // Users
        Route::get('/users/me', UserGetCurrentController::class)->name('users.me');

        // Workspaces
        Route::prefix('/workspaces')->name('workspaces.')->group(function () {
            Route::get('/', WorkspaceListController::class)->name('index');

            Route::prefix('/{workspace}')->group(function () {
                Route::get('/projects', WorkspaceProjectListController::class)->name('projects.index');

                Route::prefix('/servers')->name('servers.')->group(function () {
                    Route::get('/', WorkspaceServerListController::class)->name('index');
                    Route::post('/', ServerCreateController::class)->name('store');
                });

                Route::get('/services', WorkspaceServiceListController::class)->name('services.index');

                Route::prefix('/ssh-keys')->name('ssh-keys.')->group(function () {
                    Route::get('/', WorkspaceSshKeyListController::class)->name('index');
                    Route::post('/', SshKeyCreateController::class)->name('store');
                });
            });
        });

        // Projects
        Route::prefix('/projects')->name('projects.')->group(function () {
            Route::post('/', ProjectCreateController::class)->name('store');
            Route::get('/{project}', ProjectGetController::class)->name('show');
            Route::post('/{project}/services', ServiceCreateController::class)->name('services.store');
        });

        // Servers
        Route::prefix('/servers')->name('servers.')->group(function () {
            Route::get('/{server}/provisioning', ServerProvisioningController::class)->name('provisioning.show');
            Route::post('/{server}/provision', ServerProvisionController::class)->name('provision');
        });

        // Live (global collections)
        Route::prefix('/live')->name('live.')->group(function () {
            Route::get('/workspaces', LiveWorkspaceListController::class)->name('workspaces');
            Route::get('/projects', LiveProjectListController::class)->name('projects');
            Route::get('/services', LiveServiceListController::class)->name('services');
        });
    });
