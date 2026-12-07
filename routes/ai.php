<?php

use App\Mcp\Servers\SiteControlServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

/*
|--------------------------------------------------------------------------
| Site control (MCP)
|--------------------------------------------------------------------------
|
| The tools an AI agent uses to manage the site for its admins. It lives on
| the panel subdomain beside the rest of the admin area, and answers only a
| token issued with `php artisan site-control:token`.
|
*/

Route::domain('panel.'.config('app.domain'))->group(function () {
    Mcp::web('mcp/site-control', SiteControlServer::class)
        ->middleware(['auth:sanctum', 'abilities:'.SiteControlServer::TOKEN_ABILITY, 'throttle:60,1'])
        ->name('mcp.site-control');
});
