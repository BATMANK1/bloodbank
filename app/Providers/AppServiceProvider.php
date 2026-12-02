<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Catch N+1 queries early: lazy loading throws outside production.
        Model::preventLazyLoading(! $this->app->isProduction());

        Paginator::useBootstrapFive();
    }
}
