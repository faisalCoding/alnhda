<?php

namespace App\Http\Middleware;

use App\Mcp\Servers\SiteControlServer;
use App\Models\Admin;
use App\Models\McpAdmin;
use Closure;
use Illuminate\Http\Request;
use Laravel\Mcp\Server\Registrar;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets through the two kinds of token the site control server accepts: an
 * OAuth token Claude got from an admin's approval, which carries the MCP
 * scope, and a Sanctum token issued with `site-control:token` for an agent
 * app. Any other token an admin holds is refused here.
 */
class EnsureSiteControlAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $allowed = match (true) {
            $user instanceof McpAdmin => $user->tokenCan(Registrar::OAUTH_SCOPE),
            $user instanceof Admin => $user->tokenCan(SiteControlServer::TOKEN_ABILITY),
            default => false,
        };

        abort_unless($allowed, 403);

        return $next($request);
    }
}
