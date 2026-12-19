<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Releases;

use App\Mcp\Tools\OverwatchTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
#[Description('Delete a release. Its tickets are kept and simply no longer belong to a release.')]
class DeleteRelease extends OverwatchTool
{
    protected function run(Request $request, User $user): Response
    {
        $validated = $request->validate([
            'project' => ['required'],
            'release' => ['required'],
        ]);

        $project = $this->findProject($user, $validated['project']);
        $release = $this->findRelease($project, $validated['release']);
        $this->authorizeFor($user, 'delete', $release);

        $tickets = $release->tickets()->count();
        $name = $release->name;

        $release->delete();

        return Response::text("Deleted release {$name} from {$project->key}. Its {$tickets} ticket(s) were kept.");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Project key (e.g. "OW"), slug, or id.')->required(),
            'release' => $schema->string()->description('Release slug, name, or id.')->required(),
        ];
    }
}
