<?php

namespace App\Console\Commands;

use App\Mcp\Servers\BlogServer;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Issues the admin a Sanctum token for the blog MCP server, and prints how to connect Claude Code.
 */
class IssueBlogMcpToken extends Command
{
    protected $signature = 'blog:mcp-token
        {--name=claude-blog-mcp : A name for the token, to tell tokens apart}
        {--revoke : Revoke the admin\'s existing blog MCP tokens instead of issuing one}';

    protected $description = 'Issue (or revoke) the admin\'s token for the blog MCP server';

    public function handle(): int
    {
        $admin = User::query()->orderBy('id')->lazy()->first(fn (User $user) => $user->isAdmin());

        if (! $admin) {
            $this->components->error('There is no admin user yet. Register the admin account first.');

            return self::FAILURE;
        }

        $tokens = $admin->tokens()->where('abilities', 'like', '%"'.BlogServer::TOKEN_ABILITY.'"%');

        if ($this->option('revoke')) {
            $count = $tokens->delete();
            $this->components->info("Revoked {$count} blog MCP token(s).");

            return self::SUCCESS;
        }

        $token = $admin->createToken($this->option('name'), [BlogServer::TOKEN_ABILITY])->plainTextToken;
        $url = route('mcp.blog');

        $this->components->info('Blog MCP token issued. It is shown once: store it somewhere safe.');
        $this->line($token);
        $this->newLine();
        $this->line('Connect Claude Code:');
        $this->line("  claude mcp add --transport http dregozone-blog {$url} --header \"Authorization: Bearer {$token}\"");

        return self::SUCCESS;
    }
}
