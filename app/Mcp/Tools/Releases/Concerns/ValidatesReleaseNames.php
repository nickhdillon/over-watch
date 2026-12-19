<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Releases\Concerns;

use App\Models\Project;
use App\Models\Release;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait ValidatesReleaseNames
{
    /**
     * Release slugs are unique per project, so names that slug the same collide.
     */
    protected function ensureUniqueReleaseName(Project $project, string $name, ?Release $ignore = null): void
    {
        $taken = $project->releases()
            ->where('slug', Str::slug($name))
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->id))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'name' => "{$project->key} already has a release with a name like that.",
            ]);
        }
    }
}
