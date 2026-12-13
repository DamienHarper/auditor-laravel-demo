<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Gives a user a new Sanctum token of the MCP endpoint (/audit/mcp) and prints it once: Sanctum stores only its
 * SHA-256, and a new token replaces the previous one.
 */
#[Signature('app:mcp-token {email : Email of the user}')]
#[Description('Gives a user a new token of the MCP endpoint (/audit/mcp) and prints it.')]
class McpTokenCommand extends Command
{
    public const string TOKEN_NAME = 'mcp';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if ($user === null) {
            $this->components->error(sprintf('No user "%s".', $this->argument('email')));

            return self::FAILURE;
        }

        $user->tokens()->where('name', self::TOKEN_NAME)->delete();
        $token = $user->createToken(self::TOKEN_NAME)->plainTextToken;

        $this->components->info(sprintf('New token of %s, shown once (MCP clients send it as "Authorization: Bearer <token>" to /audit/mcp):', $user->email));
        $this->line($token);

        return self::SUCCESS;
    }
}
