<?php

declare(strict_types=1);

namespace App\Mcp\Support;

use App\Models\Project;
use App\Models\Release;
use App\Models\Tag;
use App\Models\Ticket;

/**
 * Turns models into the plain arrays the MCP tools return.
 */
class Presenter
{
    /**
     * @return array<string, mixed>
     */
    public static function project(Project $project): array
    {
        return array_filter([
            'id' => $project->id,
            'key' => $project->key,
            'name' => $project->name,
            'slug' => $project->slug,
            'description' => $project->description,
            'url' => $project->url,
            'repository_url' => $project->repository_url,
            'color' => $project->color?->value,
            'priority' => $project->priority?->value,
            'tickets_count' => $project->tickets_count ?? null,
            'open_tickets_count' => $project->open_tickets_count ?? null,
            'web_url' => route('project.view', $project),
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public static function ticket(Ticket $ticket): array
    {
        $ticket->loadMissing(['project', 'release', 'tags', 'assignee']);

        return [
            'id' => $ticket->id,
            'key' => $ticket->issue_key,
            'name' => $ticket->name,
            'description' => $ticket->description,
            'status' => $ticket->status?->value,
            'priority' => $ticket->priority?->value,
            'due_date' => $ticket->due_date?->toDateString(),
            'completed_at' => $ticket->completed_at ? (string) $ticket->completed_at : null,
            'project' => ['key' => $ticket->project->key, 'name' => $ticket->project->name],
            'release' => $ticket->release
                ? ['id' => $ticket->release->id, 'slug' => $ticket->release->slug, 'name' => $ticket->release->name]
                : null,
            'tags' => $ticket->tags->pluck('name')->all(),
            'assignee' => $ticket->assignee?->name,
            'created_at' => $ticket->created_at?->toIso8601String(),
            'updated_at' => $ticket->updated_at?->toIso8601String(),
            'web_url' => route('project.tickets', ['project' => $ticket->project, 'ticket' => $ticket->issue_key]),
        ];
    }

    /**
     * Shorter shape for lists, so big result sets stay readable.
     *
     * @return array<string, mixed>
     */
    public static function ticketSummary(Ticket $ticket): array
    {
        return array_filter([
            'key' => $ticket->issue_key,
            'name' => $ticket->name,
            'status' => $ticket->status?->value,
            'priority' => $ticket->priority?->value,
            'release' => $ticket->release?->name,
            'tags' => $ticket->relationLoaded('tags') ? $ticket->tags->pluck('name')->all() : null,
            'due_date' => $ticket->due_date?->toDateString(),
        ], fn (mixed $value): bool => $value !== null && $value !== []);
    }

    /**
     * @return array<string, mixed>
     */
    public static function release(Release $release): array
    {
        $release->loadMissing('project');

        return array_filter([
            'id' => $release->id,
            'slug' => $release->slug,
            'name' => $release->name,
            'description' => $release->description,
            'status' => $release->status->value,
            'start_date' => $release->start_date?->toDateString(),
            'due_date' => $release->due_date?->toDateString(),
            'completed_at' => $release->completed_at ? (string) $release->completed_at : null,
            'project' => $release->project->key,
            'tickets_count' => $release->tickets_count ?? null,
            'completed_tickets_count' => $release->completed_tickets_count ?? null,
            'web_url' => route('project.release.view', [$release->project, $release]),
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public static function tag(Tag $tag): array
    {
        return array_filter([
            'id' => $tag->id,
            'name' => $tag->name,
            'color' => $tag->color?->value,
            'tickets_count' => $tag->tickets_count ?? null,
        ], fn (mixed $value): bool => $value !== null);
    }
}
