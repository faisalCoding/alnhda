<?php

use App\Http\Middleware\EnsureSiteControlAccess;
use App\Mcp\Servers\SiteControlServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\Http\Controllers\OAuthRegisterController;
use Laravel\Passport\Http\Controllers\AccessTokenController;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController;
use Laravel\Passport\Http\Controllers\AuthorizationController;
use Laravel\Passport\Http\Controllers\DenyAuthorizationController;

/*
|--------------------------------------------------------------------------
| Site control (MCP)
|--------------------------------------------------------------------------
|
| The tools an AI agent uses to manage the site for its admins. Everything
| lives on the panel subdomain beside the rest of the admin area.
|
| Claude connects with OAuth: it registers itself, an admin signs in to the
| panel and approves it, and it receives a token with the MCP scope. An
| agent app on the server instead uses a Sanctum token issued with
| `php artisan site-control:token`.
|
| Only the OAuth routes Claude needs are registered: Passport's own set,
| with its client management and device flow, stays off.
|
*/

Route::domain('panel.'.config('app.domain'))->group(function () {
    Mcp::oauthRoutes(registration: false);

    Route::post('oauth/register', OAuthRegisterController::class)
        ->middleware('throttle:10,1')
        ->name('mcp.oauth.register');

    Route::prefix('oauth')->name('passport.')->group(function () {
        Route::post('token', [AccessTokenController::class, 'issueToken'])
            ->middleware('throttle:30,1')
            ->name('token');

        Route::get('authorize', [AuthorizationController::class, 'authorize'])
            ->middleware('web')
            ->name('authorizations.authorize');

        Route::middleware(['web', 'auth:admin'])->group(function () {
            Route::post('authorize', [ApproveAuthorizationController::class, 'approve'])->name('authorizations.approve');
            Route::delete('authorize', [DenyAuthorizationController::class, 'deny'])->name('authorizations.deny');
        });
    });

    Mcp::web('mcp/site-control', SiteControlServer::class)
        ->middleware(['auth:mcp,sanctum', EnsureSiteControlAccess::class, 'throttle:60,1'])
        ->name('mcp.site-control');
});
