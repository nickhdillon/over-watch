<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Project;
use App\Models\Release;
use App\Models\Tag;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

/**
 * Base class for every Overwatch MCP tool.
 *
 * Resolves the authenticated user, runs the tool, and turns "not found" and
 * "not allowed" into the same friendly error so tools never leak whether a
 * project or ticket the user can't see exists.
 */
abstract class OverwatchTool extends Tool
{
    abstract protected function run(Request $request, User $user): Response;

    public function handle(Request $request): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return Response::error('You must be signed in to Overwatch to use this tool.');
        }

        // MCP arguments skip the TrimStrings middleware, so " Bug" would pass as a new name.
        if (is_string($request->get('name'))) {
            $request->merge(['name' => trim($request->get('name'))]);
        }

        try {
            return $this->run($request, $user);
        } catch (ModelNotFoundException) {
            return Response::error('Not found, or you don\'t have access to it.');
        } catch (AuthorizationException $exception) {
            return Response::error(
                $exception->status() === 404
                    ? 'Not found, or you don\'t have access to it.'
                    : 'You don\'t have permission to do that.',
            );
        }
    }

    /**
     * Whether the caller sent this argument at all (so `null` can mean "clear it").
     */
    protected function has(Request $request, string $key): bool
    {
        return array_key_exists($key, $request->all());
    }

    protected function authorizeFor(User $user, string $ability, mixed $arguments): void
    {
        Gate::forUser($user)->authorize($ability, $arguments);
    }

    /**
     * @return Builder<Project>
     */
    protected function accessibleProjects(User $user): Builder
    {
        return Project::query()->where(function (Builder $query) use ($user): void {
            $query->where('owner_id', $user->id)
                ->orWhereHas('users', fn (Builder $query): Builder => $query->whereKey($user->id));
        });
    }

    /**
     * Find a project by its key (e.g. "OW"), slug, or numeric id.
     */
    protected function findProject(User $user, string|int $identifier): Project
    {
        $identifier = trim((string) $identifier);

        if ($identifier === '') {
            throw ValidationException::withMessages(['project' => 'The project field is required.']);
        }

        $key = strtoupper($identifier);

        // One project's key can be another's slug or id, and keys are only unique
        // per owner, so prefer the key, then the slug, then the user's own project.
        return $this->accessibleProjects($user)
            ->where(function (Builder $query) use ($identifier, $key): void {
                $query->where('key', $key)
                    ->orWhere('slug', $identifier);

                if (ctype_digit($identifier)) {
                    $query->orWhere('id', (int) $identifier);
                }
            })
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Project $project): array => [
                $project->key !== $key,
                $project->slug !== $identifier,
                $project->owner_id !== $user->id,
            ])
            ->first() ?? throw new ModelNotFoundException;
    }

    /**
     * Find a ticket by its issue key (e.g. "OW-12") or numeric id.
     */
    protected function findTicket(User $user, string|int $identifier): Ticket
    {
        $identifier = trim((string) $identifier);

        $query = Ticket::query()
            ->with(['project', 'release', 'tags', 'assignee'])
            ->whereIn('project_id', $this->accessibleProjects($user)->select('id'));

        if (preg_match('/^([a-z0-9]+)-(\d+)$/i', $identifier, $matches)) {
            $project = $this->findProject($user, $matches[1]);

            return $query->where('project_id', $project->id)
                ->where('sequence', (int) $matches[2])
                ->firstOrFail();
        }

        if (ctype_digit($identifier)) {
            return $query->whereKey((int) $identifier)->firstOrFail();
        }

        throw new ModelNotFoundException;
    }

    /**
     * Find a release in a project by its name, slug, or numeric id, in that order,
     * since one release's name can be another's slug.
     */
    protected function findRelease(Project $project, string|int $identifier): Release
    {
        $identifier = trim((string) $identifier);

        return $project->releases()
            ->where(function (Builder $query) use ($identifier): void {
                $query->where('name', $identifier)->orWhere('slug', $identifier);

                if (ctype_digit($identifier)) {
                    $query->orWhere('id', (int) $identifier);
                }
            })
            ->get()
            ->sortBy(fn (Release $release): array => [
                $release->name !== $identifier,
                $release->slug !== $identifier,
            ])
            ->first() ?? throw new ModelNotFoundException;
    }

    /**
     * Find a tag in a project by its name (case-insensitive) or numeric id.
     */
    protected function findTag(Project $project, string|int $identifier): Tag
    {
        $identifier = trim((string) $identifier);

        return $project->tags()
            ->where(function (Builder $query) use ($identifier): void {
                $query->whereRaw('lower(name) = ?', [mb_strtolower($identifier)]);

                if (ctype_digit($identifier)) {
                    $query->orWhere('id', (int) $identifier);
                }
            })
            ->get()
            ->sortBy(fn (Tag $tag): array => [
                $tag->name !== $identifier,
                mb_strtolower($tag->name) !== mb_strtolower($identifier),
            ])
            ->first() ?? throw new ModelNotFoundException;
    }
}
