<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Releases;

use App\Enums\Status;
use App\Mcp\Support\Presenter;
use App\Mcp\Tools\OverwatchTool;
use App\Models\Release;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List releases, for one project or across all your projects, with ticket progress.')]
class ListReleases extends OverwatchTool
{
    protected function run(Request $request, User $user): Response
    {
        $validated = $request->validate([
            'project' => ['nullable'],
            'status' => ['nullable', 'array'],
            'status.*' => [Rule::enum(Status::class)],
        ]);

        $project = empty($validated['project']) ? null : $this->findProject($user, $validated['project']);

        $releases = Release::query()
            ->with('project')
            ->when(
                $project,
                fn (Builder $query): Builder => $query->where('project_id', $project->id),
                fn (Builder $query): Builder => $query->whereIn('project_id', $this->accessibleProjects($user)->select('id')),
            )
            ->when(! empty($validated['status']), fn (Builder $query): Builder => $query->whereIn('status', $validated['status']))
            ->withCount([
                'tickets',
                'tickets as completed_tickets_count' => fn (Builder $query): Builder => $query->where('status', Status::DONE),
            ])
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->orderBy('name')
            ->get();

        return Response::json([
            'releases' => $releases->map(fn (Release $release): array => Presenter::release($release))->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('Limit to one project: key (e.g. "OW"), slug, or id.'),
            'status' => $schema->array()->items($schema->string()->enum(array_column(Status::cases(), 'value')))->description('Only these statuses.'),
        ];
    }
}
