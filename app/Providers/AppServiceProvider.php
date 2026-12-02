<?php

namespace App\Providers;

use App\Policies\RolePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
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

        /*
         * Error pages use the app layout (sidebar, navbar) for a logged-in user,
         * otherwise the guest layout. A 500 always uses the guest layout: it runs
         * no queries, so it still works when the database is the problem.
         */
        View::composer('errors.layout', function ($view): void {
            $view->with('errorLayout', $view->getData()['code'] !== 500 && auth()->check() ? 'layouts.app' : 'layouts.guest');
        });

        // A token of a deactivated user is refused everywhere tokens are used (API, MCP).
        Sanctum::authenticateAccessTokensUsing(
            fn (PersonalAccessToken $token, bool $isValid): bool => $isValid && (bool) $token->tokenable?->is_active,
        );

        $this->configureRateLimits();
    }

    /**
     * SPEC §6: 60 API requests per minute per token, 5 login attempts per
     * minute per e-mail address and IP.
     */
    private function configureRateLimits(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)
            ->by($request->user()?->currentAccessToken()?->getKey() ?? $request->ip()));

        RateLimiter::for('api-login', fn (Request $request) => Limit::perMinute(5)
            ->by(Str::lower((string) $request->input('email')).'|'.$request->ip()));
    }
}
