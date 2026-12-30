<?php

declare(strict_types=1);

use App\Models\User;
use Laravel\Passport\Passport;

require_once __DIR__.'/Helpers.php';

/**
 * @param  array<string, mixed>  $params
 * @return array<string, mixed>
 */
function mcpMessage(string $method, array $params = []): array
{
    return ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params];
}

it('asks clients without a token to sign in', function () {
    $this->postJson('/mcp', mcpMessage('tools/list'))
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate', 'Bearer realm="mcp", resource_metadata="'.url('/.well-known/oauth-protected-resource/mcp').'"');
});

it('does not accept a web session in place of a token', function () {
    $this->actingAs(User::factory()->create())
        ->postJson('/mcp', mcpMessage('tools/list'))
        ->assertUnauthorized();
});

it('lists every tool on one page', function () {
    Passport::actingAs(User::factory()->create(), ['mcp:use']);

    $this->postJson('/mcp', mcpMessage('tools/list'))
        ->assertOk()
        ->assertJsonCount(19, 'result.tools')
        ->assertJsonMissingPath('result.nextCursor');
});

it('runs a tool as the token\'s user', function () {
    $user = User::factory()->create();
    mcpProject($user);
    mcpProject(User::factory()->create(), ['name' => 'Secret', 'key' => 'SEC']);

    Passport::actingAs($user, ['mcp:use']);

    $response = $this->postJson('/mcp', mcpMessage('tools/call', ['name' => 'list-projects', 'arguments' => (object) []]))
        ->assertOk();

    expect($response->json('result.content.0.text'))
        ->toContain('Pure Finance')
        ->not->toContain('Secret');
});

it('lets a client register itself', function () {
    $this->postJson('/oauth/register', [
        'client_name' => 'Claude Code',
        'redirect_uris' => ['http://localhost:1234/callback'],
    ])
        ->assertCreated()
        ->assertJsonPath('token_endpoint_auth_method', 'none');
});

it('lets cursor register with all of its redirects', function () {
    $redirect_uris = [
        'cursor://anysphere.cursor-mcp/oauth/callback',
        'https://www.cursor.com/agents/mcp/oauth/callback',
        'http://localhost:8787/callback',
    ];

    $this->postJson('/oauth/register', ['client_name' => 'Cursor', 'redirect_uris' => $redirect_uris])
        ->assertCreated()
        ->assertJsonPath('redirect_uris', $redirect_uris);
});

it('does not let clients register with an unknown scheme', function () {
    $this->postJson('/oauth/register', ['client_name' => 'Evil', 'redirect_uris' => ['evil://app/callback']])
        ->assertBadRequest()
        ->assertJsonPath('error', 'invalid_redirect_uri');
});

it('limits how often clients can register from one address', function () {
    $client = ['client_name' => 'Claude Code', 'redirect_uris' => ['http://localhost:1234/callback']];

    foreach (range(1, 10) as $attempt) {
        $this->postJson('/oauth/register', $client)->assertCreated();
    }

    $this->postJson('/oauth/register', $client)->assertTooManyRequests();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
        ->postJson('/oauth/register', $client)
        ->assertCreated();

    $this->getJson('/.well-known/oauth-authorization-server')
        ->assertOk()
        ->assertJsonPath('registration_endpoint', url('/oauth/register'));
});

it('asks the user to approve a client', function () {
    $key = openssl_pkey_new(['private_key_bits' => 2048]);
    openssl_pkey_export($key, $private_key);

    config([
        'passport.private_key' => $private_key,
        'passport.public_key' => openssl_pkey_get_details($key)['key'],
    ]);

    $redirect_uri = 'http://localhost:1234/callback';

    $client_id = $this->postJson('/oauth/register', [
        'client_name' => 'Claude Code',
        'redirect_uris' => [$redirect_uri],
    ])->json('client_id');

    $url = route('passport.authorizations.authorize', [
        'response_type' => 'code',
        'client_id' => $client_id,
        'redirect_uri' => $redirect_uri,
        'scope' => 'mcp:use',
        'code_challenge' => str_repeat('a', 43),
        'code_challenge_method' => 'S256',
    ]);

    $this->get($url)->assertRedirect(route('login'));

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get($url)
        ->assertOk()
        ->assertSee(['Connect Claude Code to Overwatch', $user->email, $redirect_uri]);
});
