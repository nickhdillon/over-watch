<?php

declare(strict_types=1);

use App\Models\User;
use App\Enums\Status;
use App\Enums\ProjectRole;
use App\Models\Project;
use App\Models\Release;
use App\Models\Ticket;
use App\Livewire\StatusSwitcher;
use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('can update model priority', function () {
    $release = Release::factory()
        ->for(Project::factory()->create())
        ->create(['status' => Status::OPEN]);

    livewire(StatusSwitcher::class, ['model' => $release])
        ->set('status', Status::IN_PROGRESS)
        ->assertHasNoErrors()
        ->assertNoRedirect()
        ->assertNotDispatched('ticket-status-updated');

    expect($release->fresh()->status)->toBe(Status::IN_PROGRESS);
});

it('updates a ticket status without redirecting', function () {
    $project = Project::factory()->create(['owner_id' => auth()->id()]);
    $project->users()->attach(auth()->id(), ['role' => ProjectRole::OWNER->value]);

    $ticket = Ticket::factory()
        ->for($project)
        ->for(auth()->user(), 'assignee')
        ->create(['status' => Status::OPEN, 'due_date' => null]);

    livewire(StatusSwitcher::class, ['model' => $ticket])
        ->set('status', Status::DONE)
        ->assertHasNoErrors()
        ->assertNoRedirect()
        ->assertDispatched('ticket-status-updated', has_due_date: false);

    expect($ticket->fresh())
        ->status->toBe(Status::DONE)
        ->completed_at->not->toBeNull();
});

test('component can render', function () {
    livewire(StatusSwitcher::class, ['model' => Release::factory()->create()])
        ->assertHasNoErrors();
});
