<?php

namespace App\Console\Commands;

use App\Models\Post;
use DH\Auditor\Provider\Eloquent\Configuration;
use DH\Auditor\Provider\Eloquent\EloquentProvider;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:audit:tamper {--id= : Id of the audit entry of a post to change (default: the oldest chained update)}')]
#[Description('Rewrites the author of an audit entry of a post in SQL, to see audit:verify find it.')]
class AuditTamperCommand extends Command
{
    public function handle(EloquentProvider $provider): int
    {
        $configuration = $provider->getConfiguration();
        assert($configuration instanceof Configuration);
        $table = $configuration->computeAuditTableName((new Post)->getTable());
        if (! $configuration->isChainedAuditTable($table)) {
            $this->components->error(sprintf('%s is not chained: audit:verify would not report the change. Enable "integrity" in config/auditor.php.', $table));

            return self::FAILURE;
        }

        $connection = $provider->getStorageServiceForEntity(Post::class)->getConnection();
        $id = $this->option('id');
        $id = $id === null || $id === '' ? $connection->table($table)->where('type', 'update')->whereNotNull('hash')->min('id') : $id;
        $entry = $id === null ? null : $connection->table($table)->where('id', $id)->first(['id', 'blame', 'hash']);
        if ($entry === null) {
            $this->components->error($id === null ? sprintf('No chained update in %s: run "php artisan migrate:fresh --seed" first.', $table) : sprintf('No entry #%s in %s.', $id, $table));

            return self::FAILURE;
        }

        // audit:verify tells the entries written before the chain started apart, without a violation
        if ($entry->hash === null && ! $connection->table($table)->where('id', '<', $entry->id)->whereNotNull('hash')->exists()) {
            $this->components->error(sprintf('Entry #%d of %s was written before the chain started: audit:verify would not report its change. Run "php artisan migrate:fresh --seed" first.', $entry->id, $table));

            return self::FAILURE;
        }

        $blame = json_decode((string) $entry->blame, true) ?: [];
        $blame['username'] = 'someone.else@blog.com';
        $connection->table($table)->where('id', $entry->id)->update(['blame' => json_encode($blame, JSON_THROW_ON_ERROR), 'blame_id' => null]);

        $this->components->info(sprintf('Entry #%d of %s now tells that someone.else@blog.com made the change.', $entry->id, $table));
        $anchor = config('auditor.integrity.anchor.path');
        $this->line(sprintf('Run <info>php artisan audit:verify%s</info>:', is_string($anchor) && $anchor !== '' ? ' --anchor='.$anchor : ''));
        $this->line(sprintf('it reports the entry as modified (exit code 1) and records it, so the viewer shows %s with violations.', $table));
        $this->line('<info>php artisan migrate:fresh --seed</info> starts over.');

        return self::SUCCESS;
    }
}
