<?php

declare(strict_types=1);

use App\Enums\Color;
use App\Enums\Priority;
use App\Enums\Status;
use App\Mcp\Servers\OverwatchServer;
use App\Mcp\Tools\Tickets\CreateTicket;
use App\Mcp\Tools\Tickets\DeleteTicket;
use App\Mcp\Tools\Tickets\GetTicket;
use App\Mcp\Tools\Tickets\ListTickets;
use App\Mcp\Tools\Tickets\UpdateTicket;
use App\Models\Release;
use App\Models\Ticket;
use App\Models\User;

require_once __DIR__.'/Helpers.php';

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->project = mcpProject($this->user);

    $this->release = Release::factory()->for($this->user)->for($this->project)->create([
        'name' => 'v1.0',
    ]);

    $this->bug = $this->project->tags()->create(['name' => 'Bug', 'color' => Color::RED]);
    $this->feature = $this->project->tags()->create(['name' => 'Feature', 'color' => Color::BLUE]);

    $this->ticket = Ticket::factory()->for($this->project)->for($this->user, 'assignee')->create([
        'name' => 'Fix login',
        'slug' => 'fix-login',
        'sequence' => 1,
        'status' => Status::OPEN,
        'priority' => Priority::MEDIUM,
        'position' => 1,
    ]);
});

it('creates a ticket with the next key, tags and release', function () {
    OverwatchServer::actingAs($this->user)
        ->tool(CreateTicket::class, [
            'project' => 'PFI',
            'name' => 'Add CSV export',
            'priority' => 'high',
            'release' => 'v1.0',
            'tags' => ['feature', 'Bug'],
        ])
        ->assertOk()
        ->assertSee('Created PFI-2');

    $ticket = Ticket::query()->where('sequence', 2)->firstOrFail();

    expect($ticket)
        ->status->toBe(Status::OPEN)
        ->priority->toBe(Priority::HIGH)
        ->release_id->toBe($this->release->id)
        ->user_id->toBe($this->user->id)
        ->position->toBe(2)
        ->and($ticket->tags->pluck('name')->sort()->values()->all())->toBe(['Bug', 'Feature']);
});

it('rejects unknown tags instead of silently dropping them', function () {
    OverwatchServer::actingAs($this->user)
        ->tool(CreateTicket::class, ['project' => 'PFI', 'name' => 'Something', 'tags' => ['Nope']])
        ->assertHasErrors(['Unknown tag(s) in PFI: Nope']);

    expect(Ticket::query()->count())->toBe(1);
});

it('allows two tickets with the same name in a project', function () {
    OverwatchServer::actingAs($this->user)
        ->tool(CreateTicket::class, ['project' => 'PFI', 'name' => 'Fix login'])
        ->assertOk()
        ->assertSee('Created PFI-2');

    expect(Ticket::query()->where('name', 'Fix login')->count())->toBe(2);
});

it('links to a ticket by its key', function () {
    OverwatchServer::actingAs($this->user)
        ->tool(GetTicket::class, ['ticket' => 'PFI-1'])
        ->assertSee(route('project.tickets', ['project' => $this->project, 'ticket' => 'PFI-1']));
});

it('lists tickets from open to done', function () {
    foreach ([2 => Status::DONE, 3 => Status::IN_REVIEW, 4 => Status::IN_PROGRESS] as $sequence => $status) {
        Ticket::factory()->for($this->project)->for($this->user, 'assignee')->create([
            'sequence' => $sequence,
            'status' => $status,
            'position' => 1,
        ]);
    }

    foreach (['PFI-1', 'PFI-4', 'PFI-3', 'PFI-2'] as $offset => $key) {
        OverwatchServer::actingAs($this->user)
            ->tool(ListTickets::class, ['project' => 'PFI', 'limit' => 1, 'offset' => $offset])
            ->assertSee("\"key\":\"{$key}\"");
    }
});

it('gets a ticket by key', function () {
    OverwatchServer::actingAs($this->user)
        ->tool(GetTicket::class, ['ticket' => 'pfi-1'])
        ->assertOk()
        ->assertSee(['"key":"PFI-1"', 'Fix login']);
});

it('does not expose tickets from other users\' projects', function () {
    $stranger = User::factory()->create();

    OverwatchServer::actingAs($stranger)
        ->tool(GetTicket::class, ['ticket' => 'PFI-1'])
        ->assertHasErrors(['Not found']);
});

it('filters tickets by status and tag', function () {
    Ticket::factory()->for($this->project)->for($this->user, 'assignee')->create([
        'name' => 'Ship it',
        'slug' => 'ship-it',
        'sequence' => 2,
        'status' => Status::DONE,
        'position' => 1,
    ]);

    $this->ticket->tags()->attach($this->bug);

    OverwatchServer::actingAs($this->user)
        ->tool(ListTickets::class, ['status' => ['open']])
        ->assertSee('PFI-1')
        ->assertDontSee('PFI-2');

    OverwatchServer::actingAs($this->user)
        ->tool(ListTickets::class, ['project' => 'PFI', 'tag' => 'bug'])
        ->assertSee(['"total":1', 'PFI-1']);
});

it('moves a ticket to done and stamps completed_at', function () {
    $this->freezeSecond();

    OverwatchServer::actingAs($this->user)
        ->tool(UpdateTicket::class, ['ticket' => 'PFI-1', 'status' => 'done'])
        ->assertOk()
        ->assertSee('"completed_at":"'.now()->toIso8601String().'"');

    expect($this->ticket->refresh())
        ->status->toBe(Status::DONE)
        ->completed_at->not->toBeNull();

    OverwatchServer::actingAs($this->user)
        ->tool(UpdateTicket::class, ['ticket' => 'PFI-1', 'status' => 'in_progress']);

    expect($this->ticket->refresh()->completed_at)->toBeNull();
});

it('changes priority, release and tags, and can clear the release', function () {
    $this->ticket->tags()->attach($this->bug);

    OverwatchServer::actingAs($this->user)
        ->tool(UpdateTicket::class, [
            'ticket' => 'PFI-1',
            'priority' => 'low',
            'release' => 'v1-0',
            'add_tags' => ['Feature'],
            'remove_tags' => ['Bug'],
        ])
        ->assertOk();

    $this->ticket->refresh();

    expect($this->ticket->priority)->toBe(Priority::LOW)
        ->and($this->ticket->release_id)->toBe($this->release->id)
        ->and($this->ticket->tags->pluck('name')->all())->toBe(['Feature']);

    OverwatchServer::actingAs($this->user)
        ->tool(UpdateTicket::class, ['ticket' => 'PFI-1', 'release' => null])
        ->assertOk();

    expect($this->ticket->refresh()->release_id)->toBeNull();
});

it('deletes a ticket', function () {
    OverwatchServer::actingAs($this->user)
        ->tool(DeleteTicket::class, ['ticket' => 'PFI-1'])
        ->assertOk()
        ->assertSee('Deleted PFI-1');

    expect(Ticket::query()->count())->toBe(0);
});
