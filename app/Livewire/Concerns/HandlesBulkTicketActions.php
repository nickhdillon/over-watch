<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Enums\Priority;
use App\Enums\Status;
use App\Models\Release;
use App\Models\Ticket;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Str;

trait HandlesBulkTicketActions
{
    use AuthorizesRequests;

    public function updateTicketsStatus(array $ticket_ids, Status $status): void
    {
        $tickets = $this->findBulkTickets($ticket_ids, 'update');


        $this->bulkTicketQuery($tickets)
            ->where('status', '!=', $status)
            ->update([
                'status' => $status,
                'completed_at' => $status === Status::DONE ? now() : null,
            ]);

        $this->finishBulkAction("Moved {$this->bulkTicketCount($tickets)} to {$status->label()}.");
    }

    public function updateTicketsPriority(array $ticket_ids, Priority $priority): void
    {
        $tickets = $this->findBulkTickets($ticket_ids, 'update');

        $this->bulkTicketQuery($tickets)->update(['priority' => $priority]);

        $this->finishBulkAction("Set {$this->bulkTicketCount($tickets)} to {$priority->label()} priority.");
    }

    public function addTicketsToRelease(array $ticket_ids, int $release_id): void
    {
        $tickets = $this->findBulkTickets($ticket_ids, 'update');

        $release = Release::query()->findOrFail($release_id);

        abort_unless(
            $tickets->every(fn (Ticket $ticket): bool => $ticket->project_id === $release->project_id),
            422,
            'Tickets can only be added to a release in their own project.',
        );

        [$existing_tickets, $new_tickets] = $tickets->partition(
            fn (Ticket $ticket): bool => $ticket->release_id === $release->id,
        );

        if ($new_tickets->isEmpty()) {
            Flux::toast("Already in the {$release->name} release.", variant: 'warning');

            return;
        }

        $this->bulkTicketQuery($new_tickets)->update(['release_id' => $release->id]);

        $message = "Added {$this->bulkTicketCount($new_tickets)} to the {$release->name} release.";

        if ($existing_tickets->isNotEmpty()) {
            $message .= " Skipped {$this->bulkTicketCount($existing_tickets)} already in it.";
        }

        $this->finishBulkAction($message);
    }

    public function removeTicketsFromRelease(array $ticket_ids): void
    {
        $tickets = $this->findBulkTickets($ticket_ids, 'update')->whereNotNull('release_id');

        $this->bulkTicketQuery($tickets)->update(['release_id' => null]);

        $this->finishBulkAction("Removed {$this->bulkTicketCount($tickets)} from their release.");
    }

    public function deleteTickets(array $ticket_ids): void
    {
        $tickets = $this->findBulkTickets($ticket_ids, 'delete');

        $this->bulkTicketQuery($tickets)->delete();

        $this->finishBulkAction("Deleted {$this->bulkTicketCount($tickets)}.");
    }

    /**
     * The ids come from the browser, so only tickets that belong to this list are returned.
     *
     * @return Collection<int, Ticket>
     */
    private function findBulkTickets(array $ticket_ids, string $ability): Collection
    {
        $tickets = $this->ticketQuery()
            ->with('project')
            ->whereKey($ticket_ids)
            ->get();

        // Ticket access is decided by the project, so one check per project is enough.
        $tickets
            ->unique('project_id')
            ->each(fn (Ticket $ticket) => $this->authorize($ability, $ticket));

        return $tickets;
    }

    /**
     * @param  Collection<int, Ticket>  $tickets
     * @return Builder<Ticket>
     */
    private function bulkTicketQuery(Collection $tickets): Builder
    {
        return Ticket::query()->whereKey($tickets->modelKeys());
    }

    /**
     * @param  Collection<int, Ticket>  $tickets
     */
    private function bulkTicketCount(Collection $tickets): string
    {
        return $tickets->count() . ' ' . Str::plural('ticket', $tickets->count());
    }

    private function finishBulkAction(string $message): void
    {
        $this->refreshTickets();

        if (isset($this->release)) {
            $this->dispatch('release-ticket-group-updated');
        }

        Flux::toast($message, variant: 'success');
    }
}
