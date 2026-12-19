<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Releases;

use App\Enums\Status;
use App\Mcp\Support\Presenter;
use App\Mcp\Tools\OverwatchTool;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Get a release with its progress and the tickets in it.')]
class GetRelease extends OverwatchTool
{
    protected function run(Request $request, User $user): Response
    {
        $validated = $request->validate([
            'project' => ['required'],
            'release' => ['required'],
        ]);

        $project = $this->findProject($user, $validated['project']);
        $release = $this->findRelease($project, $validated['release']);
        $this->authorizeFor($user, 'view', $release);

        $release->loadCount([
            'tickets',
            'tickets as completed_tickets_count' => fn (Builder $query): Builder => $query->where('status', Status::DONE),
        ]);

        $tickets = $release->tickets()
            ->with(['project', 'tags'])
            ->orderBy('position')
            ->get();

        return Response::json([
            'release' => Presenter::release($release),
            'tickets' => $tickets->map(fn (Ticket $ticket): array => Presenter::ticketSummary($ticket))->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Project key (e.g. "OW"), slug, or id.')->required(),
            'release' => $schema->string()->description('Release slug, name, or id.')->required(),
        ];
    }
}
