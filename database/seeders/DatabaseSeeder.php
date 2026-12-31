<?php

namespace Database\Seeders;

use App\Assistant\EditorialAssistant;
use App\Enums\PostStatus;
use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use DH\Auditor\Auditor;
use DH\Auditor\Blame\BlameContext;
use DH\Auditor\Blame\BlameContextStack;
use DH\Auditor\Provider\Eloquent\Configuration;
use DH\Auditor\Provider\Eloquent\EloquentProvider;
use DH\Auditor\User\User as AuditUser;
use DH\AuditorLaravel\AuditorServiceProvider;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Loads the demo data in 19 lots. Each lot runs in its own database transaction, so it gets its own transaction id
 * (one action) in the audit trail. The changes are blamed on the Artisan command that runs it, with the "console"
 * blame context: "migrate:fresh" for "php artisan migrate:fresh --seed" (db:seed then runs inside it), "db:seed" alone.
 *
 * Model events must stay on (no WithoutModelEvents): the Eloquent provider audits the models through them.
 */
class DatabaseSeeder extends Seeder
{
    /** Run of the assistant in the demo data: "php artisan audit:revert --agent-run=…" reverts its two actions. */
    public const string ASSISTANT_RUN = '0197c1f0-6f0e-7b1c-9a52-3f1f7f0f4a11';

    private const array TAGS = [
        'php' => '#8b5cf6',
        'laravel' => '#3b82f6',
        'eloquent' => '#10b981',
        'auditor' => '#f59e0b',
        'best-practices' => '#ef4444',
        'security' => '#dc2626',
        'performance' => '#16a34a',
        'testing' => '#9333ea',
        'api-design' => '#0891b2',
        'ddd' => '#b45309',
        'architecture' => '#1d4ed8',
        'devops' => '#475569',
        'javascript' => '#ca8a04',
        'database' => '#0f766e',
        'clean-code' => '#be185d',
    ];

    private const array AUTHORS = [
        'Alice Martin' => 'alice.martin@authors.dev',
        'Bob Dupont' => 'bob.dupont@authors.dev',
        'Carol Smith' => 'carol.smith@authors.dev',
        'David Chen' => 'david.chen@authors.dev',
        'Emma Wilson' => 'emma.wilson@authors.dev',
        'Grace Kim' => 'grace.kim@authors.dev',
        'Henri Morel' => 'henri.morel@authors.dev',
        'Isabelle Blanc' => 'isabelle.blanc@authors.dev',
        'James Okonkwo' => 'james.okonkwo@authors.dev',
        'Karin Muller' => 'karin.muller@authors.dev',
        'Luca Rossi' => 'luca.rossi@authors.dev',
        'Maria Santos' => 'maria.santos@authors.dev',
        'Nathan Cole' => 'nathan.cole@authors.dev',
        'Olivia Pham' => 'olivia.pham@authors.dev',
        'Paul Lemaire' => 'paul.lemaire@authors.dev',
    ];

    public function __construct(
        private readonly Auditor $auditor,
        private readonly BlameContextStack $blameContextStack,
        private readonly EloquentProvider $provider,
        private readonly EditorialAssistant $assistant,
    ) {}

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // LOT 0: 15 tags created while auditing is disabled (no entry), then what "php artisan audit:snapshot"
        // records: one entry per existing tag, holding the value of each audited field, shown as a snapshot.
        $configuration = $this->auditor->getConfiguration();
        $enabled = $configuration->enabled;
        $configuration->disable();
        try {
            DB::transaction(function (): void {
                foreach (self::TAGS as $name => $color) {
                    Tag::create(['name' => $name, 'color' => $color]);
                }
            });
        } finally {
            if ($enabled) {
                $configuration->enable();
            }
        }
        if ($enabled && Artisan::call('audit:snapshot', ['models' => [Tag::class]]) !== 0) {
            throw new RuntimeException('audit:snapshot failed: '.Artisan::output());
        }
        $tags = Tag::query()->orderBy('id')->get();

        // LOT 1: 3 users (not audited) and 15 authors: 15 inserts.
        $authors = DB::transaction(function (): Collection {
            User::factory()->admin()->create(['name' => 'Admin User', 'email' => 'admin@blog.com']);
            User::factory()->create(['name' => 'Editor User', 'email' => 'editor@blog.com', 'role' => UserRole::Editor]);
            User::factory()->create(['name' => 'Viewer User', 'email' => 'viewer@blog.com']);

            return collect(self::AUTHORS)->map(fn (string $email, string $name): Author => Author::create(['name' => $name, 'email' => $email]))->values();
        });

        // LOTS 2-3: 60 draft posts, without author nor tags, in two batches of 30 inserts.
        $posts = collect();
        foreach ([1, 2] as $batch) {
            $posts = $posts->merge(DB::transaction(fn (): Collection => Post::factory()->count(30)->create()));
        }

        // LOT 4: a main author on each of the 60 posts: 60 updates.
        DB::transaction(function () use ($posts, $authors): void {
            $posts->each(fn (Post $post, int $index) => $post->author()->associate($authors[$index % $authors->count()])->save());
        });

        // LOTS 5-6: 2 to 4 tags on each post, 30 posts per lot: associate entries.
        foreach ($posts->chunk(30) as $chunk) {
            DB::transaction(function () use ($chunk, $tags): void {
                $chunk->each(fn (Post $post) => $post->tags()->attach($tags->random(random_int(2, 4))->modelKeys()));
            });
        }

        // LOTS 7-8: 4 to 6 comments on posts 0-19, then on posts 20-39: about 100 inserts each.
        $commentsToDelete = collect();
        foreach ([$posts->slice(0, 20), $posts->slice(20, 20)] as $lot => $chunk) {
            DB::transaction(function () use ($chunk, $lot, $commentsToDelete): void {
                foreach ($chunk->values() as $index => $post) {
                    $comments = Comment::factory()->count(random_int(4, 6))->for($post)->create();
                    if ($lot === 0 && $index % 5 === 0) {
                        $commentsToDelete->push($comments->first());
                    }
                }
            });
        }

        // LOT 9: comments imported on posts 40-59. Each entry carries the blame context
        // {"via": {"type": "import", "label": "Import batch #1", …}}: the viewer shows "via import".
        $this->blameContextStack->run(
            new BlameContext('import', 'Import batch #1', ['file' => 'legacy-comments.csv']),
            fn () => DB::transaction(function () use ($posts): void {
                $posts->slice(40, 20)->each(fn (Post $post) => Comment::factory()->count(random_int(4, 6))->for($post)->create());
            }),
        );

        // LOT 10: posts 0-39 published, with a summary: 40 updates.
        DB::transaction(function () use ($posts): void {
            $posts->slice(0, 40)->each(fn (Post $post) => $post->update([
                'status' => PostStatus::Published,
                'excerpt' => fake()->sentence(random_int(15, 25)),
            ]));
        });

        // LOT 11: a bio for each author: 15 updates.
        DB::transaction(function () use ($authors): void {
            $authors->each(fn (Author $author) => $author->update(['bio' => implode("\n\n", fake()->paragraphs(random_int(2, 3)))]));
        });

        // LOT 12: co-authors on posts 5-24, body revisions of posts 0-9: 30 updates.
        DB::transaction(function () use ($posts, $authors): void {
            $posts->slice(5, 20)->each(function (Post $post) use ($authors): void {
                $post->coauthor()->associate($authors->reject(fn (Author $author): bool => $author->is($post->author))->random())->save();
            });
            $posts->slice(0, 10)->each(fn (Post $post) => $post->update(['body' => $post->body."\n\n---\n\n".fake()->paragraphs(2, true)]));
        });

        // LOT 13: editorial revision of the titles of posts 0-14: 15 updates.
        DB::transaction(function () use ($posts): void {
            $posts->slice(0, 15)->each(fn (Post $post) => $post->update(['title' => rtrim($post->title, '.').' - Revised Edition']));
        });

        // LOT 14: a tag removed from posts 10-19, a few comments deleted: dissociate and remove entries.
        DB::transaction(function () use ($posts, $commentsToDelete): void {
            $posts->slice(10, 10)->each(function (Post $post): void {
                if ($post->tags->count() > 1) {
                    $post->tags()->detach($post->tags->first());
                }
            });
            $commentsToDelete->each->delete();
        });

        // LOT 15: posts 0-4 archived (PostStatus enum), the colour of a tag changed
        // (#[DiffLabel]: "changed Colour: Violet → Purple"): 6 updates.
        DB::transaction(function () use ($posts, $tags): void {
            $posts->slice(0, 5)->each(fn (Post $post) => $post->update(['status' => PostStatus::Archived]));
            $tags->first()->update(['color' => '#9333ea']);
        });

        // LOTS 16-17: the editorial assistant (an agent) finishes posts 40-44 for the editor: one action per tool call,
        // both of the same run: 5 updates each.
        $editor = User::query()->where('email', 'editor@blog.com')->sole();
        $this->assistant->finish($posts->slice(40, 5), self::ASSISTANT_RUN, new AuditUser((string) $editor->id, $editor->email));

        // LOT 18: the published posts of an author archived by one UPDATE of the query builder, without model events
        // ('direct_queries' => 'audit' on Post): 3 updates.
        $authors[5]->archivePublishedPosts();

        $this->seal();
    }

    private function seal(): void
    {
        $configuration = $this->provider->getConfiguration();
        assert($configuration instanceof Configuration);
        if (! $configuration->hasIntegrity() || ! $this->auditor->getConfiguration()->enabled) {
            return;
        }

        $integrity = AuditorServiceProvider::integrityOptions(config('auditor.integrity'));
        $verify = $integrity['verify']['record'] ? [] : ['--no-record' => true];
        $anchor = $integrity['anchor']['path'];
        if ($anchor !== null) {
            // auditor never creates the anchored copy: it is created once, empty, when the integrity is set up. Emptied
            // even when nothing is sealed below, as the database lost the checkpoints it lists.
            File::ensureDirectoryExists(dirname($anchor));
            File::put($anchor, '');
            $verify['--anchor'] = $anchor;
        }

        if ($integrity['signing_key'] === null) {
            $this->command?->warn('The audit tables are not sealed: AUDITOR_INTEGRITY_SIGNING_KEY is not set ("composer integrity-key" writes one to .env).');

            return;
        }

        // fails too when a timestamp authority cannot be reached, after sealing
        if (Artisan::call('audit:checkpoint') !== 0) {
            $this->command?->warn('audit:checkpoint failed: '.Artisan::output());
        }
        if (Artisan::call('audit:verify', $verify) !== 0) {
            throw new RuntimeException('audit:verify failed: '.Artisan::output());
        }
    }
}
