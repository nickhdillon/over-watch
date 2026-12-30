<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\Release;
use Illuminate\Validation\Rule;

trait ValidatesReleaseName
{
    /**
     * Release names are unique per project. Names that only look alike are fine, the model gives each its own slug.
     */
    protected function releaseNameRules(?int $project_id, ?Release $release = null): array
    {
        return [
            'string',
            'required',
            Rule::unique('releases', 'name')
                ->where('project_id', $project_id)
                ->ignore($release),
        ];
    }
}
