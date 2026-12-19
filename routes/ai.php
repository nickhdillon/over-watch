<?php

use App\Mcp\Servers\OverwatchServer;
use Laravel\Mcp\Facades\Mcp;

/*
|--------------------------------------------------------------------------
| MCP
|--------------------------------------------------------------------------
|
| Clients connect with OAuth (via Passport). Laravel MCP serves the
| discovery endpoints and dynamic client registration, so a user only
| needs the URL, e.g. `claude mcp add --transport http overwatch https://over-watch.co/mcp`,
| then approves access in the browser.
|
*/

Mcp::oauthRoutes();

Mcp::web('/mcp', OverwatchServer::class)
    ->middleware(['auth:api', 'throttle:mcp']);
