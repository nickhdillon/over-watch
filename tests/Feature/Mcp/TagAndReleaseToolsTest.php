<?php

declare(strict_types=1);

use App\Enums\Color;
use App\Enums\Status;
use App\Mcp\Servers\OverwatchServer;
use App\Mcp\Tools\Releases\CreateRelease;
use App\Mcp\Tools\Releases\DeleteRelease;
use App\Mcp\Tools\Releases\GetRelease;
use App\Mcp\Tools\Releases\ListReleases;
use App\Mcp\Tools\Releases\UpdateRelease;
use App\Mcp\Tools\Tags\CreateTag;
use App\Mcp\Tools\Tags\DeleteTag;
use App\Mcp\Tools\Tags\ListTags;
use App\Mcp\Tools\Tags\UpdateTag;
use App\Models\Release;
use App\Models\Tag;
use App\Models\Ticket;
use App\Models\User;

require_once __DIR__.'/Helpers.php';

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->project = mcpProject($this->user);
});

it('creates, lists, updates and deletes tags', function () {
    OverwatchServer::actingAs($this->user)
        ->tool(CreateTag::class, ['project' => 'PFI', 'name' => 'Bug', 'color' => 'red'])
        ->assertOk();

    OverwatchServer::actingAs($this->user)
        ->tool(CreateTag::class, ['project' => 'PFI', 'name' => 'Bug', 'color' => 'blue'])
        ->assertHasErrors();

    OverwatchServer::actingAs($this->user)
        ->tool(UpdateTag::class, ['project' => 'PFI', 'tag' => 'bug', 'name' => 'Defect', 'color' => 'rose'])
        ->assertOk();

    expect(Tag::query()->sole())
        ->name->toBe('Defect')
        ->color->toBe(Color::ROSE);

    OverwatchServer::actingAs($this->user)
        ->tool(ListTags::class, ['project' => 'PFI'])
        ->assertSee('Defect');

    OverwatchServer::actingAs($this->user)
        ->tool(DeleteTag::class, ['project' => 'PFI', 'tag' => 'Defect'])
        ->assertOk();

    expect(Tag::query()->count())->toBe(0);
});

it('creates a release as open', function () {
    OverwatchServer::actingAs($this->user)
        ->tool(CreateRelease::class, ['project' => 'PFI', 'name' => 'v2.0', 'due_date' => '2027-02-01'])
        ->assertOk();

    expect(Release::query()->sole())
        ->slug->toBe('v2-0')
        ->status->toBe(Status::OPEN)
        ->user_id->toBe($this->user->id);
});

it('only rejects a release name that is already used in the project', function () {
    foreach (['v1.10', 'v11.0'] as $name) {
        OverwatchServer::actingAs($this->user)
            ->tool(CreateRelease::class, ['project' => 'PFI', 'name' => $name])
            ->assertOk();
    }

    OverwatchServer::actingAs($this->user)
        ->tool(CreateRelease::class, ['project' => 'PFI', 'name' => 'v1.10'])
        ->assertHasErrors();

    OverwatchServer::actingAs($this->user)
        ->tool(UpdateRelease::class, ['project' => 'PFI', 'release' => 'v11.0', 'name' => 'v1.10'])
        ->assertHasErrors();

    OverwatchServer::actingAs($this->user)
        ->tool(UpdateRelease::class, ['project' => 'PFI', 'release' => 'v1.10', 'name' => 'v1.10', 'description' => 'Same name'])
        ->assertOk();

    expect(Release::query()->orderBy('id')->pluck('slug')->all())->toBe(['v1-10', 'v11-0']);
});

it('prefers a release\'s name over another release\'s slug', function () {
    $lookalike = Release::factory()->for($this->user)->for($this->project)->create(['name' => 'beta!']);
    $beta = Release::factory()->for($this->user)->for($this->project)->create(['name' => 'beta']);

    expect($lookalike->slug)->toBe('beta')
        ->and($beta->slug)->toBe('beta-2');

    OverwatchServer::actingAs($this->user)
        ->tool(DeleteRelease::class, ['project' => 'PFI', 'release' => 'beta'])
        ->assertOk();

    expect(Release::query()->sole()->id)->toBe($lookalike->id);
});

it('trims names before checking that they are unique', function () {
    $this->project->tags()->create(['name' => 'Bug', 'color' => Color::RED]);

    OverwatchServer::actingAs($this->user)
        ->tool(CreateTag::class, ['project' => 'PFI', 'name' => ' Bug ', 'color' => 'red'])
        ->assertHasErrors(['already been taken']);
});

it('shows release progress and completes a release', function () {
    $this->freezeSecond();

    $release = Release::factory()->for($this->user)->for($this->project)->create([
        'name' => 'Beta', 'slug' => 'beta', 'status' => Status::OPEN,
    ]);

    Ticket::factory()->for($this->project)->for($this->user, 'assignee')->create([
        'release_id' => $release->id, 'name' => 'Done one', 'slug' => 'done-one',
        'sequence' => 1, 'status' => Status::DONE,
    ]);

    OverwatchServer::actingAs($this->user)
        ->tool(GetRelease::class, ['project' => 'PFI', 'release' => 'beta'])
        ->assertSee(['"tickets_count":1', '"completed_tickets_count":1', 'PFI-1']);

    OverwatchServer::actingAs($this->user)
        ->tool(UpdateRelease::class, ['project' => 'PFI', 'release' => 'beta', 'status' => 'done'])
        ->assertOk()
        ->assertSee('"completed_at":"'.now()->toIso8601String().'"');

    expect($release->refresh())
        ->status->toBe(Status::DONE)
        ->completed_at->not->toBeNull();

    OverwatchServer::actingAs($this->user)
        ->tool(ListReleases::class, ['status' => ['done']])
        ->assertSee('Beta');
});

it('keeps tickets when a release is deleted', function () {
    $release = Release::factory()->for($this->user)->for($this->project)->create(['name' => 'Beta', 'slug' => 'beta']);

    $ticket = Ticket::factory()->for($this->project)->for($this->user, 'assignee')->create([
        'release_id' => $release->id, 'sequence' => 1,
    ]);

    OverwatchServer::actingAs($this->user)
        ->tool(DeleteRelease::class, ['project' => 'PFI', 'release' => 'Beta'])
        ->assertOk();

    expect(Release::query()->count())->toBe(0)
        ->and($ticket->refresh()->release_id)->toBeNull();
});

it('blocks tags and releases in other users\' projects', function () {
    $stranger = User::factory()->create();

    OverwatchServer::actingAs($stranger)
        ->tool(CreateTag::class, ['project' => 'PFI', 'name' => 'Spam', 'color' => 'red'])
        ->assertHasErrors(['Not found']);

    OverwatchServer::actingAs($stranger)
        ->tool(CreateRelease::class, ['project' => 'PFI', 'name' => 'Spam'])
        ->assertHasErrors(['Not found']);
});
