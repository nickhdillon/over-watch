<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Tickets;

use App\Mcp\Support\Presenter;
use App\Mcp\Tools\OverwatchTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Get a ticket\'s full details, including its description, by key (e.g. "OW-12").')]
class GetTicket extends OverwatchTool
{
    protected function run(Request $request, User $user): Response
    {
        $validated = $request->validate([
            'ticket' => ['required'],
        ]);

        $ticket = $this->findTicket($user, $validated['ticket']);
        $this->authorizeFor($user, 'view', $ticket);

        return Response::json(['ticket' => Presenter::ticket($ticket)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'ticket' => $schema->string()->description('Ticket key like "OW-12", or its numeric id.')->required(),
        ];
    }
}
