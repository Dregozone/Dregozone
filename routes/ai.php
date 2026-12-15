<?php

use App\Mcp\Servers\BlogServer;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

// Blog drafts over MCP, for Claude. Bearer token only (issue one with `php artisan blog:mcp-token`):
// the route is outside the web group, so there is no session or cookie access. Admin only.
Mcp::web('/mcp/blog', BlogServer::class)
    ->middleware(['auth:sanctum', CheckAbilities::class.':'.BlogServer::TOKEN_ABILITY, 'admin', 'throttle:120,1'])
    ->name('mcp.blog');
