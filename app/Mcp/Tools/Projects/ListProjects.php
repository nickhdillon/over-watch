<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Projects;

use App\Enums\Status;
use App\Mcp\Support\Presenter;
use App\Mcp\Tools\OverwatchTool;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List the Overwatch projects you own or belong to, with ticket counts. Optionally filter by name or key.')]
class ListProjects extends OverwatchTool
{
    protected function run(Request $request, User $user): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));

        $projects = $this->accessibleProjects($user)
            ->when($search !== '', fn (Builder $query): Builder => $query->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('key', strtoupper($search));
            }))
            ->withCount([
                'tickets',
                'tickets as open_tickets_count' => fn (Builder $query): Builder => $query->where('status', '!=', Status::DONE),
            ])
            ->orderBy('name')
            ->get();

        return Response::json([
            'projects' => $projects->map(fn (Project $project): array => Presenter::project($project))->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Filter by part of the project name, or an exact project key like "OW".'),
        ];
    }
}
