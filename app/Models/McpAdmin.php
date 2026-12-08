<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

/**
 * A row of the admins table as the site control MCP server sees it when
 * Claude calls with an OAuth token.
 *
 * Admin keeps Sanctum's tokens for the machines that already use them, and
 * Passport names its token methods the same way with other signatures, so
 * Passport's live on this separate model of the same table instead.
 */
class McpAdmin extends Authenticatable implements OAuthenticatable
{
    use HasApiTokens;

    protected $table = 'admins';

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];
}
