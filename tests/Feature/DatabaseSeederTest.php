<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Models\Author;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use DH\Auditor\Model\Entry;
use DH\AuditorLaravel\Testing\InteractsWithAudits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The demo data: 16 lots, each in its own transaction, so each one is an action of the audit trail.
 */
class DatabaseSeederTest extends TestCase
{
    use InteractsWithAudits;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_it_loads_the_blog(): void
    {
        $this->assertSame(3, User::count());
        $this->assertSame(15, Author::count());
        $this->assertSame(15, Tag::count());
        $this->assertSame(60, Post::count());
        $this->assertSame(35, Post::where('status', PostStatus::Published)->count());
        $this->assertSame(5, Post::where('status', PostStatus::Archived)->count());
        $this->assertTrue(User::where('email', 'admin@blog.com')->sole()->isAdmin());
    }

    public function test_each_lot_is_one_action(): void
    {
        $transactions = collect([Author::class, Post::class, Comment::class, Tag::class])
            ->flatMap(fn (string $model): array => $this->getAuditEntries($model))
            ->map(fn (Entry $entry): ?string => $entry->transactionId)
            ->unique();

        $this->assertCount(16, $transactions);
    }

    public function test_the_existing_tags_are_snapshotted(): void
    {
        $inserts = $this->getAuditEntries(Tag::class, type: 'insert');

        $this->assertCount(15, $inserts);
        $this->assertNotContains(false, array_map(fn (Entry $entry): bool => $entry->isSnapshot(), $inserts));
        $this->assertAuditFieldChanged(Tag::class, 'color', ['value' => '#8b5cf6', 'label' => 'Violet'], ['value' => '#9333ea', 'label' => 'Purple'], id: Tag::where('name', 'php')->sole()->id);
    }

    public function test_the_imported_comments_carry_the_import_context(): void
    {
        $imported = array_filter($this->getAuditEntries(Comment::class, type: 'insert'), fn (Entry $entry): bool => 'import' === ($entry->via['type'] ?? null));

        $this->assertNotEmpty($imported);
        $this->assertSame(['type' => 'import', 'label' => 'Import batch #1', 'data' => ['file' => 'legacy-comments.csv']], array_values($imported)[0]->via);
        $this->assertCount(1, array_unique(array_map(fn (Entry $entry): ?string => $entry->transactionId, $imported)));
    }

    public function test_the_archived_posts_record_their_status_change(): void
    {
        $archived = Post::where('status', PostStatus::Archived)->first();

        $this->assertAuditFieldChanged($archived, 'status', 'published', 'archived');
    }
}
