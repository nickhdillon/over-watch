<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Projects;

use App\Mcp\Tools\OverwatchTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
#[Description('Permanently delete a project along with all of its tickets, releases and tags. Only the project owner can do this. Always confirm with the user first.')]
class DeleteProject extends OverwatchTool
{
    protected function run(Request $request, User $user): Response
    {
        $validated = $request->validate([
            'project' => ['required'],
            'confirm_key' => ['required', 'string'],
        ]);

        $project = $this->findProject($user, $validated['project']);
        $this->authorizeFor($user, 'delete', $project);

        if (strtoupper(trim($validated['confirm_key'])) !== $project->key) {
            return Response::error("confirm_key must match the project key ({$project->key}) to delete it.");
        }

        $tickets = $project->tickets()->count();
        $name = $project->name;

        $project->delete();

        return Response::text("Deleted project {$name} and its {$tickets} ticket(s).");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Project key (e.g. "OW"), slug, or id.')->required(),
            'confirm_key' => $schema->string()->description('Type the project key again to confirm the deletion.')->required(),
        ];
    }
}
