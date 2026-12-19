<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Tickets\Concerns;

use App\Models\Project;
use App\Models\Ticket;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait ResolvesTicketRelations
{
    /**
     * Turn tag names into ids for the project, failing loudly on unknown tags
     * (the web form silently drops them, which is confusing for an agent).
     *
     * @param  array<int, string>  $names
     * @return array<int, int>
     */
    protected function tagIds(Project $project, array $names): array
    {
        $wanted = collect($names)
            ->map(fn (string $name): string => trim($name))
            ->filter()
            ->unique(fn (string $name): string => mb_strtolower($name));

        if ($wanted->isEmpty()) {
            return [];
        }

        $tags = $project->tags()->get(['id', 'name'])
            ->keyBy(fn ($tag): string => mb_strtolower($tag->name));

        $missing = $wanted->reject(fn (string $name): bool => $tags->has(mb_strtolower($name)));

        if ($missing->isNotEmpty()) {
            $available = $tags->pluck('name')->sort()->implode(', ') ?: 'none yet';

            throw ValidationException::withMessages([
                'tags' => "Unknown tag(s) in {$project->key}: {$missing->implode(', ')}. Available: {$available}. Create new tags with create-tag first.",
            ]);
        }

        return $wanted->map(fn (string $name): int => $tags[mb_strtolower($name)]->id)->values()->all();
    }

    /**
     * Ticket slugs are unique per project, so names that slug the same collide.
     */
    protected function ensureUniqueName(Project $project, string $name, ?Ticket $ignore = null): void
    {
        $taken = $project->tickets()
            ->where('slug', Str::slug($name))
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->id))
            ->first();

        if ($taken) {
            throw ValidationException::withMessages([
                'name' => "{$project->key}-{$taken->sequence} already has a name like that. Ticket names must be unique within a project.",
            ]);
        }
    }
}
