<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use App\Mcp\Tools\Projects\CreateProject;
use App\Mcp\Tools\Projects\DeleteProject;
use App\Mcp\Tools\Projects\GetProject;
use App\Mcp\Tools\Projects\ListProjects;
use App\Mcp\Tools\Projects\UpdateProject;
use App\Mcp\Tools\Releases\CreateRelease;
use App\Mcp\Tools\Releases\DeleteRelease;
use App\Mcp\Tools\Releases\GetRelease;
use App\Mcp\Tools\Releases\ListReleases;
use App\Mcp\Tools\Releases\UpdateRelease;
use App\Mcp\Tools\Tags\CreateTag;
use App\Mcp\Tools\Tags\DeleteTag;
use App\Mcp\Tools\Tags\ListTags;
use App\Mcp\Tools\Tags\UpdateTag;
use App\Mcp\Tools\Tickets\CreateTicket;
use App\Mcp\Tools\Tickets\DeleteTicket;
use App\Mcp\Tools\Tickets\GetTicket;
use App\Mcp\Tools\Tickets\ListTickets;
use App\Mcp\Tools\Tickets\UpdateTicket;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Overwatch')]
#[Version('1.0.0')]
#[Instructions(<<<'MARKDOWN'
    Overwatch is a project management app. You act as the signed-in user and can only see
    projects they own or belong to.

    - Projects are identified by their short key (e.g. "OW"); slug or id also work.
    - Tickets are identified by their key, the project key plus a number (e.g. "OW-12").
    - Releases are identified within a project by name, slug, or id.
    - Ticket and release statuses: open, in_progress, in_review, done.
      Priorities: high, medium, low.
    - Tags must exist in a project before tickets can use them (list-tags, create-tag).
    - Updates only change the fields you send.
    - Delete tools are permanent. Confirm with the user before using them; for tickets,
      prefer marking them done.
    MARKDOWN)]
class OverwatchServer extends Server
{
    /**
     * The default of 15 would leave tools on a second page, which not every client asks for.
     */
    public int $defaultPaginationLength = 50;

    protected array $tools = [
        ListProjects::class,
        GetProject::class,
        CreateProject::class,
        UpdateProject::class,
        DeleteProject::class,

        ListTickets::class,
        GetTicket::class,
        CreateTicket::class,
        UpdateTicket::class,
        DeleteTicket::class,

        ListTags::class,
        CreateTag::class,
        UpdateTag::class,
        DeleteTag::class,

        ListReleases::class,
        GetRelease::class,
        CreateRelease::class,
        UpdateRelease::class,
        DeleteRelease::class,
    ];
}
