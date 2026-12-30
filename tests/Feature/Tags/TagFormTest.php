<?php

declare(strict_types=1);

use App\Models\Tag;
use App\Enums\Color;
use App\Models\User;
use App\Models\Project;
use App\Livewire\TagForm;
use App\Enums\ProjectRole;
use function Pest\Livewire\livewire;

beforeEach(function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $project = Project::factory()->create([
        'owner_id' => $user->id,
        'name' => 'Pure Finance',
    ]);

    $project->users()->attach($user->id, ['role' => ProjectRole::OWNER->value]);

    Tag::factory()->for($project)->create();
});

it('can create a tag', function () {
    livewire(TagForm::class, ['project' => Project::first()])
        ->set('name', 'Backend')
        ->set('color', Color::INDIGO)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirectToRoute('project.tags', Project::first());
});

it('can update a tag', function () {
    livewire(TagForm::class, ['project' => Project::first()])
        ->call('loadTag', Tag::first()->id)
        ->set('name', 'Feature')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirectToRoute('project.tags', Project::first());
});

it('can create a tag after the form was closed', function () {
    livewire(TagForm::class, ['project' => Project::first()])
        ->call('resetForm')
        ->set('name', 'Backend')
        ->set('color', Color::INDIGO)
        ->call('save')
        ->assertHasNoErrors();

    expect(Project::first()->tags()->where('name', 'Backend')->exists())->toBeTrue();
});

it('does not reuse a tag name in the same project', function () {
    $project = Project::first();
    $tag = $project->tags()->create(['name' => 'Backend', 'color' => Color::INDIGO]);
    $other_tag = $project->tags()->create(['name' => 'Frontend', 'color' => Color::INDIGO]);

    livewire(TagForm::class, ['project' => $project])
        ->set('name', 'Backend')
        ->set('color', Color::INDIGO)
        ->call('save')
        ->assertHasErrors('name');

    livewire(TagForm::class, ['project' => $project])
        ->call('loadTag', $other_tag->id)
        ->set('name', 'Backend')
        ->call('save')
        ->assertHasErrors('name');

    livewire(TagForm::class, ['project' => $project])
        ->call('loadTag', $tag->id)
        ->call('save')
        ->assertHasNoErrors();
});

it('allows the same tag name in another project', function () {
    $other_project = Project::factory()->for(auth()->user(), 'owner')->create(['name' => 'Other', 'key' => 'OTH']);
    $other_project->tags()->create(['name' => 'Backend', 'color' => Color::INDIGO]);

    livewire(TagForm::class, ['project' => Project::first()])
        ->set('name', 'Backend')
        ->set('color', Color::INDIGO)
        ->call('save')
        ->assertHasNoErrors();
});

it('can reset the form', function () {
    livewire(TagForm::class, ['project' => Project::first()])
        ->set('name', 'v3.0')
        ->call('resetForm')
        ->assertHasNoErrors();
});

test('component can render', function () {
    livewire(TagForm::class, ['project' => Project::first()])
        ->assertSet('project_id', 1)
        ->assertHasNoErrors();
});
