<?php

use App\Mcp\Servers\SiteControlServer;
use App\Models\Admin;
use App\Models\McpAdmin;
use Laravel\Passport\Client;
use Laravel\Passport\Passport;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->withoutVite();
    usePassportTestKeys();
});

function mcpInitializeRequest(): array
{
    return [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'initialize',
        'params' => [
            'protocolVersion' => '2025-06-18',
            'capabilities' => new stdClass,
            'clientInfo' => ['name' => 'claude-ai', 'version' => '1.0'],
        ],
    ];
}

function registerClaudeClient(object $test): string
{
    return $test->postJson(panelUrl('/oauth/register'), [
        'client_name' => 'Claude',
        'redirect_uris' => ['https://claude.ai/api/mcp/auth_callback'],
    ])->assertCreated()->json('client_id');
}

it('points Claude to the panel for sign in when it has no token', function () {
    $this->postJson(panelUrl('/mcp/site-control'), mcpInitializeRequest())
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate', 'Bearer realm="mcp", resource_metadata="'.panelUrl('/.well-known/oauth-protected-resource/mcp/site-control').'"');

    $this->getJson(panelUrl('/.well-known/oauth-protected-resource/mcp/site-control'))
        ->assertSuccessful()
        ->assertJsonPath('resource', panelUrl('/mcp/site-control'))
        ->assertJsonPath('authorization_servers.0', panelUrl());

    $this->getJson(panelUrl('/.well-known/oauth-authorization-server'))
        ->assertSuccessful()
        ->assertJsonPath('authorization_endpoint', panelUrl('/oauth/authorize'))
        ->assertJsonPath('token_endpoint', panelUrl('/oauth/token'))
        ->assertJsonPath('registration_endpoint', panelUrl('/oauth/register'))
        ->assertJsonPath('code_challenge_methods_supported', ['S256']);
});

it('registers Claude but no app that sends codes elsewhere', function () {
    registerClaudeClient($this);

    $this->postJson(panelUrl('/oauth/register'), [
        'client_name' => 'Claude Code',
        'redirect_uris' => ['http://localhost:53682/callback'],
    ])->assertCreated();

    $this->postJson(panelUrl('/oauth/register'), [
        'client_name' => 'Evil',
        'redirect_uris' => ['https://evil.example/callback'],
    ])->assertStatus(400)->assertJsonPath('error', 'invalid_redirect_uri');

    expect(Client::query()->count())->toBe(2);
});

it('sends a signed out visitor to the admin login before approving', function () {
    $clientId = registerClaudeClient($this);

    $this->get(panelUrl('/oauth/authorize?'.http_build_query([
        'client_id' => $clientId,
        'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback',
        'response_type' => 'code',
        'scope' => 'mcp:use',
        'state' => 'xyz',
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', str_repeat('a', 64), true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
    ])))->assertRedirect(route('admin.login'));
});

it('lets an admin approve Claude and Claude then use the tools', function () {
    $admin = Admin::factory()->create();
    $clientId = registerClaudeClient($this);
    $verifier = str_repeat('v', 64);

    $this->actingAs($admin, 'admin')
        ->get(panelUrl('/oauth/authorize?'.http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback',
            'response_type' => 'code',
            'scope' => 'mcp:use',
            'state' => 'xyz',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ])))
        ->assertSuccessful()
        ->assertSee('السماح لـ Claude')
        ->assertSee('لا يستطيع حذف أي شيء.');

    $redirect = $this->post(panelUrl('/oauth/authorize'), [
        'state' => 'xyz',
        'client_id' => $clientId,
        'auth_token' => session('authToken'),
    ])->assertRedirect()->headers->get('Location');

    expect($redirect)->toStartWith('https://claude.ai/api/mcp/auth_callback?');
    parse_str((string) parse_url($redirect, PHP_URL_QUERY), $query);

    $token = $this->post(panelUrl('/oauth/token'), [
        'grant_type' => 'authorization_code',
        'client_id' => $clientId,
        'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback',
        'code_verifier' => $verifier,
        'code' => $query['code'],
    ])->assertSuccessful()->json();

    expect($token)->toHaveKeys(['access_token', 'refresh_token']);

    auth()->forgetGuards();
    $this->flushSession();

    $this->withToken($token['access_token'])
        ->postJson(panelUrl('/mcp/site-control'), mcpInitializeRequest())
        ->assertSuccessful()
        ->assertJsonPath('result.serverInfo.name', 'Kayan Alnahda Site Control');
});

it('refuses an OAuth token without the MCP scope', function () {
    Passport::actingAs(McpAdmin::query()->findOrFail(Admin::factory()->create()->id), [], 'mcp');

    $this->postJson(panelUrl('/mcp/site-control'), mcpInitializeRequest())->assertForbidden();
});

it('accepts an OAuth token with the MCP scope', function () {
    Passport::actingAs(McpAdmin::query()->findOrFail(Admin::factory()->create()->id), ['mcp:use'], 'mcp');

    $this->postJson(panelUrl('/mcp/site-control'), mcpInitializeRequest())->assertSuccessful();
});

it('still accepts the agent app token', function () {
    Sanctum::actingAs(Admin::factory()->create(), [SiteControlServer::TOKEN_ABILITY]);

    $this->postJson(panelUrl('/mcp/site-control'), mcpInitializeRequest())->assertSuccessful();
});

it('accepts a real agent app token, not only a faked one', function () {
    $admin = Admin::factory()->create();

    $token = $admin->createToken('agent-check', [SiteControlServer::TOKEN_ABILITY])->plainTextToken;

    $this->withToken($token)
        ->postJson(panelUrl('/mcp/site-control'), mcpInitializeRequest())
        ->assertSuccessful();
});

it('refuses an admin token issued without the site control ability', function () {
    $token = Admin::factory()->create()->createToken('other', ['something-else'])->plainTextToken;

    $this->withToken($token)
        ->postJson(panelUrl('/mcp/site-control'), mcpInitializeRequest())
        ->assertForbidden();
});

it('refuses a made up bearer token', function () {
    $this->withToken('7|not-a-real-token')
        ->postJson(panelUrl('/mcp/site-control'), mcpInitializeRequest())
        ->assertUnauthorized();
});
