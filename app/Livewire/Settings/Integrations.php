<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;
use Laravel\Passport\Token;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Integrations settings')]
class Integrations extends Component
{
    public bool $show_disconnect_modal = false;

    #[Locked]
    public ?string $client_id = null;

    #[Locked]
    public string $client_name = '';

    #[Computed]
    public function serverUrl(): string
    {
        return url('/mcp');
    }

    /**
     * What the MCP server's tools can do, in the user's terms.
     *
     * @return array<int, array{name: string, icon: string, description: string}>
     */
    #[Computed]
    public function abilities(): array
    {
        return [
            [
                'name' => __('Tickets'),
                'icon' => 'ticket',
                'description' => __('Search, create and update tickets, including status, priority, tags and due dates.'),
            ],
            [
                'name' => __('Projects'),
                'icon' => 'folder',
                'description' => __('Create and update projects, and see how many tickets are in each status.'),
            ],
            [
                'name' => __('Releases'),
                'icon' => 'rocket-launch',
                'description' => __('Plan releases, add tickets to them and check their progress.'),
            ],
            [
                'name' => __('Tags'),
                'icon' => 'tag',
                'description' => __('Create, rename and recolor the tags in a project.'),
            ],
        ];
    }

    /**
     * How to connect each app. "copy" is what the user pastes into the app or a terminal,
     * and "config" is for adding the server to the app's config file by hand.
     *
     * @return array<string, array{name: string, icon: string, steps: array<int, string>, copy?: string, link?: array{label: string, url: string}, config?: array{intro: string, json: string}}>
     */
    #[Computed]
    public function providers(): array
    {
        $url = $this->serverUrl();

        $cursor_query = http_build_query([
            'name' => 'overwatch',
            'config' => base64_encode(json_encode(['url' => $url], JSON_UNESCAPED_SLASHES)),
        ]);

        $vs_code_config = rawurlencode(json_encode([
            'name' => 'overwatch',
            'type' => 'http',
            'url' => $url,
        ], JSON_UNESCAPED_SLASHES));

        return [
            'claude' => [
                'name' => 'Claude',
                'icon' => 'brand.claude',
                'steps' => [
                    __('Open your connectors in Claude, then select Add and Add custom connector.'),
                    __('Paste the server URL below, then select Add.'),
                    __('Select Connect and approve access.'),
                ],
                'copy' => $url,
                'link' => ['label' => __('Open Claude'), 'url' => 'https://claude.ai/customize/connectors'],
            ],
            'claude-code' => [
                'name' => 'Claude Code',
                'icon' => 'brand.claude-code',
                'steps' => [
                    __('Run the command below in your terminal.'),
                    __('Start Claude Code, run /mcp and select overwatch to approve access.'),
                ],
                'copy' => "claude mcp add --transport http overwatch {$url}",
            ],
            'chatgpt' => [
                'name' => 'ChatGPT',
                'icon' => 'brand.openai',
                'steps' => [
                    __('Open Plugins in ChatGPT, then select the plus button and Add custom MCP server.'),
                    __('Name it Overwatch, paste the server URL below and choose OAuth if asked how to sign in.'),
                    __('Create the plugin and approve access.'),
                ],
                'copy' => $url,
                'link' => ['label' => __('Open ChatGPT'), 'url' => 'https://chatgpt.com/plugins'],
            ],
            'codex' => [
                'name' => 'Codex',
                'icon' => 'brand.codex',
                'steps' => [
                    __('Run the command below in your terminal.'),
                    __('If your browser does not open to approve access, run codex mcp login overwatch.'),
                ],
                'copy' => "codex mcp add overwatch --url {$url}",
            ],
            'cursor' => [
                'name' => 'Cursor',
                'icon' => 'brand.cursor',
                'steps' => [
                    __('Select Add to Cursor, then confirm the install in Cursor.'),
                    __('Sign in to overwatch from the MCP settings in Cursor and approve access.'),
                ],
                'link' => ['label' => __('Add to Cursor'), 'url' => "cursor://anysphere.cursor-deeplink/mcp/install?{$cursor_query}"],
                'config' => [
                    'intro' => __('Or add it to ~/.cursor/mcp.json yourself:'),
                    'json' => $this->configJson(['url' => $url]),
                ],
            ],
            'vs-code' => [
                'name' => 'VS Code',
                'icon' => 'brand.vs-code',
                'steps' => [
                    __('Select Add to VS Code, then select Install in VS Code.'),
                    __('Approve access when VS Code asks you to sign in.'),
                ],
                'link' => ['label' => __('Add to VS Code'), 'url' => "vscode:mcp/install?{$vs_code_config}"],
                'config' => [
                    'intro' => __('Or add it to ~/.copilot/mcp-config.json yourself:'),
                    'json' => $this->configJson(['type' => 'http', 'url' => $url, 'tools' => ['*']]),
                ],
            ],
            'gemini-cli' => [
                'name' => 'Gemini CLI',
                'icon' => 'brand.gemini-cli',
                'steps' => [
                    __('Run the command below in your terminal.'),
                    __('Start Gemini CLI and run /mcp auth overwatch to approve access.'),
                ],
                'copy' => "gemini mcp add --transport http overwatch {$url}",
            ],
            'other' => [
                'name' => __('Other'),
                'icon' => 'brand.mcp',
                'steps' => [
                    __('Add a remote MCP server in any app that supports them, using the server URL below.'),
                    __('Choose OAuth if asked how to sign in, then approve access.'),
                ],
                'copy' => $url,
                'config' => [
                    'intro' => __('If your app uses a JSON config file, it usually looks like this:'),
                    'json' => $this->configJson(['type' => 'http', 'url' => $url]),
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $server
     */
    private function configJson(array $server): string
    {
        return json_encode(
            ['mcpServers' => ['overwatch' => $server]],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }

    /**
     * The newest working token of each app the user has approved.
     *
     * @return Collection<int, Token>
     */
    #[Computed]
    public function connections(): Collection
    {
        return auth()
            ->user()
            ->tokens()
            ->with('client')
            ->where('revoked', false)
            ->where(fn (Builder $query): Builder => $query
                ->where('expires_at', '>', now())
                ->orWhereHas('refreshToken', fn (Builder $query): Builder => $query
                    ->where('revoked', false)
                    ->where('expires_at', '>', now())))
            ->latest()
            ->get()
            ->unique('client_id')
            ->values();
    }

    public function confirmDisconnect(string $client_id): void
    {
        $token = auth()
            ->user()
            ->tokens()
            ->with('client')
            ->where('client_id', $client_id)
            ->firstOrFail();

        $this->client_id = $client_id;
        $this->client_name = $token->client->name;
        $this->show_disconnect_modal = true;
    }

    /**
     * Revoke the refresh tokens too, or the app could use one to get back in.
     */
    public function disconnect(): void
    {
        if (! $this->client_id) {
            return;
        }

        $token_ids = auth()
            ->user()
            ->tokens()
            ->where('client_id', $this->client_id)
            ->pluck('id');

        DB::transaction(function () use ($token_ids): void {
            Passport::refreshToken()->newQuery()->whereIn('access_token_id', $token_ids)->update(['revoked' => true]);
            Passport::token()->newQuery()->whereIn('id', $token_ids)->update(['revoked' => true]);
        });

        Flux::toast(variant: 'success', text: __(':name disconnected.', ['name' => $this->client_name]));

        $this->closeDisconnectModal();

        unset($this->connections);
    }

    public function closeDisconnectModal(): void
    {
        $this->reset('show_disconnect_modal', 'client_id', 'client_name');
    }
}
