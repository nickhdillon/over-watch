<?php

declare(strict_types=1);

namespace App\Mcp\Support;

use App\Enums\Status;
use App\Models\Project;
use App\Models\Ticket;

/**
 * Mirrors the ticket bookkeeping the Livewire screens do (sequence numbers,
 * board positions, completed_at) so tickets made over MCP behave the same.
 */
class TicketWorkflow
{
    public static function nextSequence(Project $project): int
    {
        return ((int) Ticket::query()
            ->where('project_id', $project->id)
            ->max('sequence')) + 1;
    }

    public static function nextPosition(Project $project, Status $status): int
    {
        return ((int) Ticket::query()
            ->where('project_id', $project->id)
            ->where('status', $status)
            ->max('position')) + 1;
    }

    /**
     * Attributes to write when a ticket or release moves to a new status.
     *
     * @return array<string, mixed>
     */
    public static function statusAttributes(Status $status): array
    {
        return [
            'status' => $status,
            'completed_at' => $status === Status::DONE ? now() : null,
        ];
    }
}
