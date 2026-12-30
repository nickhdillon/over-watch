<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Projects;

use App\Enums\Color;
use App\Enums\Priority;
use App\Livewire\Concerns\ValidatesProjectIdentity;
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
#[Description('Update a project. Only the fields you send are changed; send null to clear an optional field. Changing the key changes every ticket key in the project.')]
class UpdateProject extends OverwatchTool
{
    use ValidatesProjectIdentity;

    private const FIELDS = ['name', 'key', 'description', 'url', 'repository_url', 'color', 'priority'];

    protected function run(Request $request, User $user): Response
    {
        $project = $this->findProject($user, (string) $request->get('project'));
        $this->authorizeFor($user, 'update', $project);

        if ($this->has($request, 'key')) {
            $request->merge(['key' => strtoupper(trim((string) $request->get('key')))]);
        }

        $identity = $this->projectIdentityRules($project->owner_id, $project);

        $validated = $request->validate([
            'project' => ['required'],
            'name' => ['bail', 'sometimes', ...$identity['name'], 'max:255'],
            'key' => ['sometimes', ...$identity['key']],
            'description' => ['sometimes', 'nullable', 'string'],
            'url' => ['sometimes', 'nullable', 'string', 'url'],
            'repository_url' => ['sometimes', 'nullable', 'string', 'url'],
            'color' => ['sometimes', 'nullable', Rule::enum(Color::class)],
            'priority' => ['sometimes', 'required', Rule::enum(Priority::class)],
        ]);

        $changes = Arr::only($validated, self::FIELDS);

        if ($changes === []) {
            return Response::error('Nothing to update. Send at least one of: '.implode(', ', self::FIELDS).'.');
        }

        $project->update($changes);

        return Response::json([
            'message' => "Updated project {$project->name}.",
            'project' => Presenter::project($project->refresh()),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Project key (e.g. "OW"), slug, or id.')->required(),
            'name' => $schema->string()->description('New name.'),
            'key' => $schema->string()->description('New 3-4 character key.'),
            'description' => $schema->string()->nullable(),
            'url' => $schema->string()->nullable(),
            'repository_url' => $schema->string()->nullable(),
            'color' => $schema->string()->enum(array_column(Color::cases(), 'value'))->nullable(),
            'priority' => $schema->string()->enum(array_column(Priority::cases(), 'value')),
        ];
    }
}
