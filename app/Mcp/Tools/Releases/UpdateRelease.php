<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Releases;

use App\Enums\Status;
use App\Mcp\Support\Presenter;
use App\Mcp\Support\TicketWorkflow;
use App\Mcp\Tools\OverwatchTool;
use App\Mcp\Tools\Releases\Concerns\ValidatesReleaseNames;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Update a release\'s name, description, dates or status. Only the fields you send change; send null to clear description or a date.')]
class UpdateRelease extends OverwatchTool
{
    use ValidatesReleaseNames;

    protected function run(Request $request, User $user): Response
    {
        $validated = $request->validate([
            'project' => ['required'],
            'release' => ['required'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'due_date' => ['sometimes', 'nullable', 'date'],
            'status' => ['sometimes', 'required', Rule::enum(Status::class)],
        ]);

        $project = $this->findProject($user, $validated['project']);
        $release = $this->findRelease($project, $validated['release']);
        $this->authorizeFor($user, 'update', $release);

        $changes = Arr::only($validated, ['name', 'description', 'start_date', 'due_date']);

        if (isset($changes['name'])) {
            $this->ensureUniqueReleaseName($project, $changes['name'], $release);
        }

        if (isset($validated['status'])) {
            $status = Status::from($validated['status']);

            if ($status !== $release->status) {
                $changes = [...$changes, ...TicketWorkflow::statusAttributes($status)];
            }
        }

        if ($changes === [] && ! isset($validated['status'])) {
            return Response::error('Nothing to update. Send at least one field to change.');
        }

        if ($changes !== []) {
            $release->update($changes);
        }

        return Response::json([
            'message' => "Updated release {$release->name}.",
            'release' => Presenter::release($release->refresh()),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Project key (e.g. "OW"), slug, or id.')->required(),
            'release' => $schema->string()->description('Release slug, name, or id.')->required(),
            'name' => $schema->string(),
            'description' => $schema->string()->nullable(),
            'start_date' => $schema->string()->format('date')->nullable(),
            'due_date' => $schema->string()->format('date')->nullable(),
            'status' => $schema->string()->enum(array_column(Status::cases(), 'value')),
        ];
    }
}
