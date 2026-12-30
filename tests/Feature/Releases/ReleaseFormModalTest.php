<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\Project;
use App\Models\Release;
use App\Enums\ProjectRole;
use App\Livewire\ReleaseFormModal;
use function Pest\Livewire\livewire;

beforeEach(function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $project = Project::factory()->create([
        'owner_id' => $user->id,
        'name' => 'Pure Finance',
    ]);

    $project->users()->attach($user->id, ['role' => ProjectRole::OWNER->value]);
});

it('can create a release', function () {
    livewire(ReleaseFormModal::class, ['project' => Project::first()])
        ->set('name', 'v1.0')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirectToRoute('project.release.view', [Project::first(), Release::first()]);
});

it('can create a release after the form was closed', function () {
    livewire(ReleaseFormModal::class, ['project' => Project::first()])
        ->call('resetForm')
        ->set('name', 'Launch')
        ->call('save')
        ->assertHasNoErrors();

    expect(Project::first()->releases()->count())->toBe(1);
});

it('asks for a project when none is chosen', function () {
    livewire(ReleaseFormModal::class)
        ->set('name', 'Launch')
        ->call('save')
        ->assertHasErrors('project_id');
});

it('does not reuse a release name in the same project', function () {
    $project = Project::first();
    Release::factory()->for(auth()->user())->for($project)->create(['name' => 'Launch']);

    livewire(ReleaseFormModal::class, ['project' => $project])
        ->set('name', 'Launch')
        ->call('save')
        ->assertHasErrors('name');

    expect($project->releases()->count())->toBe(1);
});

it('allows similar release names and gives each its own url', function (array $names, array $slugs) {
    $project = Project::first();

    foreach ($names as $name) {
        livewire(ReleaseFormModal::class, ['project' => $project])
            ->set('name', $name)
            ->call('save')
            ->assertHasNoErrors();
    }

    $releases = $project->releases()->orderBy('id')->get();

    expect($releases->pluck('slug')->all())->toBe($slugs);

    foreach ($releases as $release) {
        $response = $this->get(route('project.release.view', [$project, $release]))->assertOk();

        expect($response->baseRequest->route('release')->id)->toBe($release->id);
    }
})->with([
    'versions' => [['v1.10', 'v11.0'], ['v1-10', 'v11-0']],
    'punctuation' => [['Launch', 'Launch!'], ['launch', 'launch-2']],
    'no letters' => [['!!!', '???'], ['release', 'release-2']],
]);

it('allows the same release name in another project', function () {
    $other_project = Project::factory()->for(auth()->user(), 'owner')->create(['name' => 'Other', 'key' => 'OTH']);
    Release::factory()->for(auth()->user())->for($other_project)->create(['name' => 'Launch']);

    livewire(ReleaseFormModal::class, ['project' => Project::first()])
        ->set('name', 'Launch')
        ->call('save')
        ->assertHasNoErrors();

    expect(Release::where('name', 'Launch')->count())->toBe(2);
});

it('can reset the form', function () {
    livewire(ReleaseFormModal::class, ['project' => Project::first()])
        ->set('name', 'v3.0')
        ->call('resetForm')
        ->assertHasNoErrors();
});

test('component can render', function () {
    livewire(ReleaseFormModal::class, ['project' => Project::first()])
        ->assertSet('project_id', 1)
        ->assertHasNoErrors();
});
