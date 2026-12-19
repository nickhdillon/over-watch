<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Tags;

use App\Mcp\Support\Presenter;
use App\Mcp\Tools\OverwatchTool;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List a project\'s tags with how many tickets use each.')]
class ListTags extends OverwatchTool
{
    protected function run(Request $request, User $user): Response
    {
        $validated = $request->validate([
            'project' => ['required'],
        ]);

        $project = $this->findProject($user, $validated['project']);
        $this->authorizeFor($user, 'view', $project);

        return Response::json([
            'project' => $project->key,
            'tags' => $project->tags()
                ->withCount('tickets')
                ->orderBy('name')
                ->get()
                ->map(fn (Tag $tag): array => Presenter::tag($tag))
                ->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Project key (e.g. "OW"), slug, or id.')->required(),
        ];
    }
}
