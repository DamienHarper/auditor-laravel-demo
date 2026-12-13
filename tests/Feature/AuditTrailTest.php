<?php

namespace Tests\Feature;

use App\Audit\AuthorNameLabelResolver;
use App\Enums\PostStatus;
use App\Models\Author;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use DH\Auditor\Exception\AccessDeniedException;
use DH\Auditor\Model\Entry;
use DH\AuditorLaravel\Testing\InteractsWithAudits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * What the audit trail records for the models of the blog: their configuration (labels, roots, ignored columns) and
 * the changes Eloquent makes for them (deletions of posts, authors and tags).
 */
class AuditTrailTest extends TestCase
{
    use InteractsWithAudits;
    use RefreshDatabase;

    public function test_a_post_is_recorded_with_its_title_as_label_and_without_its_timestamps(): void
    {
        $post = Post::factory()->create(['title' => 'Why audit?']);

        $this->assertAuditCount(1, $post, type: 'insert');
        $entry = $this->getAuditEntries($post)[0];
        $this->assertSame('Why audit?', $entry->getDiffSource()['label'] ?? null);
        $this->assertArrayNotHasKey('created_at', $entry->getDiffs());
        $this->assertArrayNotHasKey('updated_at', $entry->getDiffs());
        $this->assertAuditFieldChanged($post, 'status', null, PostStatus::Draft->value);
    }

    public function test_a_comment_is_labelled_after_its_author(): void
    {
        $comment = Comment::factory()->create(['author_name' => 'Jane Doe']);

        $this->assertSame('Jane Doe’s comment', $this->getAuditEntries($comment)[0]->getDiffSource()['label'] ?? null);
    }

    public function test_the_author_of_a_post_is_recorded_with_its_name(): void
    {
        $post = Post::factory()->create();
        $alice = Author::factory()->create(['name' => 'Alice Martin']);
        $bob = Author::factory()->create(['name' => 'Bob Dupont']);

        $post->author()->associate($alice)->save();
        $post->coauthor()->associate($bob)->save();

        $this->assertAuditFieldChanged($post, 'coauthor_id', null, ['value' => $bob->id, 'label' => 'Bob Dupont']);
        $entries = $this->getAuditEntries($post, type: 'update');
        $this->assertEquals(['old' => null, 'new' => ['value' => $alice->id, 'label' => 'Alice Martin']], $entries[1]->getDiffs()['author_id'] ?? null);
    }

    public function test_no_author_name_is_read_without_author(): void
    {
        DB::enableQueryLog();

        $this->assertNull(app(AuthorNameLabelResolver::class)(null));
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_the_email_of_an_author_is_masked(): void
    {
        $author = Author::factory()->create(['email' => 'old@example.com']);
        $author->update(['email' => 'new@example.com']);

        // #[Mask(field: 'email')]: the change is recorded, its values are not
        $this->assertAuditFieldChanged($author, 'email', '***', '***');
        $this->assertSame('***', $this->getAuditEntries($author, type: 'insert')[0]->getDiffs()['email']['new'] ?? null);
    }

    public function test_the_colour_of_a_tag_is_recorded_with_its_name(): void
    {
        $tag = Tag::factory()->create(['color' => '#8b5cf6']);

        $tag->update(['color' => '#9333EA']);

        $this->assertAuditFieldChanged($tag, 'color', ['value' => '#8b5cf6', 'label' => 'Violet'], ['value' => '#9333EA', 'label' => 'Purple']);
    }

    public function test_an_unknown_colour_is_recorded_without_name(): void
    {
        $tag = Tag::factory()->create(['color' => '#123456']);

        $this->assertAuditFieldChanged($tag, 'color', null, '#123456');
    }

    public function test_the_status_of_a_post_is_recorded_as_its_value(): void
    {
        $post = Post::factory()->create();

        $post->update(['status' => PostStatus::Published]);

        $this->assertAuditFieldChanged($post, 'status', 'draft', 'published');
    }

    public function test_the_tags_of_a_post_are_audited_through_the_pivot_model_with_their_relation_and_names(): void
    {
        $post = Post::factory()->create();
        [$php, $laravel] = Tag::factory()->count(2)->sequence(['name' => 'php'], ['name' => 'laravel'])->create();

        $post->tags()->attach([$php->id, $laravel->id]);
        $post->tags()->detach($php);

        $this->assertAuditCount(2, $post, type: 'associate');
        $this->assertAuditCount(1, $post, type: 'dissociate');
        $dissociation = $this->getAuditEntries($post, type: 'dissociate')[0];
        $this->assertSame('tags', $dissociation->getDiffSource()['field'] ?? null);
        $this->assertSame($php->id, $dissociation->getDiffTarget()['id'] ?? null);
        $this->assertSame('php', $dissociation->getDiffTarget()['label'] ?? null);
    }

    public function test_deleting_a_post_deletes_its_comments_and_untags_it_through_eloquent(): void
    {
        $post = Post::factory()->hasComments(2)->create();
        $post->tags()->attach(Tag::factory()->count(2)->create()->modelKeys());

        $post->delete();

        $this->assertAuditCount(1, $post, type: 'remove');
        $this->assertAuditCount(2, $post, type: 'dissociate');
        $this->assertAuditCount(2, Comment::class, type: 'remove');
        $this->assertDatabaseCount('comments', 0);
        $this->assertDatabaseCount('post_tag', 0);
    }

    public function test_a_deletion_and_its_cascade_are_one_action(): void
    {
        $post = Post::with('comments')->find(Post::factory()->hasComments(2)->create()->id);
        Comment::factory()->for($post)->create();
        $post->tags()->attach(Tag::factory()->create());

        $post->delete();

        $transactions = collect([Post::class, Comment::class])
            ->flatMap(fn (string $model): array => $this->getAuditEntries($model))
            ->filter(fn (Entry $entry): bool => in_array($entry->type, ['remove', 'dissociate'], true))
            ->map(fn (Entry $entry): ?string => $entry->transactionId);
        $this->assertCount(5, $transactions);
        $this->assertCount(1, $transactions->unique());
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_deleting_an_author_unlinks_their_posts_through_eloquent(): void
    {
        $author = Author::factory()->create(['name' => 'Alice Martin']);
        $post = Post::factory()->for($author)->create();
        $coauthored = Post::factory()->create(['coauthor_id' => $author->id]);

        $author->delete();

        $this->assertAuditCount(1, $author, type: 'remove');
        $this->assertAuditFieldChanged($post, 'author_id', ['value' => $author->id, 'label' => 'Alice Martin'], null);
        $this->assertAuditFieldChanged($coauthored, 'coauthor_id', ['value' => $author->id, 'label' => 'Alice Martin'], null);
        $this->assertNull($post->fresh()?->author_id);
    }

    public function test_deleting_a_tag_untags_its_posts_through_eloquent(): void
    {
        $tag = Tag::factory()->create();
        $post = Post::factory()->create();
        $post->tags()->attach($tag);

        $tag->delete();

        $this->assertAuditCount(1, $post, type: 'dissociate');
        $this->assertAuditCount(1, $tag, type: 'remove');
    }

    public function test_a_removal_records_the_last_values_but_the_timestamps(): void
    {
        $tag = Tag::factory()->create(['name' => 'php']);

        $tag->delete();

        $diffs = $this->getAuditEntries($tag, type: 'remove')[0]->getDiffs();
        $this->assertSame('php', $diffs['name']['old'] ?? null);
        $this->assertArrayNotHasKey('created_at', $diffs);
        $this->assertArrayNotHasKey('updated_at', $diffs);
    }

    public function test_the_history_of_an_author_holds_their_posts_and_the_comments_on_them(): void
    {
        $author = Author::factory()->create();
        $post = Post::factory()->for($author)->create();
        $comment = Comment::factory()->for($post)->create();
        $other = Comment::factory()->create();

        $this->actingAs(User::factory()->create());

        $entities = fn (iterable $entries): array => array_map(fn (Entry $entry): string => $entry->entity.'#'.$entry->objectId, [...$entries]);

        $this->assertEqualsCanonicalizing(
            [Author::class.'#'.$author->id, Post::class.'#'.$post->id, Comment::class.'#'.$comment->id],
            $entities($author->auditHistory()->fetch(20)->entries),
        );
        $this->assertEqualsCanonicalizing(
            [Post::class.'#'.$post->id, Comment::class.'#'.$comment->id],
            $entities($post->auditHistory()->fetch(20)->entries),
        );
        $this->assertNotContains(Comment::class.'#'.$other->id, $entities($post->auditHistory()->fetch(20)->entries));
    }

    public function test_the_technical_details_are_shown_to_administrators_only(): void
    {
        $this->assertTrue(User::factory()->admin()->create()->can('viewAuditDetails'));
        $this->assertFalse(User::factory()->create()->can('viewAuditDetails'));
    }

    public function test_the_audits_are_readable_by_signed_in_users_only(): void
    {
        $post = Post::factory()->create();

        $this->assertThrows(fn () => $post->auditHistory()->count(), AccessDeniedException::class);

        $this->actingAs(User::factory()->create());
        $this->assertSame(1, $post->auditHistory()->count());
    }
}
