<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\Priority;
use App\Enums\Status;
use App\Models\Project;
use App\Models\Release;
use App\Models\Tag;
use App\Models\Ticket;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

class TicketForm extends Component
{
    use AuthorizesRequests;

    public bool $show_ticket_form = false;

    public string $view = 'list';

    public Collection $projects;

    public ?Project $project = null;

    public ?Ticket $ticket = null;

    public Collection $releases;

    public ?Release $release = null;

    public ?int $release_id = null;

    public ?int $project_id = null;

    public string $name = '';

    public ?string $description = null;

    public Priority $priority = Priority::MEDIUM;

    public ?array $project_tags = [];

    public array $tags = [];

    public ?Carbon $due_date = null;

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'int'],
            'release_id' => ['nullable', 'int', Rule::exists('releases', 'id')->where('project_id', $this->project_id)],
            'name' => ['string', 'required', $this->uniqueSlugRule()],
            'description' => ['string', 'nullable'],
            'priority' => ['required', Rule::enum(Priority::class)],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['nullable', 'string'],
            'due_date' => ['nullable', 'date'],
        ];
    }

    /**
     * Ticket slugs are unique per project (and derived from the name), so names
     * like "Fix login" and "Fix Login!" would collide at the database level.
     */
    private function uniqueSlugRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! $this->project_id || ! is_string($value)) {
                return;
            }

            $existing = Ticket::query()
                ->with('project:id,key')
                ->where('project_id', $this->project_id)
                ->where('slug', Str::slug($value))
                ->when($this->ticket, fn (Builder $query): Builder => $query->whereKeyNot($this->ticket->id))
                ->first();

            if ($existing) {
                $fail("{$existing->issue_key} already has this name. Ticket names must be unique within a project.");
            }
        };
    }

    public function mount(): void
    {
        if ($this->project) {
            $this->project_id = $this->project->id;
        }

        $this->getProjects()
            ->getProjectTags()
            ->getReleases($this->project_id);
    }

    public function getProjects(): self
    {
        $this->projects = auth()
            ->user()
            ->projects()
            ->select(['id', 'name'])
            ->with(['releases'])
            ->orderBy('name')
            ->get();

        return $this;
    }

    public function getProjectTags(): self
    {
        $this->project_tags = Project::query()
            ->find($this->project_id)
            ?->tags()
            ->select(['name', 'color'])
            ->orderBy('name')
            ->get()
            ->map(function ($tag): array {
                /** @var Tag $tag */

                return [
                    'name' => $tag->name,
                    'color' => $tag->color->value,
                ];
            })
            ->all() ?? [];

        return $this;
    }

    public function getReleases(?int $project_id = null): self
    {
        $this->releases = Release::query()
            ->select(['id', 'name', 'project_id'])
            ->when(
                $project_id,
                fn (Builder $query): Builder => $query->where('project_id', $project_id),
                fn (Builder $query): Builder => $query->where('user_id', auth()->id()),
            )
            ->orderBy('name')
            ->get();

        return $this;
    }

    public function updatedProjectId(): void
    {
        $this->reset(['release_id', 'project_tags', 'tags']);

        $this->getProjectTags();
        $this->getReleases($this->project_id);
    }

    #[On('load-ticket')]
    public function loadTicket(int $ticket_id): void
    {
        $this->ticket = Ticket::with('tags')->findOrFail($ticket_id);
        $this->authorize('view', $this->ticket);
        $this->project_id = $this->ticket->project_id;
        $this->release_id = $this->ticket->release_id;
        $this->name = $this->ticket->name;
        $this->description = $this->ticket->description;
        $this->priority = $this->ticket->priority;
        $this->tags = $this->ticket
            ->tags
            ->pluck('name')
            ->sort()
            ->values()
            ->toArray();
        $this->due_date = $this->ticket->due_date;

        $this->getProjectTags();
        $this->getReleases($this->project_id);

        $this->ticket->trackRecentView();

        $this->show_ticket_form = true;
    }

    public function resetForm(): void
    {
        $this->reset([
            'ticket',
            'name',
            'description',
            'priority',
            'tags',
            'due_date',
            'project_tags',
        ]);

        $this->priority = Priority::MEDIUM;

        $this->project_id = $this->project
            ? $this->project->id
            : null;

        $this->getProjectTags();
        $this->getReleases($this->project_id);
    }

    private function nextSequence(): int
    {
        return ((int) Ticket::query()
            ->where('project_id', $this->project_id)
            ->max('sequence')) + 1;
    }

    private function nextPosition(?Status $status): int
    {
        return ((int) Ticket::query()
            ->where('project_id', $this->project_id)
            ->when(
                $status,
                fn (Builder $query): Builder => $query->where('status', $status),
                fn (Builder $query): Builder => $query->whereNull('status'),
            )
            ->max('position')) + 1;
    }

    private function redirectAfterAction(): void
    {
        $parameters = array_filter([
            'project' => $this->project,
            'release' => $this->release,
            'view' => $this->view,
        ]);

        if ($this->release) {
            $this->redirectRoute(
                'project.release.view',
                $parameters,
                navigate: true,
            );

            return;
        }

        $this->redirectRoute(
            $this->project ? 'project.tickets' : 'tickets',
            $parameters,
            navigate: true,
        );
    }

    public function save(): void
    {
        $validated = $this->validate();

        $project = Project::query()->findOrFail($this->project_id);
        $this->authorize($this->ticket ? 'update' : 'create', $this->ticket ?? [Ticket::class, $project]);

        $tags = collect($validated['tags'] ?? [])
            ->filter()
            ->unique()
            ->values()
            ->all();

        unset($validated['tags']);

        $is_creating = ! $this->ticket;

        $status = $is_creating
            ? Status::OPEN
            : $this->ticket->status;

        $ticket = Ticket::updateOrCreate(
            ['id' => $this->ticket?->id],
            [
                ...$validated,
                'project_id' => $this->project_id,
                'release_id' => $this->release_id,
                'user_id' => $is_creating ? auth()->id() : $this->ticket->user_id,
                'status' => $status,
                'sequence' => $is_creating
                    ? $this->nextSequence()
                    : $this->ticket->sequence,
                'position' => $is_creating
                    ? $this->nextPosition($status)
                    : $this->ticket->position,
            ],
        );

        $tag_ids = Project::query()
            ->find($this->project_id)
            ?->tags()
            ->whereIn('name', $tags)
            ->pluck('id')
            ->all() ?? [];

        $ticket->tags()->sync($tag_ids);

        $this->redirectAfterAction();
    }

    public function delete(): void
    {
        if ($this->ticket) {
            $this->authorize('delete', $this->ticket);
        }

        $this->ticket?->delete();

        $this->redirectAfterAction();
    }

    public function render(): View
    {
        return view('livewire.ticket-form');
    }
}
