<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Releases;

use App\Enums\Status;
use App\Mcp\Support\Presenter;
use App\Mcp\Tools\OverwatchTool;
use App\Mcp\Tools\Releases\Concerns\ValidatesReleaseNames;
use App\Models\Release;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a release in a project. Add tickets to it with create-ticket or update-ticket.')]
class CreateRelease extends OverwatchTool
{
    use ValidatesReleaseNames;

    protected function run(Request $request, User $user): Response
    {
        $validated = $request->validate([
            'project' => ['required'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $project = $this->findProject($user, $validated['project']);
        $this->authorizeFor($user, 'create', [Release::class, $project]);

        $this->ensureUniqueReleaseName($project, $validated['name']);

        $release = Release::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'start_date' => $validated['start_date'] ?? null,
            'due_date' => $validated['due_date'] ?? null,
            'status' => Status::OPEN,
        ]);

        return Response::json([
            'message' => "Created release {$release->name} in {$project->key}.",
            'release' => Presenter::release($release),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Project key (e.g. "OW"), slug, or id.')->required(),
            'name' => $schema->string()->description('Release name, e.g. "v1.2". Unique within the project.')->required(),
            'description' => $schema->string(),
            'start_date' => $schema->string()->format('date')->description('YYYY-MM-DD.'),
            'due_date' => $schema->string()->format('date')->description('YYYY-MM-DD.'),
        ];
    }
}
