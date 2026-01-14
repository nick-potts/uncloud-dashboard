<?php

namespace App\Providers;

use App\Contracts\BuildsImages;
use App\Services\Builders\SelfHostedBuilder;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(BuildsImages::class, SelfHostedBuilder::class);
    }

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
