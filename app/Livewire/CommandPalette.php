<?php

declare(strict_types=1);

namespace App\Livewire;

use App\CommandPalette\Command;
use App\CommandPalette\CommandContext;
use App\CommandPalette\CommandRegistry;
use App\Models\Project;
use App\Models\Release;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * The ⌘K command palette. Rendered once in the app layout.
 *
 * The Blade view is a thin shell; all interaction lives in the
 * `commandPalette` Alpine component, which calls the renderless
 * methods below and works with the arrays they return.
 */
class CommandPalette extends Component
{
    /** Route name of the page the palette was rendered on. */
    #[Locked]
    public ?string $route = null;

    /** Project bound to the current route, if any. */
    #[Locked]
    public ?int $project_id = null;

    public function mount(): void
    {
        $this->route = request()->route()?->getName();

        $project = request()->route('project');

        $this->project_id = $project instanceof Project ? $project->id : null;
    }

    /**
     * Commands available right now, given the ticket open in the ticket modal (if any).
     *
     * @return array<int, array<string, mixed>>
     */
    #[Renderless]
    public function commands(?int $ticket_id = null): array
    {
        $context = $this->context($ticket_id);

        return app(CommandRegistry::class)
            ->available($context)
            ->map(fn (Command $command): array => $command->toArray($context))
            ->all();
    }

    /**
     * The second step for commands like "Change status…".
     *
     * @return array<int, array<string, mixed>>
     */
    #[Renderless]
    public function options(string $command, ?int $ticket_id = null): array
    {
        $context = $this->context($ticket_id);

        $found = app(CommandRegistry::class)->find($command, $context);

        abort_if($found === null, 404);

        return $found->resolveOptions($context);
    }

    /**
     * @return array<string, mixed>
     */
    #[Renderless]
    public function run(string $command, ?string $option = null, ?int $ticket_id = null): array
    {
        $context = $this->context($ticket_id);

        $found = app(CommandRegistry::class)->find($command, $context);

        abort_if($found === null, 404);

        return $found->run($context, $option)->toArray();
    }

    /**
     * Server-side search across everything the user can see.
     *
     * @return array<int, array<string, mixed>>
     */
    #[Renderless]
    public function search(string $query, ?string $only = null): array
    {
        $query = trim($query);

        if (mb_strlen($query) < 2) {
            return [];
        }

        $project_ids = $this->accessibleProjectIds();

        $tickets = $only === null || $only === 'tickets'
            ? Ticket::query()
                ->with('project')
                ->whereIn('project_id', $project_ids)
                ->search($query)
                ->latest('updated_at')
                ->limit(6)
                ->get()
                ->map(fn (Ticket $ticket): array => [
                    'kind' => 'result',
                    'group' => 'Tickets',
                    'id' => "ticket:{$ticket->id}",
                    'label' => $ticket->name,
                    'sub' => $ticket->issue_key,
                    'dotClass' => $ticket->status?->indicatorColors(),
                    'action' => [
                        'ticket' => $ticket->id,
                        'fallback' => route('project.tickets', $ticket->project),
                    ],
                ])
            : collect();

        $projects = $only === null || $only === 'projects'
            ? Project::query()
                ->whereIn('id', $project_ids)
                ->where(fn (Builder $q): Builder => $q
                    ->where('name', 'like', "%{$query}%")
                    ->orWhere('key', strtoupper($query)))
                ->orderBy('name')
                ->limit(5)
                ->get()
                ->map(fn (Project $project): array => [
                    'kind' => 'result',
                    'group' => 'Projects',
                    'id' => "project:{$project->id}",
                    'label' => $project->name,
                    'sub' => $project->key,
                    'iconHtml' => Command::renderIcon('folder'),
                    'action' => ['navigate' => route('project.view', $project)],
                ])
            : collect();

        $releases = $only === null || $only === 'releases'
            ? Release::query()
                ->with('project')
                ->whereIn('project_id', $project_ids)
                ->where('name', 'like', "%{$query}%")
                ->latest('updated_at')
                ->limit(4)
                ->get()
                ->map(fn (Release $release): array => [
                    'kind' => 'result',
                    'group' => 'Releases',
                    'id' => "release:{$release->id}",
                    'label' => $release->name,
                    'sub' => $release->project->name,
                    'iconHtml' => Command::renderIcon('rocket-launch'),
                    'action' => ['navigate' => route('project.release.view', [$release->project, $release])],
                ])
            : collect();

        return $tickets->concat($projects)->concat($releases)->values()->all();
    }

    public function render(): View
    {
        return view('livewire.command-palette');
    }

    private function context(?int $ticket_id): CommandContext
    {
        /** @var User $user */
        $user = auth()->user();

        $ticket = $ticket_id !== null ? Ticket::with('project')->find($ticket_id) : null;

        if ($ticket !== null && $user->cannot('view', $ticket)) {
            $ticket = null;
        }

        $project = $ticket?->project
            ?? ($this->project_id !== null ? Project::find($this->project_id) : null);

        if ($project !== null && $user->cannot('view', $project)) {
            $project = null;
        }

        return new CommandContext(
            user: $user,
            route: $this->route,
            project: $project,
            ticket: $ticket,
        );
    }

    /**
     * @return Collection<int, int>
     */
    private function accessibleProjectIds(): Collection
    {
        $user_id = auth()->id();

        return Project::query()
            ->where('owner_id', $user_id)
            ->orWhereHas('users', fn (Builder $q): Builder => $q->where('users.id', $user_id))
            ->pluck('id');
    }
}
