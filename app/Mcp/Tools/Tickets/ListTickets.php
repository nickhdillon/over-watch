<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Tickets;

use App\Enums\Priority;
use App\Enums\Status;
use App\Mcp\Support\Presenter;
use App\Mcp\Tools\OverwatchTool;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Search and filter tickets across your projects. Filters combine with AND. Results are ordered like the board (status, then position) and capped by limit.')]
class ListTickets extends OverwatchTool
{
    protected function run(Request $request, User $user): Response
    {
        $validated = $request->validate([
            'project' => ['nullable'],
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'array'],
            'status.*' => [Rule::enum(Status::class)],
            'priority' => ['nullable', 'array'],
            'priority.*' => [Rule::enum(Priority::class)],
            'release' => ['nullable'],
            'tag' => ['nullable', 'string'],
            'assigned_to_me' => ['nullable', 'boolean'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
            'offset' => ['nullable', 'integer', 'min:0'],
        ]);

        if ((isset($validated['release']) || isset($validated['tag'])) && empty($validated['project'])) {
            return Response::error('Pass a project when filtering by release or tag.');
        }

        $project = empty($validated['project']) ? null : $this->findProject($user, $validated['project']);
        $release = $project && isset($validated['release']) ? $this->findRelease($project, $validated['release']) : null;
        $tag = $project && isset($validated['tag']) ? $this->findTag($project, $validated['tag']) : null;

        $limit = (int) ($validated['limit'] ?? 50);
        $offset = (int) ($validated['offset'] ?? 0);

        $query = Ticket::query()
            ->with(['project', 'release', 'tags'])
            ->when(
                $project,
                fn (Builder $query): Builder => $query->where('project_id', $project->id),
                fn (Builder $query): Builder => $query->whereIn('project_id', $this->accessibleProjects($user)->select('id')),
            )
            ->when($release, fn (Builder $query): Builder => $query->where('release_id', $release->id))
            ->when($tag, fn (Builder $query): Builder => $query->whereHas('tags', fn (Builder $query): Builder => $query->whereKey($tag->id)))
            ->when(! empty($validated['status']), fn (Builder $query): Builder => $query->whereIn('status', $validated['status']))
            ->when(! empty($validated['priority']), fn (Builder $query): Builder => $query->whereIn('priority', $validated['priority']))
            ->when($validated['assigned_to_me'] ?? false, fn (Builder $query): Builder => $query->where('user_id', $user->id))
            ->when(! empty($validated['search']), fn (Builder $query): Builder => $query->search($validated['search'], true));

        $total = (clone $query)->count();

        $tickets = $query
            ->orderBy('project_id')
            ->orderByRaw(
                'CASE status WHEN ? THEN 1 WHEN ? THEN 2 WHEN ? THEN 3 WHEN ? THEN 4 ELSE 5 END',
                array_map(fn (Status $status): string => $status->value, [Status::IN_PROGRESS, Status::IN_REVIEW, Status::OPEN, Status::DONE]),
            )
            ->orderBy('position')
            ->skip($offset)
            ->take($limit)
            ->get();

        return Response::json([
            'total' => $total,
            'returned' => $tickets->count(),
            'offset' => $offset,
            'has_more' => $offset + $tickets->count() < $total,
            'tickets' => $tickets->map(fn (Ticket $ticket): array => Presenter::ticketSummary($ticket))->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Limit to one project: key (e.g. "OW"), slug, or id.'),
            'search' => $schema->string()->description('Matches ticket name, assignee name, tag name, project key, or a ticket key like "OW-12".'),
            'status' => $schema->array()->items($schema->string()->enum(array_column(Status::cases(), 'value')))->description('Only these statuses.'),
            'priority' => $schema->array()->items($schema->string()->enum(array_column(Priority::cases(), 'value')))->description('Only these priorities.'),
            'release' => $schema->string()->description('Release slug, name, or id (requires project).'),
            'tag' => $schema->string()->description('Tag name (requires project).'),
            'assigned_to_me' => $schema->boolean()->description('Only tickets assigned to you.'),
            'limit' => $schema->integer()->min(1)->max(200)->description('Defaults to 50.'),
            'offset' => $schema->integer()->min(0)->description('For paging through large results.'),
        ];
    }
}
