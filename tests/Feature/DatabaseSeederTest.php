<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Models\Author;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use DH\Auditor\Auditor;
use DH\Auditor\Model\Entry;
use DH\AuditorLaravel\Testing\InteractsWithAudits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The demo data: 19 lots, each in its own transaction, so each one is an action of the audit trail.
 */
class DatabaseSeederTest extends TestCase
{
    use InteractsWithAudits;
    use RefreshDatabase;

    public function test_it_loads_the_blog(): void
    {
        $this->seed();

        $this->assertSame(3, User::count());
        $this->assertSame(15, Author::count());
        $this->assertSame(15, Tag::count());
        $this->assertSame(60, Post::count());
        $this->assertSame(37, Post::where('status', PostStatus::Published)->count());
        $this->assertSame(8, Post::where('status', PostStatus::Archived)->count());
        $this->assertTrue(User::where('email', 'admin@blog.com')->sole()->isAdmin());
    }

    public function test_each_lot_is_one_action(): void
    {
        $this->seed();

        $transactions = collect([Author::class, Post::class, Comment::class, Tag::class])
            ->flatMap(fn (string $model): array => $this->getAuditEntries($model))
            ->map(fn (Entry $entry): ?string => $entry->transactionId)
            ->unique();

        $this->assertCount(19, $transactions);
    }

    public function test_the_volume_command_adds_comments_by_batches_of_one_action(): void
    {
        $this->seed();
        $before = Comment::count();

        $this->artisan('app:audit:volume', ['count' => 250, '--batch' => 100])->assertSuccessful();

        $this->assertSame($before + 250, Comment::count());
        $added = collect($this->getAuditEntries(Comment::class, type: 'insert'))->slice(0, 250);
        $this->assertCount(3, $added->map(fn (Entry $entry): ?string => $entry->transactionId)->unique());
    }

    public function test_the_volume_command_needs_posts_and_positive_counts(): void
    {
        $this->artisan('app:audit:volume', ['count' => 10])->assertFailed();

        $this->seed();
        $this->artisan('app:audit:volume', ['count' => 0])->assertFailed();
        $this->artisan('app:audit:volume', ['count' => 10, '--batch' => 'many'])->assertFailed();
    }

    public function test_the_existing_tags_are_snapshotted(): void
    {
        $this->seed();

        $inserts = $this->getAuditEntries(Tag::class, type: 'insert');

        $this->assertCount(15, $inserts);
        $this->assertNotContains(false, array_map(fn (Entry $entry): bool => $entry->isSnapshot(), $inserts));
        $this->assertAuditFieldChanged(Tag::class, 'color', ['value' => '#8b5cf6', 'label' => 'Violet'], ['value' => '#9333ea', 'label' => 'Purple'], id: Tag::where('name', 'php')->sole()->id);
    }

    public function test_the_imported_comments_carry_the_import_context(): void
    {
        $this->seed();

        $imported = array_filter($this->getAuditEntries(Comment::class, type: 'insert'), fn (Entry $entry): bool => 'import' === ($entry->via['type'] ?? null));

        $this->assertNotEmpty($imported);
        $this->assertSame(['type' => 'import', 'label' => 'Import batch #1', 'data' => ['file' => 'legacy-comments.csv']], array_values($imported)[0]->via);
        $this->assertCount(1, array_unique(array_map(fn (Entry $entry): ?string => $entry->transactionId, $imported)));
    }

    public function test_the_archived_posts_record_their_status_change(): void
    {
        $this->seed();

        $archived = Post::where('status', PostStatus::Archived)->first();

        $this->assertAuditFieldChanged($archived, 'status', 'published', 'archived');
    }

    public function test_the_bulk_archiving_is_audited_as_a_direct_query(): void
    {
        $this->seed();

        $direct = array_filter($this->getAuditEntries(Post::class), fn (Entry $entry): bool => $entry->isDirect());

        $this->assertCount(3, $direct);
        $this->assertCount(1, array_unique(array_map(fn (Entry $entry): ?string => $entry->transactionId, $direct)));
    }

    public function test_the_doctor_finds_nothing_that_prevents_the_audit(): void
    {
        $this->artisan('audit:doctor')->assertSuccessful();
        $this->artisan('audit:doctor', ['model' => User::class])->assertFailed();
    }

    public function test_it_audits_nothing_while_auditing_is_disabled(): void
    {
        $configuration = app(Auditor::class)->getConfiguration();
        $configuration->disable();

        $this->seed();

        $this->assertFalse($configuration->enabled);
        foreach ([Author::class, Post::class, Comment::class, Tag::class] as $model) {
            $this->assertSame([], $this->getAuditEntries($model));
        }
    }
}
