<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Tags;

use App\Mcp\Tools\OverwatchTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
#[Description('Delete a tag from a project. It is removed from every ticket that had it; the tickets themselves stay.')]
class DeleteTag extends OverwatchTool
{
    protected function run(Request $request, User $user): Response
    {
        $validated = $request->validate([
            'project' => ['required'],
            'tag' => ['required'],
        ]);

        $project = $this->findProject($user, $validated['project']);
        $tag = $this->findTag($project, $validated['tag']);
        $this->authorizeFor($user, 'delete', $tag);

        $used_by = $tag->tickets()->count();
        $name = $tag->name;

        $tag->delete();

        return Response::text("Deleted tag {$name} from {$project->key} (it was on {$used_by} ticket(s)).");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Project key (e.g. "OW"), slug, or id.')->required(),
            'tag' => $schema->string()->description('Tag name or id.')->required(),
        ];
    }
}
