<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\Status;
use App\Livewire\Concerns\ValidatesReleaseName;
use App\Models\Project;
use App\Models\Release;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Component;

class ReleaseFormModal extends Component
{
    use AuthorizesRequests;
    use ValidatesReleaseName;

    public Collection $projects;

    public ?Project $project = null;

    public ?int $project_id = null;

    public string $name = '';

    public ?string $description = null;

    public ?Carbon $start_date = null;

    public ?Carbon $due_date = null;

    public function rules(): array
    {
        return [
            'project_id' => ['int', 'required'],
            'name' => $this->releaseNameRules($this->project_id),
            'description' => ['string', 'nullable'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
        ];
    }

    public function mount(): void
    {
        $this->project_id = $this->project?->id;

        $this->getProjects();
    }

    public function getProjects(): self
    {
        $this->projects = auth()
            ->user()
            ->projects()
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get();

        return $this;
    }

    public function resetForm(): void
    {
        $this->reset([
            'name',
            'description',
            'start_date',
            'due_date',
        ]);

        $this->project_id = $this->project?->id;
    }

    public function save(): void
    {
        $validated = $this->validate();

        $project = Project::query()->findOrFail($this->project_id);
        $this->authorize('create', [Release::class, $project]);

        $release = Release::create([
            ...$validated,
            'user_id' => auth()->id(),
            'project_id' => $this->project_id,
            'status' => Status::OPEN,
        ]);

        $this->redirectRoute('project.release.view', [$this->project ?? $release->project, $release]);
    }

    public function render(): View
    {
        return view('livewire.release-form-modal');
    }
}
