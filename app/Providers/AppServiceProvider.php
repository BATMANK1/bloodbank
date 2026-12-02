<?php

namespace App\Providers;

use App\Policies\RolePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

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

        // spatie's Role model is not in App\Models, so register its policy by hand.
        Gate::policy(Role::class, RolePolicy::class);

        // Unread count for the bell in the navbar, so the layout runs no query itself.
        View::composer(['layouts.app', 'notifications.index'], function ($view): void {
            $view->with('unreadNotificationsCount', auth()->user()?->unreadNotifications()->count() ?? 0);
        });
    }
}
