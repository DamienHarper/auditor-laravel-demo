<?php

namespace App\Assistant;

use App\Enums\PostStatus;
use App\Models\Post;
use Closure;
use DH\Auditor\Blame\BlameContext;
use DH\Auditor\Blame\BlameContextStack;
use DH\Auditor\User\UserInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A scripted stand-in for an AI agent that finishes the posts of an editor with two tools. No model is called, so the
 * demo needs no API key; what matters here is how the changes of its tools are recorded: attributed to the agent, on
 * behalf of a user.
 *
 * An agent of Laravel AI needs none of this: auditor-laravel opens the same context around each of its tools.
 */
class EditorialAssistant
{
    public const string NAME = 'editorial-assistant';

    public function __construct(private readonly BlameContextStack $blameContextStack) {}

    /**
     * Writes the missing summaries, then publishes the posts: two tool calls, so two actions of one run.
     *
     * @param  Collection<int, Post>  $posts
     * @param  string|null  $run  identifier of the run, by which its actions are found and reverted together
     * @param  UserInterface|null  $user  the user the assistant acts for (default: the current one)
     */
    public function finish(Collection $posts, ?string $run = null, ?UserInterface $user = null): void
    {
        $run ??= Str::random(16);

        $this->callTool('write_summaries', $run, $user, fn () => $posts->each(
            fn (Post $post) => $post->update(['excerpt' => $post->excerpt ?? Str::limit($post->body, 160, '…')]),
        ));
        $this->callTool('publish_posts', $run, $user, fn () => $posts->each(
            fn (Post $post) => $post->update(['status' => PostStatus::Published]),
        ));
    }

    private function callTool(string $name, string $run, ?UserInterface $user, Closure $tool): void
    {
        $this->blameContextStack->run(
            BlameContext::agent(self::NAME, $name, 'call_'.Str::random(12), $run, user: $user),
            fn () => DB::transaction($tool),
        );
    }
}
