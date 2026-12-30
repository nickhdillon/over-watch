<?php

use App\Mcp\Servers\OverwatchServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\Http\Controllers\OAuthRegisterController;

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

Mcp::oauthRoutes(registration: false);

// Registered here instead of by the package so it can be rate limited, as anyone can call it.
Route::post('oauth/register', OAuthRegisterController::class)
    ->middleware('throttle:mcp-register')
    ->name('mcp.oauth.register');

Mcp::web('/mcp', OverwatchServer::class)
    ->middleware(['auth:api', 'throttle:mcp']);
