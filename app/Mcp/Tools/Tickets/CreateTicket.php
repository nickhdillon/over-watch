<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Tickets;

use App\Enums\Priority;
use App\Enums\Status;
use App\Mcp\Support\Presenter;
use App\Mcp\Support\TicketWorkflow;
use App\Mcp\Tools\OverwatchTool;
use App\Mcp\Tools\Tickets\Concerns\ResolvesTicketRelations;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a ticket in a project. It gets the next key (e.g. OW-13) and goes to the bottom of its status column. Tags must already exist in the project.')]
class CreateTicket extends OverwatchTool
{
    use ResolvesTicketRelations;

    protected function run(Request $request, User $user): Response
    {
        $validated = $request->validate([
            'project' => ['required'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', Rule::enum(Status::class)],
            'priority' => ['nullable', Rule::enum(Priority::class)],
            'release' => ['nullable'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string'],
            'due_date' => ['nullable', 'date'],
        ]);

        $project = $this->findProject($user, $validated['project']);
        $this->authorizeFor($user, 'create', [Ticket::class, $project]);

        $this->ensureUniqueName($project, $validated['name']);

        $release = isset($validated['release']) ? $this->findRelease($project, $validated['release']) : null;
        $tag_ids = $this->tagIds($project, $validated['tags'] ?? []);
        $status = Status::from($validated['status'] ?? Status::OPEN->value);

        $ticket = DB::transaction(function () use ($validated, $project, $release, $tag_ids, $status, $user): Ticket {
            $ticket = Ticket::create([
                'project_id' => $project->id,
                'release_id' => $release?->id,
                'user_id' => $user->id,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'priority' => $validated['priority'] ?? Priority::MEDIUM->value,
                'due_date' => $validated['due_date'] ?? null,
                'sequence' => TicketWorkflow::nextSequence($project),
                'position' => TicketWorkflow::nextPosition($project, $status),
                ...TicketWorkflow::statusAttributes($status),
            ]);

            $ticket->tags()->sync($tag_ids);

            return $ticket;
        });

        return Response::json([
            'message' => "Created {$ticket->issue_key}.",
            'ticket' => Presenter::ticket($ticket->refresh()),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Project key (e.g. "OW"), slug, or id.')->required(),
            'name' => $schema->string()->description('Ticket title. Must be unique within the project.')->required(),
            'description' => $schema->string()->description('Details, steps to reproduce, acceptance criteria, etc.'),
            'status' => $schema->string()->enum(array_column(Status::cases(), 'value'))->description('Defaults to "open".'),
            'priority' => $schema->string()->enum(array_column(Priority::cases(), 'value'))->description('Defaults to "medium".'),
            'release' => $schema->string()->description('Release slug, name, or id in the same project.'),
            'tags' => $schema->array()->items($schema->string())->description('Names of existing tags in the project.'),
            'due_date' => $schema->string()->format('date')->description('YYYY-MM-DD.'),
        ];
    }
}
