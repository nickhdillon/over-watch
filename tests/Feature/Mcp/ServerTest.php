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
