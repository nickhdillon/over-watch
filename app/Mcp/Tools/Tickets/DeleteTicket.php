<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Tickets;

use App\Mcp\Tools\OverwatchTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
#[Description('Permanently delete a ticket. Prefer setting its status to "done" unless the user clearly wants it gone.')]
class DeleteTicket extends OverwatchTool
{
    protected function run(Request $request, User $user): Response
    {
        $validated = $request->validate([
            'ticket' => ['required'],
        ]);

        $ticket = $this->findTicket($user, $validated['ticket']);
        $this->authorizeFor($user, 'delete', $ticket);

        $label = "{$ticket->issue_key} ({$ticket->name})";

        $ticket->delete();

        return Response::text("Deleted {$label}.");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'ticket' => $schema->string()->description('Ticket key like "OW-12", or its numeric id.')->required(),
        ];
    }
}
