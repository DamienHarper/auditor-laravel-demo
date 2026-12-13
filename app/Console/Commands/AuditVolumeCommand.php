<?php

namespace App\Console\Commands;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Adds comments to the posts of the demo, by batches of one database transaction each (one action each), to see how
 * the viewer reads large audit tables: the model stream by cursor, its counts in cache, the details loaded when
 * opened.
 */
#[Signature('app:audit:volume {count : Number of comments to add} {--batch=500 : Comments per transaction (one action each)}')]
#[Description('Adds comments to the posts, by batches (one action each), to fill the audit tables.')]
class AuditVolumeCommand extends Command
{
    private const array NAMES = ['Alex Morgan', 'Sam Lee', 'Jordan Blake', 'Robin Diaz', 'Casey Kim', 'Taylor Brooks'];

    private const array SENTENCES = [
        'Thanks for the write-up, it saved me an afternoon.',
        'Could you add an example with a nested relation?',
        'This matches what we see in production.',
        'I would love a follow-up on the trade-offs.',
        'Clear and to the point.',
    ];

    public function handle(): int
    {
        $count = filter_var($this->argument('count'), FILTER_VALIDATE_INT);
        $batch = filter_var($this->option('batch'), FILTER_VALIDATE_INT);
        $postIds = Post::query()->pluck('id')->all();
        if ($postIds === [] || ! is_int($count) || ! is_int($batch) || $count < 1 || $batch < 1) {
            $this->components->error($postIds === [] ? 'No post: run "php artisan migrate:fresh --seed" first.' : 'The count and the batch size must be positive integers.');

            return self::FAILURE;
        }

        $bar = $this->output->createProgressBar($count);
        for ($done = 0; $done < $count; $done += $size) {
            $size = min($batch, $count - $done);
            // one transaction: one action in the audit trail, its entries written in one go (batch_size "auto")
            DB::transaction(function () use ($size, $postIds): void {
                for ($i = 0; $i < $size; $i++) {
                    // no Faker: the command also runs on an install without the dev dependencies
                    $comment = new Comment([
                        'author_name' => self::NAMES[array_rand(self::NAMES)],
                        'body' => sprintf('Volume comment %s: %s', bin2hex(random_bytes(4)), self::SENTENCES[array_rand(self::SENTENCES)]),
                    ]);
                    $comment->post_id = $postIds[array_rand($postIds)];
                    $comment->save();
                }
            });
            $bar->advance($size);
        }
        $bar->finish();
        $this->newLine(2);
        $this->components->info(sprintf('%d comments added, in %d actions.', $count, (int) ceil($count / $batch)));

        return self::SUCCESS;
    }
}
