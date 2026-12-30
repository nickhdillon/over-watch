<?php

declare(strict_types=1);

use App\Livewire\Settings\Integrations;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Laravel\Passport\Token;
use Livewire\Livewire;

function oauthClient(string $name): Client
{
    return app(ClientRepository::class)->createAuthorizationCodeGrantClient(
        name: $name,
        redirectUris: ['http://localhost:1234/callback'],
        confidential: false,
    );
}

/**
 * A token like the one an app gets once $user approves it.
 *
 * @param  array<string, mixed>  $attributes
 * @param  array<string, mixed>  $refresh_attributes
 */
function connectApp(User $user, Client $client, array $attributes = [], array $refresh_attributes = []): Token
{
    $token = Passport::token()->forceCreate([
        'id' => Str::random(80),
        'user_id' => $user->id,
        'client_id' => $client->id,
        'scopes' => ['mcp:use'],
        'revoked' => false,
        'expires_at' => now()->addYear(),
        ...$attributes,
    ]);

    Passport::refreshToken()->forceCreate([
        'id' => Str::random(80),
        'access_token_id' => $token->id,
        'revoked' => false,
        'expires_at' => now()->addYear(),
        ...$refresh_attributes,
    ]);

    return $token;
}

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('requires a login', function () {
    auth()->logout();

    $this->get(route('integrations.edit'))->assertRedirect(route('login'));
});

it('shows how to connect each app', function () {
    $url = url('/mcp');

    $this->get(route('integrations.edit'))
        ->assertOk()
        ->assertSee(['Claude', 'ChatGPT', 'Cursor', 'VS Code', 'Other'])
        ->assertSee("claude mcp add --transport http overwatch {$url}")
        ->assertSee("codex mcp add overwatch --url {$url}")
        ->assertSee("gemini mcp add --transport http overwatch {$url}")
        ->assertSee('No connected apps');
});

it('explains what apps can do', function () {
    $this->get(route('integrations.edit'))
        ->assertSeeInOrder(['What apps can do', 'Tickets', 'Projects', 'Releases', 'Tags', 'permanently delete', 'Connect an app']);
});

it('puts the server url in the install links', function () {
    $links = collect(Livewire::test(Integrations::class)->instance()->providers())->map(fn (array $provider): ?string => $provider['link']['url'] ?? null);

    parse_str(parse_url($links['cursor'], PHP_URL_QUERY), $cursor);

    expect($links['cursor'])->toStartWith('cursor://anysphere.cursor-deeplink/mcp/install?')
        ->and($cursor['name'])->toBe('overwatch')
        ->and(json_decode(base64_decode($cursor['config']), true))->toBe(['url' => url('/mcp')])
        ->and($links['vs-code'])->toStartWith('vscode:mcp/install?')
        ->and(json_decode(rawurldecode(Str::after($links['vs-code'], '?')), true))
        ->toBe(['name' => 'overwatch', 'type' => 'http', 'url' => url('/mcp')]);
});

it('shows the json config for apps that use one', function () {
    $configs = collect(Livewire::test(Integrations::class)->instance()->providers())
        ->filter(fn (array $provider): bool => isset($provider['config']))
        ->map(fn (array $provider): array => json_decode($provider['config']['json'], true)['mcpServers']['overwatch']);

    expect($configs->all())->toBe([
        'cursor' => ['url' => url('/mcp')],
        'vs-code' => ['type' => 'http', 'url' => url('/mcp'), 'tools' => ['*']],
        'other' => ['type' => 'http', 'url' => url('/mcp')],
    ]);

    $this->get(route('integrations.edit'))->assertSee(['~/.cursor/mcp.json', '~/.copilot/mcp-config.json']);
});

it('lists each connected app once', function () {
    $client = oauthClient('Claude Code');
    connectApp($this->user, $client, ['created_at' => now()->subWeek()]);
    $newest = connectApp($this->user, $client);

    $connections = Livewire::test(Integrations::class)->assertSee('Claude Code')->instance()->connections();

    expect($connections->pluck('id')->all())->toBe([$newest->id]);
});

it('only lists apps that still have access', function () {
    $expired = ['expires_at' => now()->subDay()];

    connectApp($this->user, oauthClient('Revoked app'), ['revoked' => true]);
    connectApp($this->user, oauthClient('Expired app'), $expired, $expired);
    connectApp($this->user, oauthClient('Refreshable app'), $expired);
    connectApp(User::factory()->create(), oauthClient('Someone else\'s app'));

    $connections = Livewire::test(Integrations::class)->instance()->connections();

    expect($connections->pluck('client.name')->all())->toBe(['Refreshable app']);
});

it('disconnects an app', function () {
    $client = oauthClient('Claude Code');
    $tokens = [connectApp($this->user, $client), connectApp($this->user, $client)];

    $other_app = connectApp($this->user, oauthClient('Cursor'));
    $other_user = connectApp(User::factory()->create(), $client);

    Livewire::test(Integrations::class)
        ->call('confirmDisconnect', $client->id)
        ->assertSet('client_name', 'Claude Code')
        ->assertSet('show_disconnect_modal', true)
        ->call('disconnect')
        ->assertSet('show_disconnect_modal', false)
        ->assertDontSee('Disconnect Claude Code')
        ->assertSee('Disconnect Cursor');

    foreach ($tokens as $token) {
        expect($token->refresh()->revoked)->toBeTrue()
            ->and($token->refreshToken->revoked)->toBeTrue();
    }

    foreach ([$other_app, $other_user] as $token) {
        expect($token->refresh()->revoked)->toBeFalse()
            ->and($token->refreshToken->revoked)->toBeFalse();
    }
});

it('cannot disconnect an app the user has not connected', function () {
    $client = oauthClient('Claude Code');
    connectApp(User::factory()->create(), $client);

    expect(fn () => Livewire::test(Integrations::class)->call('confirmDisconnect', $client->id))
        ->toThrow(ModelNotFoundException::class);
});
