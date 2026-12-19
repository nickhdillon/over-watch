<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Tags;

use App\Enums\Color;
use App\Mcp\Support\Presenter;
use App\Mcp\Tools\OverwatchTool;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a tag in a project so tickets can use it.')]
class CreateTag extends OverwatchTool
{
    protected function run(Request $request, User $user): Response
    {
        $project = $this->findProject($user, (string) $request->get('project'));
        $this->authorizeFor($user, 'create', [Tag::class, $project]);

        $validated = $request->validate([
            'project' => ['required'],
            'name' => ['required', 'string', 'max:50', Rule::unique('tags', 'name')->where('project_id', $project->id)],
            'color' => ['required', Rule::enum(Color::class)],
        ]);

        $tag = $project->tags()->create([
            'name' => trim($validated['name']),
            'color' => $validated['color'],
        ]);

        return Response::json([
            'message' => "Created tag {$tag->name} in {$project->key}.",
            'tag' => Presenter::tag($tag),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Project key (e.g. "OW"), slug, or id.')->required(),
            'name' => $schema->string()->description('Tag name, unique within the project.')->required(),
            'color' => $schema->string()->enum(array_column(Color::cases(), 'value'))->required(),
        ];
    }
}
