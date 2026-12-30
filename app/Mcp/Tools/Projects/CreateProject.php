<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Projects;

use App\Enums\Color;
use App\Enums\Priority;
use App\Enums\ProjectRole;
use App\Livewire\Concerns\ValidatesProjectIdentity;
use App\Mcp\Support\Presenter;
use App\Mcp\Tools\OverwatchTool;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a new project. You become its owner. The key (3-4 letters/numbers, e.g. "OW") prefixes its ticket keys like OW-1.')]
class CreateProject extends OverwatchTool
{
    use ValidatesProjectIdentity;

    protected function run(Request $request, User $user): Response
    {
        $this->authorizeFor($user, 'create', Project::class);

        $request->merge([
            'key' => strtoupper(trim((string) $request->get('key'))),
        ]);

        $identity = $this->projectIdentityRules($user->id);

        $validated = $request->validate([
            'name' => ['bail', ...$identity['name'], 'max:255'],
            'key' => $identity['key'],
            'description' => ['nullable', 'string'],
            'url' => ['nullable', 'string', 'url'],
            'repository_url' => ['nullable', 'string', 'url'],
            'color' => ['nullable', Rule::enum(Color::class)],
            'priority' => ['nullable', Rule::enum(Priority::class)],
        ]);

        $project = DB::transaction(function () use ($validated, $user): Project {
            $project = Project::create([
                ...$validated,
                'priority' => $validated['priority'] ?? Priority::MEDIUM->value,
                'owner_id' => $user->id,
            ]);

            $project->users()->attach($user->id, ['role' => ProjectRole::OWNER->value]);

            return $project;
        });

        return Response::json([
            'message' => "Created project {$project->name} ({$project->key}).",
            'project' => Presenter::project($project),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('Project name.')->required(),
            'key' => $schema->string()->description('3-4 uppercase letters or numbers, unique among your projects, e.g. "OW".')->required(),
            'description' => $schema->string()->description('What the project is about.'),
            'url' => $schema->string()->description('Website URL for the project.'),
            'repository_url' => $schema->string()->description('Source repository URL.'),
            'color' => $schema->string()->enum(array_column(Color::cases(), 'value'))->description('Accent color.'),
            'priority' => $schema->string()->enum(array_column(Priority::cases(), 'value'))->description('Defaults to "medium".'),
        ];
    }
}
