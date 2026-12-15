<?php

namespace App\Mcp\Tools\Blog;

use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Tool;

/**
 * A blog tool only the site admin can see or call. A tool that isn't registered for the
 * current user is missing from tools/list and refused by tools/call.
 */
abstract class AdminTool extends Tool
{
    public function shouldRegister(Request $request): bool
    {
        return (bool) $request->user()?->isAdmin();
    }
}
