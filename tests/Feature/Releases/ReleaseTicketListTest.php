<?php

declare(strict_types=1);

use App\Enums\Priority;
use App\Enums\ProjectRole;
use App\Enums\Status;
use App\Livewire\ReleaseTicketList;
use App\Models\Project;
use App\Models\Release;
use App\Models\Tag;
use App\Models\Ticket;
use App\Models\User;
use function Pest\Livewire\livewire;

beforeEach(function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $project = Project::factory()->create([
        'owner_id' => $user->id,
        'name' => 'Pure Finance',
    ]);

    $project->users()->attach($user->id, ['role' => ProjectRole::OWNER->value]);

    Release::factory()
        ->for($user)
        ->for($project)
        ->has(
            Ticket::factory(2)
                ->for($project)
                ->for($user, 'assignee')
                ->sequence(
                    [
                        'name' => 'Test ticket',
                        'slug' => 'test-ticket',
                        'sequence' => 1,
                        'status' => Status::OPEN,
                        'position' => 1,
                    ],
                    [
                        'name' => 'Test ticket 2',
                        'slug' => 'test-ticket-2',
                        'sequence' => 2,
                        'status' => Status::OPEN,
                        'position' => 2,
                    ]
                )
        )
        ->create();
});

it('loads board tickets', function () {
    $component = livewire(ReleaseTicketList::class, ['release' => Release::first(), 'view' => 'board']);

    expect($component->instance()->boardTickets())->toHaveCount(2);
});

it('sorts board ticket tags alphabetically regardless of case', function () {
    $ticket = Ticket::first();

    $tags = Tag::factory(3)
        ->for(Project::first())
        ->sequence(['name' => 'Urgent'], ['name' => 'frontend'], ['name' => 'Backend'])
        ->create();

    $ticket->tags()->attach($tags);

    $component = livewire(ReleaseTicketList::class, ['release' => Release::first(), 'view' => 'board']);

    expect($component->instance()->boardTickets()->find($ticket)->tags->pluck('name')->all())
        ->toBe(['Backend', 'frontend', 'Urgent'])
        ->and($component->instance()->ticketFilterTags()->pluck('name')->all())
        ->toBe(['Backend', 'frontend', 'Urgent']);
});

it('groups board tickets by status', function () {
    $component = livewire(ReleaseTicketList::class, ['release' => Release::first(), 'view' => 'board']);

    $tickets_by_status = $component->instance()->ticketsByStatus();

    expect($tickets_by_status)
        ->toHaveKey(Status::OPEN->value)
        ->and($tickets_by_status->get(Status::OPEN->value))
        ->toHaveCount(2);
});

it('can update ticket order', function () {
    $release = Release::first();

    livewire(ReleaseTicketList::class, ['release' => $release, 'view' => 'board'])
        ->call('updateTicketOrder', [
            [
                'order' => 1,
                'value' => '2',
            ],
            [
                'order' => 2,
                'value' => '1',
            ],
        ])
        ->assertHasNoErrors();
});

it('can update ticket group order', function () {
    $release = Release::first();

    livewire(ReleaseTicketList::class, ['release' => $release, 'view' => 'board'])
        ->call('updateTicketGroupOrder', [
            [
                'order' => 1,
                'value' => Status::OPEN,
                'items' => [
                    [
                        'order' => 1,
                        'value' => '2',
                    ],
                    [
                        'order' => 2,
                        'value' => '1',
                    ],
                ],
            ],
        ])
        ->assertHasNoErrors();
});

it('ignores sorting on tickets outside the release', function () {
    $ticket = Ticket::factory()
        ->for(Project::first())
        ->for(User::first(), 'assignee')
        ->create(['name' => 'Outside ticket', 'sequence' => 3, 'status' => Status::OPEN]);

    livewire(ReleaseTicketList::class, ['release' => Release::first(), 'view' => 'board'])
        ->call('updateTicketOrder', [['value' => $ticket->id, 'order' => 5]])
        ->call('updateTicketGroupOrder', [[
            'value' => Status::DONE->value,
            'items' => [['value' => $ticket->id, 'order' => 5]],
        ]]);

    expect($ticket->fresh())
        ->status->toBe(Status::OPEN)
        ->position->toBe(0);
});

it('updates completion when moving tickets between status groups', function () {
    $release = Release::first();
    $ticket = Ticket::first();

    livewire(ReleaseTicketList::class, ['release' => $release, 'view' => 'board'])
        ->call('updateTicketGroupOrder', [[
            'order' => 1,
            'value' => Status::DONE->value,
            'items' => [[
                'order' => 1,
                'value' => (string) $ticket->id,
            ]],
        ]])
        ->assertHasNoErrors();

    expect($ticket->refresh()->completed_at)->not->toBeNull();

    livewire(ReleaseTicketList::class, ['release' => $release, 'view' => 'board'])
        ->call('updateTicketGroupOrder', [[
            'order' => 1,
            'value' => Status::OPEN->value,
            'items' => [[
                'order' => 1,
                'value' => (string) $ticket->id,
            ]],
        ]])
        ->assertHasNoErrors();

    expect($ticket->refresh()->completed_at)->toBeNull();
});

it('offers other releases and refreshes progress when removing tickets', function () {
    $release = Release::first();
    $other_release = Release::factory()->for($release->project)->for(User::first())->create(['name' => 'Next release']);

    $component = livewire(ReleaseTicketList::class, ['release' => $release, 'view' => 'list']);

    expect($component->instance()->releases()->modelKeys())->toBe([$other_release->id]);

    $component
        ->call('removeTicketsFromRelease', $release->tickets->modelKeys())
        ->assertDispatched('release-ticket-group-updated');

    expect($release->tickets()->count())->toBe(0);
});

it('renders a skeleton while list tickets load', function () {
    livewire(ReleaseTicketList::class, ['release' => Release::first(), 'view' => 'list'])
        ->assertSeeHtml('data-flux-skeleton-group')
        ->assertSeeHtml('data-flux-skeleton-line');
});

it('renders a skeleton while board tickets load', function () {
    livewire(ReleaseTicketList::class, ['release' => Release::first(), 'view' => 'board'])
        ->assertSeeHtml('data-flux-skeleton-group')
        ->assertSeeHtml('data-flux-skeleton-line');
});

it('resets pagination when the search is updated', function () {
    livewire(ReleaseTicketList::class, ['release' => Release::first(), 'view' => 'list'])
        ->call('setPage', 2)
        ->assertSet('paginators.page', 2)
        ->set('search', 'Test ticket')
        ->assertSet('paginators.page', 1);
});

it('sorts release tickets by name, priority, and status in both directions', function (string $sort, string $direction, array $expected_names) {
    $tickets = Ticket::query()->orderBy('position')->get();
    $tickets[0]->update([
        'name' => 'Zulu',
        'priority' => Priority::MEDIUM,
        'status' => Status::OPEN,
    ]);
    $tickets[1]->update([
        'name' => 'Alpha',
        'priority' => Priority::HIGH,
        'status' => Status::DONE,
    ]);

    $component = livewire(ReleaseTicketList::class, [
        'release' => Release::first(),
        'view' => 'list',
    ])
        ->set('sort', $sort)
        ->set('sort_direction', $direction);

    expect($component->instance()->tickets()->pluck('name')->all())->toBe($expected_names);
})->with([
    'name A-Z' => ['name', 'asc', ['Alpha', 'Zulu']],
    'name Z-A' => ['name', 'desc', ['Zulu', 'Alpha']],
    'priority A-Z' => ['priority', 'asc', ['Alpha', 'Zulu']],
    'priority Z-A' => ['priority', 'desc', ['Zulu', 'Alpha']],
    'status A-Z' => ['status', 'asc', ['Alpha', 'Zulu']],
    'status Z-A' => ['status', 'desc', ['Zulu', 'Alpha']],
]);

it('resets release ticket sorting to position ascending', function () {
    livewire(ReleaseTicketList::class, [
        'release' => Release::first(),
        'view' => 'list',
    ])
        ->assertDontSeeHtml('wire:click="resetTicketSort"')
        ->set('sort', 'name')
        ->set('sort_direction', 'desc')
        ->assertSeeText('Name · Z–A')
        ->assertSeeHtml('wire:click="resetTicketSort"')
        ->call('resetTicketSort')
        ->assertSet('sort', 'position')
        ->assertSet('sort_direction', 'asc')
        ->assertDontSeeHtml('wire:click="resetTicketSort"');
});

it('applies filters to release tickets', function () {
    $tickets = Ticket::query()->orderBy('position')->get();
    $tickets[1]->update(['status' => Status::DONE]);

    $component = livewire(ReleaseTicketList::class, [
        'release' => Release::first(),
        'view' => 'board',
    ])
        ->set('draft_filters', [Status::DONE->value])
        ->assertSet('filters', [])
        ->call('applyFilters')
        ->assertSet('filters', [Status::DONE->value]);

    expect($component->instance()->boardTickets())
        ->toHaveCount(1)
        ->first()->id->toBe($tickets[1]->id);
});

test('component can render', function () {
    $release = Release::first();

    livewire(ReleaseTicketList::class, ['release' => $release, 'view' => 'board'])
        ->assertSee('New ticket')
        ->assertHasNoErrors();
});

it('does not offer project or release filters inside a release', function () {
    $component = livewire(ReleaseTicketList::class, [
        'release' => Release::first(),
        'view' => 'list',
    ])->instance();

    expect($component->showProjectTicketFilter())->toBeFalse()
        ->and($component->showReleaseTicketFilter())->toBeFalse();
});
