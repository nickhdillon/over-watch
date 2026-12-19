<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Projects;

use App\Enums\Status;
use App\Mcp\Support\Presenter;
use App\Mcp\Tools\OverwatchTool;
use App\Models\Release;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Get one project\'s details: ticket counts by status, its releases, and its tags.')]
class GetProject extends OverwatchTool
{
    protected function run(Request $request, User $user): Response
    {
        $validated = $request->validate([
            'project' => ['required'],
        ]);

        $project = $this->findProject($user, $validated['project']);
        $this->authorizeFor($user, 'view', $project);

        $counts = $project->tickets()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Response::json([
            'project' => Presenter::project($project),
            'tickets_by_status' => collect(Status::cases())
                ->mapWithKeys(fn (Status $status): array => [$status->value => (int) ($counts[$status->value] ?? 0)])
                ->all(),
            'releases' => $project->releases()
                ->withCount('tickets')
                ->orderBy('due_date')
                ->get()
                ->map(fn (Release $release): array => Presenter::release($release))
                ->all(),
            'tags' => $project->tags()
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
