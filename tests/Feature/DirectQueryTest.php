<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Models\Author;
use App\Models\Post;
use App\Models\User;
use DH\Auditor\Model\Entry;
use DH\AuditorLaravel\Testing\InteractsWithAudits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Archive the published posts" runs one UPDATE of the query builder, without model events: the "direct_queries"
 * option of Post audits it.
 */
class DirectQueryTest extends TestCase
{
    use InteractsWithAudits;
    use RefreshDatabase;

    public function test_the_bulk_update_is_audited_post_by_post(): void
    {
        $author = Author::factory()->create();
        $published = Post::factory()->count(2)->for($author)->create(['status' => PostStatus::Published]);
        $draft = Post::factory()->for($author)->create(['status' => PostStatus::Draft]);
        $other = Post::factory()->for(Author::factory())->create(['status' => PostStatus::Published]);

        $this->actingAs(User::factory()->create(['email' => 'editor@example.com']));
        $this->get(route('authors.show', $author))->assertSee('Archive the published posts');
        $this->post(route('authors.archive-posts', $author))
            ->assertRedirect(route('authors.show', $author))
            ->assertSessionHas('success', '2 posts archived.');

        $entries = $this->getAuditEntries(Post::class, type: 'update');
        $this->assertCount(2, $entries);
        $this->assertCount(1, array_unique(array_map(fn (Entry $entry): ?string => $entry->transactionId, $entries)));
        foreach ($published as $post) {
            $entry = $this->getAuditEntries($post, type: 'update')[0];
            $this->assertTrue($entry->isDirect());
            $this->assertSame('editor@example.com', $entry->username);
            $this->assertAuditFieldChanged($post, 'status', 'published', 'archived');
        }
        $this->assertSame([], $this->getAuditEntries($draft, type: 'update'));
        $this->assertSame([], $this->getAuditEntries($other, type: 'update'));

        $this->get(route('authors.show', $author))->assertDontSee('Archive the published posts');
        $this->post(route('authors.archive-posts', $author))->assertSessionHas('success', 'No published post to archive.');
    }
}
