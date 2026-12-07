<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // routes/ai.php registers only the OAuth routes Claude needs, on the
        // panel subdomain.
        Passport::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // An admin approves Claude's access to the site control MCP server
        // on a page in the panel's own style. Claude renews its short-lived
        // token on its own; a month without use asks the admin again.
        Passport::authorizationView('admin.oauth.authorize');
        Passport::tokensExpireIn(now()->addHours(8));
        Passport::refreshTokensExpireIn(now()->addDays(30));

        Gate::define('update-post', function (User $user, Article $post) {
            return $user->id === $post->user_id;
        });

        // The task API is consumed by one known client, so the limit is per
        // token rather than per IP — a shared office address must not let one
        // device exhaust another's budget.
        RateLimiter::for('tasks-api', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->currentAccessToken()?->id ?? $request->ip()));

        // لوحتي checks a code when a phone connects and refreshes the team
        // now and then; per code, like the task API.
        RateLimiter::for('lawhati-api', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->currentAccessToken()?->id ?? $request->ip()));
    }
}
