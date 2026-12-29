<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\Status;
use App\Livewire\Concerns\HandlesBulkTicketActions;
use App\Livewire\Concerns\HandlesTicketQuery;
use App\Models\Project;
use App\Models\Release;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class TicketList extends Component
{
    use HandlesBulkTicketActions;
    use HandlesTicketQuery;
    use WithPagination;

    #[Url(keep: true)]
    public string $view = 'board';

    public ?Project $project = null;

    public string $search = '';

    /**
     * @return HasMany<Ticket, Project|User>
     */
    private function ticketQuery(): HasMany
    {
        return $this->project
            ? $this->project->tickets()
            : auth()->user()->tickets();
    }

    /**
     * @return LengthAwarePaginator<int, Ticket>
     */
    #[Computed]
    public function tickets(): LengthAwarePaginator
    {
        $query = $this->ticketQuery()
            ->with(['assignee', 'project', 'release'])
            ->search($this->search);

        $this->applyTicketFilters($query);
        $this->applyTicketSort($query);

        return $query->paginate(25);
    }

    /**
     * @return EloquentCollection<int, Ticket>
     */
    #[Computed]
    public function boardTickets(): EloquentCollection
    {
        $query = $this->ticketQuery()
            ->with(['assignee', 'project', 'release', 'tags'])
            ->search($this->search, include_tags: true);

        $this->applyTicketFilters($query);
        $this->applyTicketSort($query);

        return $query->get();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function ticketsByStatus(): Collection
    {
        return $this->boardTickets()
            ->groupBy(fn (Ticket $ticket): string => $ticket->status->value);
    }

    #[Computed]
    public function releases(): Collection
    {
        return Release::query()
            ->with('project')
            ->when(
                $this->project,
                fn (Builder $query): Builder => $query->whereBelongsTo($this->project),
                fn (Builder $query): Builder => $query->whereIn(
                    'project_id',
                    auth()->user()->projects()->select('projects.id'),
                ),
            )
            ->orderBy('name')
            ->get();
    }

    public function updateTicketOrder(array $items): void
    {
        DB::transaction(function () use ($items): void {
            foreach ($items as $item) {
                $this->ticketQuery()
                    ->whereKey($item['value'])
                    ->update(['position' => $item['order']]);
            }
        });
    }

    public function updateTicketGroupOrder(array $groups): void
    {
        DB::transaction(function () use ($groups): void {
            foreach ($groups as $group) {
                $status = $group['value'];

                foreach ($group['items'] as $item) {
                    $this->ticketQuery()
                        ->whereKey($item['value'])
                        ->update([
                            'status' => $status,
                            'position' => $item['order'],
                            'completed_at' => $status === Status::DONE || $status === Status::DONE->value
                                ? now()
                                : null,
                        ]);
                }
            }
        });

        unset($this->boardTickets, $this->ticketsByStatus);

        $this->js('$wire.$island("board-tickets").$refresh()');
    }

    public function render(): View
    {
        return view('livewire.ticket-list');
    }
}
