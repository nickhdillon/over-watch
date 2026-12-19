<?php

declare(strict_types=1);

use App\Enums\ProjectRole;
use App\Models\Project;
use App\Models\User;

/**
 * A project owned by $owner, with the owner attached like the app does.
 *
 * @param  array<string, mixed>  $attributes
 */
function mcpProject(User $owner, array $attributes = []): Project
{
    $project = Project::factory()->create([
        'owner_id' => $owner->id,
        'name' => 'Pure Finance',
        'key' => 'PFI',
        ...$attributes,
    ]);

    $project->users()->attach($owner->id, ['role' => ProjectRole::OWNER->value]);

    return $project;
}
