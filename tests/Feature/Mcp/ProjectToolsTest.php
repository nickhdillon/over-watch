<?php

declare(strict_types=1);

use App\Enums\ProjectRole;
use App\Mcp\Servers\OverwatchServer;
use App\Mcp\Tools\Projects\CreateProject;
use App\Mcp\Tools\Projects\DeleteProject;
use App\Mcp\Tools\Projects\GetProject;
use App\Mcp\Tools\Projects\ListProjects;
use App\Mcp\Tools\Projects\UpdateProject;
use App\Models\Project;
use App\Models\User;

require_once __DIR__.'/Helpers.php';

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->project = mcpProject($this->user);
});

it('requires an authenticated user', function () {
    OverwatchServer::tool(ListProjects::class)
        ->assertHasErrors(['signed in']);
});

it('lists only projects the user can access', function () {
    $stranger = User::factory()->create();
    mcpProject($stranger, ['name' => 'Secret', 'key' => 'SEC']);

    OverwatchServer::actingAs($this->user)
        ->tool(ListProjects::class)
        ->assertOk()
        ->assertSee('Pure Finance')
        ->assertDontSee('Secret');
});

it('includes projects the user is a member of', function () {
    $owner = User::factory()->create();
    $shared = mcpProject($owner, ['name' => 'Shared App', 'key' => 'SHA']);
    $shared->users()->attach($this->user->id, ['role' => ProjectRole::MEMBER->value]);

    OverwatchServer::actingAs($this->user)
        ->tool(ListProjects::class)
        ->assertSee(['Pure Finance', 'Shared App']);
});

it('gets a project by key', function () {
    OverwatchServer::actingAs($this->user)
        ->tool(GetProject::class, ['project' => 'pfi'])
        ->assertOk()
        ->assertSee(['"key":"PFI"', 'tickets_by_status']);
});

it('hides projects the user cannot access', function () {
    $stranger = User::factory()->create();
    mcpProject($stranger, ['name' => 'Secret', 'key' => 'SEC']);

    OverwatchServer::actingAs($this->user)
        ->tool(GetProject::class, ['project' => 'SEC'])
        ->assertHasErrors(['Not found']);
});

it('creates a project and attaches the owner', function () {
    OverwatchServer::actingAs($this->user)
        ->tool(CreateProject::class, ['name' => 'Overwatch', 'key' => 'ow1'])
        ->assertOk()
        ->assertSee('Created project Overwatch (OW1)');

    $project = Project::query()->where('key', 'OW1')->firstOrFail();

    expect($project->owner_id)->toBe($this->user->id)
        ->and($project->slug)->toBe('overwatch')
        ->and($project->users()->whereKey($this->user->id)->value('role'))->toBe(ProjectRole::OWNER->value);
});

it('rejects a duplicate project key', function () {
    OverwatchServer::actingAs($this->user)
        ->tool(CreateProject::class, ['name' => 'Another', 'key' => 'PFI'])
        ->assertHasErrors();
});

it('updates only the fields sent', function () {
    OverwatchServer::actingAs($this->user)
        ->tool(UpdateProject::class, ['project' => 'PFI', 'description' => 'New description'])
        ->assertOk();

    expect($this->project->refresh())
        ->description->toBe('New description')
        ->name->toBe('Pure Finance');
});

it('only lets the owner delete a project, and needs the key to confirm', function () {
    $member = User::factory()->create();
    $this->project->users()->attach($member->id, ['role' => ProjectRole::MEMBER->value]);

    OverwatchServer::actingAs($member)
        ->tool(DeleteProject::class, ['project' => 'PFI', 'confirm_key' => 'PFI'])
        ->assertHasErrors();

    OverwatchServer::actingAs($this->user)
        ->tool(DeleteProject::class, ['project' => 'PFI', 'confirm_key' => 'NOPE'])
        ->assertHasErrors(['confirm_key']);

    expect(Project::query()->whereKey($this->project->id)->exists())->toBeTrue();

    OverwatchServer::actingAs($this->user)
        ->tool(DeleteProject::class, ['project' => 'PFI', 'confirm_key' => 'PFI'])
        ->assertOk();

    expect(Project::query()->whereKey($this->project->id)->exists())->toBeFalse();
});
