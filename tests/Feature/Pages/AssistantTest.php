<?php

namespace Tests\Feature\Pages;

use App\Enums\PostStatus;
use App\Enums\UserRole;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use DH\Auditor\Model\Entry;
use DH\AuditorLaravel\Testing\InteractsWithAudits;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The changes of the editorial assistant are attributed to it, for the user who asked, and reverted from the viewer or
 * all together with audit:revert.
 */
class AssistantTest extends TestCase
{
    use InteractsWithAudits;
    use RefreshDatabase;

    public function test_its_changes_are_attributed_to_it_for_the_user(): void
    {
        $user = User::factory()->create(['email' => 'editor@example.com']);
        $post = $this->draft();

        $this->actingAs($user)->get(route('posts.show', $post))->assertSee('Ask the assistant to publish');
        $this->post(route('posts.assistant', $post))->assertRedirect(route('posts.show', $post));

        $this->assertNotNull($post->refresh()->excerpt);
        $this->assertSame(PostStatus::Published, $post->status);
        $updates = $this->getAuditEntries($post, type: 'update');
        $this->assertSame(['editor@example.com', 'editor@example.com'], array_map(fn (Entry $entry): ?string => $entry->username, $updates));
        $this->assertSame(['agent', 'agent'], array_map(fn (Entry $entry): string => $entry->via['type'], $updates));
        $this->assertSame(['publish_posts', 'write_summaries'], array_map(fn (Entry $entry): string => $entry->via['data']['tool'], $updates));
        $this->assertCount(2, array_unique(array_map(fn (Entry $entry): ?string => $entry->transactionId, $updates)));
        $this->assertCount(1, array_unique(array_map(fn (Entry $entry): string => $entry->via['data']['run'], $updates)));

        $this->assertPageReads($this->get(route('history', ['origin' => 'agent'])), '2 actions', 'Agent “editorial-assistant” (for editor@example.com)');
        $this->get(route('posts.show', $post))->assertDontSee('Ask the assistant to publish');
    }

    public function test_a_guest_cannot_ask_it(): void
    {
        $post = $this->draft();

        $this->get(route('posts.show', $post))->assertOk()->assertDontSee('Ask the assistant to publish');
        $this->post(route('posts.assistant', $post))->assertRedirect(route('login'));

        $this->assertSame(PostStatus::Draft, $post->refresh()->status);
    }

    public function test_it_leaves_a_post_that_is_no_longer_a_draft(): void
    {
        $post = Post::factory()->create(['status' => PostStatus::Archived]);

        $this->actingAs(User::factory()->create())->followingRedirects()->post(route('posts.assistant', $post))
            ->assertOk()->assertSee('The assistant only finishes drafts.');

        $this->assertSame(PostStatus::Archived, $post->refresh()->status);
    }

    public function test_an_administrator_reverts_one_of_its_actions_from_the_viewer(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
        $post = $this->draft();
        $this->actingAs($admin)->post(route('posts.assistant', $post));
        $published = $this->getAuditEntries($post, type: 'update')[0]->transactionId;

        $this->get(route('auditor.transaction', $published))->assertOk()->assertSee('Revert…');
        $page = $this->get(route('auditor.revert', $published))->assertOk();
        // the hidden fields of the confirmation: the fingerprint of the plan shown, among others
        $fields = [];
        foreach (HTMLDocument::createFromString($page->getContent(), LIBXML_NOERROR)->querySelectorAll('form[method="post" i] input') as $input) {
            $fields[$input->getAttribute('name')] = $input->getAttribute('value');
        }
        $this->post(route('auditor.revert', $published), $fields)->assertRedirect();

        $this->assertSame(PostStatus::Draft, $post->refresh()->status);
        $revert = $this->getAuditEntries($post, type: 'update')[0];
        $this->assertSame('revert', $revert->via['type']);
        $this->assertSame('admin@example.com', $revert->username);
    }

    public function test_another_user_is_not_offered_the_revert(): void
    {
        $post = $this->draft();
        $created = $this->getAuditEntries($post)[0]->transactionId;
        $this->actingAs(User::factory()->create(['role' => UserRole::Editor]));

        $this->get(route('auditor.transaction', $created))->assertOk()->assertDontSee('Revert…');
        $this->get(route('auditor.revert', $created))->assertForbidden();
    }

    public function test_its_whole_run_is_reverted_by_the_command(): void
    {
        $this->seed();
        $runs = array_filter($this->getAuditEntries(Post::class, type: 'update'), fn (Entry $entry): bool => 'agent' === ($entry->via['type'] ?? null));
        $this->assertCount(10, $runs, 'the summary and the publication of 5 posts');

        $this->artisan('audit:revert', ['--agent-run' => DatabaseSeeder::ASSISTANT_RUN, '--force' => true])->assertSuccessful();

        foreach (Post::findMany(array_map(fn (Entry $entry): string => $entry->objectId, $runs)) as $post) {
            $this->assertSame(PostStatus::Draft, $post->status);
            $this->assertNull($post->excerpt);
        }
    }

    private function draft(): Post
    {
        return Post::factory()->create(['status' => PostStatus::Draft, 'excerpt' => null]);
    }
}
