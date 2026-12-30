<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\Project;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

trait ValidatesProjectIdentity
{
    /**
     * Project names, slugs and keys are unique per owner.
     */
    protected function projectIdentityRules(int $owner_id, ?Project $project = null): array
    {
        return [
            'name' => [
                'string',
                'required',
                function (string $attribute, string $value, Closure $fail) use ($owner_id, $project): void {
                    $is_taken = Project::query()
                        ->where('owner_id', $owner_id)
                        ->where('slug', Str::slug($value))
                        ->whereKeyNot($project?->id)
                        ->exists();

                    if ($is_taken) {
                        $fail('A project with this name already exists.');
                    }
                },
            ],
            'key' => [
                'required',
                'string',
                'min:3',
                'max:4',
                'alpha_num',
                'uppercase',
                Rule::unique('projects', 'key')
                    ->where('owner_id', $owner_id)
                    ->ignore($project),
            ],
        ];
    }
}
