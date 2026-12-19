<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Tickets;

use App\Enums\Priority;
use App\Enums\Status;
use App\Mcp\Support\Presenter;
use App\Mcp\Support\TicketWorkflow;
use App\Mcp\Tools\OverwatchTool;
use App\Mcp\Tools\Tickets\Concerns\ResolvesTicketRelations;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Update a ticket: name, description, status, priority, release, tags or due date. Only the fields you send change; send null to clear release, description or due_date. tags replaces the whole set; use add_tags/remove_tags to adjust it.')]
class UpdateTicket extends OverwatchTool
{
    use ResolvesTicketRelations;

    protected function run(Request $request, User $user): Response
    {
        $validated = $request->validate([
            'ticket' => ['required'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::enum(Status::class)],
            'priority' => ['sometimes', 'required', Rule::enum(Priority::class)],
            'release' => ['sometimes', 'nullable'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string'],
            'add_tags' => ['sometimes', 'array'],
            'add_tags.*' => ['string'],
            'remove_tags' => ['sometimes', 'array'],
            'remove_tags.*' => ['string'],
            'due_date' => ['sometimes', 'nullable', 'date'],
        ]);

        $ticket = $this->findTicket($user, $validated['ticket']);
        $this->authorizeFor($user, 'update', $ticket);
        $project = $ticket->project;

        $changes = Arr::only($validated, ['name', 'description', 'priority', 'due_date']);

        if (isset($changes['name'])) {
            $this->ensureUniqueName($project, $changes['name'], $ticket);
        }

        if (array_key_exists('release', $validated)) {
            $changes['release_id'] = $validated['release'] === null || $validated['release'] === ''
                ? null
                : $this->findRelease($project, $validated['release'])->id;
        }

        if (isset($validated['status'])) {
            $status = Status::from($validated['status']);

            if ($status !== $ticket->status) {
                $changes = [
                    ...$changes,
                    ...TicketWorkflow::statusAttributes($status),
                    'position' => TicketWorkflow::nextPosition($project, $status),
                ];
            }
        }

        $tag_ids = null;

        if (array_key_exists('tags', $validated)) {
            $tag_ids = $this->tagIds($project, $validated['tags']);
        }

        $add_ids = $this->tagIds($project, $validated['add_tags'] ?? []);
        $remove_ids = $this->tagIds($project, $validated['remove_tags'] ?? []);

        $touches_tags = $tag_ids !== null || $add_ids !== [] || $remove_ids !== [];

        if ($changes === [] && ! $touches_tags && ! array_key_exists('status', $validated)) {
            return Response::error('Nothing to update. Send at least one field to change.');
        }

        DB::transaction(function () use ($ticket, $changes, $tag_ids, $add_ids, $remove_ids, $touches_tags): void {
            if ($changes !== []) {
                $ticket->update($changes);
            }

            if (! $touches_tags) {
                return;
            }

            $ids = collect($tag_ids ?? $ticket->tags()->pluck('tags.id')->all())
                ->merge($add_ids)
                ->diff($remove_ids)
                ->unique()
                ->values()
                ->all();

            $ticket->tags()->sync($ids);
        });

        return Response::json([
            'message' => "Updated {$ticket->issue_key}.",
            'ticket' => Presenter::ticket($ticket->refresh()),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'ticket' => $schema->string()->description('Ticket key like "OW-12", or its numeric id.')->required(),
            'name' => $schema->string(),
            'description' => $schema->string()->nullable(),
            'status' => $schema->string()->enum(array_column(Status::cases(), 'value'))->description('Moving to "done" stamps completed_at; moving out clears it.'),
            'priority' => $schema->string()->enum(array_column(Priority::cases(), 'value')),
            'release' => $schema->string()->nullable()->description('Release slug, name, or id in the same project; null removes it from its release.'),
            'tags' => $schema->array()->items($schema->string())->description('Replace all tags with these existing tag names.'),
            'add_tags' => $schema->array()->items($schema->string())->description('Existing tag names to add.'),
            'remove_tags' => $schema->array()->items($schema->string())->description('Tag names to remove.'),
            'due_date' => $schema->string()->format('date')->nullable()->description('YYYY-MM-DD, or null to clear.'),
        ];
    }
}
