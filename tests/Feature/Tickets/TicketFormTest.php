<?php

declare(strict_types=1);

use App\Models\Tag;
use App\Models\User;
use App\Enums\Status;
use App\Models\Ticket;
use App\Models\Project;
use App\Models\Release;
use App\Enums\ProjectRole;
use App\Livewire\Dashboard;
use App\Livewire\ProjectView;
use App\Livewire\ReleaseTicketList;
use App\Livewire\TicketForm;
use App\Livewire\TicketList;
use Livewire\Livewire;
use function Pest\Livewire\livewire;

beforeEach(function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $project = Project::factory()->create([
        'owner_id' => $user->id,
        'name' => 'Pure Finance',
    ]);

    $project->users()->attach($user->id, ['role' => ProjectRole::OWNER->value]);

    Release::factory()->for($user)->for($project)->create();

    Ticket::factory(2)
        ->for($project)
        ->for($user, 'assignee')
        ->sequence(
            [
                'name' => 'Test ticket',
                'slug' => 'test-ticket',
                'sequence' => 1,
                'status' => Status::OPEN,
                'position' => 1
            ],
            [
                'name' => 'Test ticket 2',
                'slug' => 'test-ticket-2',
                'sequence' => 2,
                'status' => Status::OPEN,
                'position' => 2
            ]
        )
        ->create();

    Tag::factory()->for($project)->create();
});

it('can create a ticket', function () {
    $project = Project::first();

    livewire(TicketForm::class, ['project' => $project])
        ->set('project_id', 1)
        ->set('name', 'Finish MVP')
        ->call('save')
        ->assertHasNoErrors()
        ->assertNoRedirect()
        ->assertDispatched('ticket-saved')
        ->assertDispatched('modal-close')
        ->assertDispatched('toast-show', slots: ['text' => "{$project->key}-3 created."]);
});

it('adds new tickets to the current release', function () {
    $release = Release::first();

    livewire(TicketForm::class, ['project' => $release->project, 'release' => $release])
        ->set('name', 'First release ticket')
        ->call('save')
        ->call('resetForm')
        ->set('name', 'Second release ticket')
        ->call('save')
        ->assertHasNoErrors();

    expect($release->tickets()->pluck('name')->all())
        ->toBe(['First release ticket', 'Second release ticket']);
});

it('does not carry a release over to the next ticket', function () {
    $release = Release::first();

    livewire(TicketForm::class, ['project' => $release->project])
        ->set('release_id', $release->id)
        ->call('resetForm')
        ->assertSet('release_id', null);
});

it('allows tickets in a project to share a name', function () {
    $project = Project::first();

    livewire(TicketForm::class, ['project' => $project])
        ->set('name', 'Test ticket')
        ->call('save')
        ->assertHasNoErrors();

    expect($project->tickets()->where('name', 'Test ticket')->count())->toBe(2);
});

it('can update a ticket', function () {
    $project = Project::first();

    livewire(TicketForm::class, ['project' => $project])
        ->call('loadTicket', Ticket::first()->id)
        ->set('name', 'Test ticket updated')
        ->set('tags', [Tag::first()->name])
        ->call('save')
        ->assertHasNoErrors()
        ->assertNoRedirect()
        ->assertDispatched('ticket-saved')
        ->assertDispatched('ticket-saved.'.Ticket::first()->id)
        ->assertDispatched('toast-show', slots: ['text' => "{$project->key}-1 updated."]);
});

it('can update a ticket attached to a release', function () {
    $project = Project::first();

    $release = Release::first();
    
    livewire(TicketForm::class, ['project' => $project, 'release' => $release])
        ->call('loadTicket', Ticket::first()->id)
        ->set('name', 'Test ticket updated')
        ->set('tags', [Tag::first()->name])
        ->call('save')
        ->assertHasNoErrors()
        ->assertNoRedirect()
        ->assertDispatched('ticket-saved');
});

it('sorts project tags alphabetically regardless of case', function () {
    $project = Project::factory()->create([
        'owner_id' => auth()->id(),
        'name' => 'Other Project',
        'key' => 'OTHER',
    ]);
    $project->users()->attach(auth()->id(), ['role' => ProjectRole::OWNER->value]);

    Tag::factory(3)
        ->for($project)
        ->sequence(['name' => 'Urgent'], ['name' => 'frontend'], ['name' => 'Backend'])
        ->create();

    $component = livewire(TicketForm::class, ['project' => $project]);

    expect(array_column($component->get('project_tags'), 'name'))
        ->toBe(['Backend', 'frontend', 'Urgent']);
});

it('syncs selected tags to the ticket on save', function () {
    $project = Project::first();
    $ticket = Ticket::first();
    $tags = Tag::factory(2)
        ->for($project)
        ->sequence(
            ['name' => 'Feature'],
            ['name' => 'Improvement'],
        )
        ->create();

    livewire(TicketForm::class, ['project' => $project])
        ->call('loadTicket', $ticket->id)
        ->set('tags', [$tags[1]->name, $tags[0]->name, $tags[0]->name, ''])
        ->call('save')
        ->assertHasNoErrors();

    expect($ticket->fresh()->tags->pluck('id')->sort()->values()->all())
        ->toBe($tags->pluck('id')->sort()->values()->all());
});

it('removes deselected tags from the ticket on save', function () {
    $project = Project::first();
    $ticket = Ticket::first();
    $tag = Tag::first();

    $ticket->tags()->attach($tag);

    livewire(TicketForm::class, ['project' => $project])
        ->call('loadTicket', $ticket->id)
        ->assertSet('tags', [$tag->name])
        ->set('tags', [])
        ->call('save')
        ->assertHasNoErrors();

    expect($ticket->fresh()->tags)->toBeEmpty();
});

it('ignores tags that do not belong to the project', function () {
    $project = Project::first();
    $ticket = Ticket::first();
    $other_project = Project::factory()->create([
        'name' => 'Alpha Project',
        'key' => 'ALPHA',
    ]);

    $other_tag = Tag::factory()
        ->for($other_project)
        ->create(['name' => 'Design']);

    livewire(TicketForm::class, ['project' => $project])
        ->call('loadTicket', $ticket->id)
        ->set('tags', [$other_tag->name])
        ->call('save')
        ->assertHasNoErrors();

    expect($ticket->fresh()->tags)->toBeEmpty();
});

it('can reset the form', function () {
    livewire(TicketForm::class)
        ->call('resetForm')
        ->assertSet('project_id', null)
        ->assertHasNoErrors();
});

it('can reset the form with project', function () {
    livewire(TicketForm::class, ['project' => Project::first()])
        ->call('resetForm')
        ->assertSet('name', '')
        ->assertHasNoErrors();
});

it('can delete a ticket', function () {
    $ticket = Ticket::first();

    livewire(TicketForm::class)
        ->call('loadTicket', $ticket->id)
        ->call('delete')
        ->assertHasNoErrors()
        ->assertNoRedirect()
        ->assertDispatched('ticket-deleted', ticket_id: $ticket->id)
        ->assertDispatched('modal-close')
        ->assertDispatched('toast-show', slots: ['text' => "{$ticket->issue_key} deleted."])
        ->call('resetForm')
        ->assertSet('ticket', null)
        ->assertHasNoErrors();

    $this->assertDatabaseCount('tickets', 1);
});

it('puts the ticket in the url while the form is open', function () {
    $ticket = Ticket::first();

    livewire(TicketForm::class)
        ->assertSet('ticket_key', '')
        ->assertDontSee('Copy link')
        ->call('loadTicket', $ticket->id)
        ->assertSet('ticket_key', $ticket->issue_key)
        ->assertSee('Copy link')
        ->call('resetForm')
        ->assertSet('ticket_key', '');
});

it('opens the ticket from the url', function () {
    $ticket = Ticket::first();

    Livewire::withQueryParams(['ticket' => $ticket->issue_key])
        ->test(TicketForm::class)
        ->assertSet('ticket.id', $ticket->id)
        ->assertSet('name', $ticket->name)
        ->assertSet('show_ticket_form', true);
});

it('ignores a ticket in the url that cannot be opened', function (string $ticket_key) {
    $other_project = Project::factory()->for(User::factory(), 'owner')->create(['key' => 'OTH']);
    Ticket::factory()->for($other_project)->create(['sequence' => 1]);

    Livewire::withQueryParams(['ticket' => $ticket_key])
        ->test(TicketForm::class)
        ->assertOk()
        ->assertSet('ticket', null)
        ->assertSet('ticket_key', '')
        ->assertSet('show_ticket_form', false);
})->with(['missing' => 'PFI-999', 'malformed' => 'PFI', 'inaccessible' => 'OTH-1']);

it('opens the ticket of the current project when another project uses the same key', function () {
    $other_project = Project::factory()->for(User::factory(), 'owner')->create(['name' => 'Other project']);
    $other_project->users()->attach(auth()->id(), ['role' => ProjectRole::MEMBER->value]);
    $other_ticket = Ticket::factory()->for($other_project)->create(['sequence' => 1]);

    expect($other_ticket->issue_key)->toBe(Ticket::first()->issue_key);

    Livewire::withQueryParams(['ticket' => $other_ticket->issue_key])
        ->test(TicketForm::class, ['project' => $other_project])
        ->assertSet('ticket.id', $other_ticket->id);
});

test('ticket links open the ticket on its project', function () {
    $ticket = Ticket::first();
    $url = url("/projects/pure-finance/tickets?ticket={$ticket->issue_key}");

    livewire(TicketForm::class)
        ->call('loadTicket', $ticket->id)
        ->assertSeeHtml('data-url="'.$url.'"');

    $this->get($url)->assertOk()->assertSee('Edit Ticket');

    $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
});

test('component can render', function () {
    livewire(TicketForm::class)
        ->assertHasNoErrors();
});

it('keeps the same form mounted when the page around it refreshes', function (string $page, Closure $parameters) {
    [$first, $second] = Ticket::all();

    $first->update(['release_id' => Release::first()->id]);
    $first->trackRecentView();

    $component = livewire($page, $parameters());

    $form = $component->snapshot['memo']['children']['ticket-form'];

    $second->update(['release_id' => Release::first()->id]);
    $second->trackRecentView();
    $component->dispatch('ticket-saved');

    $first->delete();
    $component->dispatch('ticket-deleted');

    expect($component->snapshot['memo']['children']['ticket-form'])->toBe($form);
})->with([
    'dashboard' => [Dashboard::class, fn () => []],
    'project' => [ProjectView::class, fn () => ['project' => Project::first()]],
    'ticket list' => [TicketList::class, fn () => ['view' => 'list']],
    'ticket board' => [TicketList::class, fn () => ['view' => 'board']],
    'release list' => [ReleaseTicketList::class, fn () => ['release' => Release::first(), 'view' => 'list']],
    'release board' => [ReleaseTicketList::class, fn () => ['release' => Release::first(), 'view' => 'board']],
]);
