<?php

declare(strict_types=1);

use App\Models\User;
use App\Enums\Priority;
use App\Models\Project;
use App\Models\Ticket;
use App\Livewire\PrioritySwitcher;
use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('can update model priority', function () {
    $project = Project::factory()->create(['priority' => Priority::LOW]);

    livewire(PrioritySwitcher::class, ['model' => $project])
        ->set('priority', Priority::HIGH)
        ->assertHasNoErrors();

    expect($project->fresh()->priority)->toBe(Priority::HIGH);
});

it('syncs its priority when its ticket is saved elsewhere', function () {
    $ticket = Ticket::factory()
        ->for(Project::factory())
        ->for(User::first(), 'assignee')
        ->create(['priority' => Priority::LOW]);

    $component = livewire(PrioritySwitcher::class, ['model' => $ticket]);

    Ticket::find($ticket->id)->update(['priority' => Priority::HIGH]);

    $component
        ->dispatch("ticket-saved.{$ticket->id}")
        ->assertSet('priority', Priority::HIGH);
});

test('component can render', function () {
    livewire(PrioritySwitcher::class, ['model' => Project::factory()->create()])
        ->assertHasNoErrors();
});
