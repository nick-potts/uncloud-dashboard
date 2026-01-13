<?php

namespace App\Providers;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Authenticate::redirectUsing(fn () => abort(401));
        Model::automaticallyEagerLoadRelationships(! app()->isProduction());
        Model::shouldBeStrict(! app()->isProduction());
        Model::unguard();
        JsonResource::$wrap = null;
    }
}
