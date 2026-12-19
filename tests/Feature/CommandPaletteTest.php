<?php

declare(strict_types=1);

use App\Enums\Priority;
use App\Enums\Status;
use App\Livewire\CommandPalette;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->actingAs($this->user);

    $this->project = Project::factory()->create(['owner_id' => $this->user->id]);

    $this->ticket = Ticket::factory()
        ->for($this->project)
        ->create([
            'name' => 'Login times out after SSO redirect',
            'sequence' => 29,
            'status' => Status::OPEN,
            'priority' => Priority::MEDIUM,
            'user_id' => null,
        ]);

    $this->palette = new CommandPalette;
});

test('component can render', function () {
    livewire(CommandPalette::class)->assertHasNoErrors();
});

it('lists global commands without a ticket', function () {
    $ids = collect($this->palette->commands())->pluck('id');

    expect($ids)->toContain('nav.tickets', 'appearance.toggle')
        ->not->toContain('ticket.status');
});

it('adds ticket and project commands when a ticket is open', function () {
    $commands = collect($this->palette->commands($this->ticket->id));

    expect($commands->pluck('id'))->toContain('ticket.status', 'ticket.priority', 'ticket.assign', 'project.tickets');

    expect($commands->firstWhere('id', 'ticket.status')['group'])->toBe('This ticket · PFI-29');
});

it('hides ticket commands for a ticket the user cannot see', function () {
    $other = Project::factory()->create(['owner_id' => User::factory()->create()->id]);
    $hidden = Ticket::factory()->for($other)->create();

    $ids = collect($this->palette->commands($hidden->id))->pluck('id');

    expect($ids)->not->toContain('ticket.status');
});

it('changes ticket status', function () {
    $result = $this->palette->run('ticket.status', Status::DONE->value, $this->ticket->id);

    expect($this->ticket->fresh())
        ->status->toBe(Status::DONE)
        ->completed_at->not->toBeNull();

    expect($result)->toMatchArray(['refresh' => true])
        ->and($result['toast']['text'])->toBe('PFI-29 moved to Done');
});

it('marks the current option', function () {
    $options = collect($this->palette->options('ticket.priority', $this->ticket->id));

    expect($options->firstWhere('current', true)['value'])->toBe(Priority::MEDIUM->value);
});

it('rejects an unknown option', function () {
    $this->palette->run('ticket.status', 'shipped', $this->ticket->id);
})->throws(HttpException::class);

it('toggles assigning the ticket to me', function () {
    $this->palette->run('ticket.assign', null, $this->ticket->id);
    expect($this->ticket->fresh()->user_id)->toBe($this->user->id);

    $this->palette->run('ticket.assign', null, $this->ticket->id);
    expect($this->ticket->fresh()->user_id)->toBeNull();
});

it('searches only projects the user can access', function () {
    $other = Project::factory()->create(['owner_id' => User::factory()->create()->id]);
    Ticket::factory()->for($other)->create(['name' => 'Login page redesign']);

    $labels = collect($this->palette->search('login'))->pluck('label');

    expect($labels)->toContain('Login times out after SSO redirect')
        ->not->toContain('Login page redesign');
});

it('finds a ticket by its key', function () {
    $results = collect($this->palette->search('PFI-29', 'tickets'));

    expect($results->first()['action']['ticket'])->toBe($this->ticket->id);
});
