<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Tags;

use App\Enums\Color;
use App\Mcp\Support\Presenter;
use App\Mcp\Tools\OverwatchTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Rename a tag or change its color. Tickets keep the tag.')]
class UpdateTag extends OverwatchTool
{
    protected function run(Request $request, User $user): Response
    {
        $project = $this->findProject($user, (string) $request->get('project'));
        $tag = $this->findTag($project, (string) $request->get('tag'));
        $this->authorizeFor($user, 'update', $tag);

        $validated = $request->validate([
            'project' => ['required'],
            'tag' => ['required'],
            'name' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('tags', 'name')->where('project_id', $project->id)->ignore($tag)],
            'color' => ['sometimes', 'required', Rule::enum(Color::class)],
        ]);

        $changes = Arr::only($validated, ['name', 'color']);

        if ($changes === []) {
            return Response::error('Nothing to update. Send name and/or color.');
        }

        $tag->update($changes);

        return Response::json([
            'message' => "Updated tag {$tag->name}.",
            'tag' => Presenter::tag($tag->refresh()),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Project key (e.g. "OW"), slug, or id.')->required(),
            'tag' => $schema->string()->description('Current tag name or id.')->required(),
            'name' => $schema->string()->description('New name.'),
            'color' => $schema->string()->enum(array_column(Color::cases(), 'value')),
        ];
    }
}
