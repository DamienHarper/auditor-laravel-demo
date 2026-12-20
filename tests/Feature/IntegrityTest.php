<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use DH\Auditor\Integrity\CheckpointKind;
use DH\Auditor\Integrity\VerificationRecord;
use DH\Auditor\Provider\Eloquent\Configuration;
use DH\Auditor\Provider\Eloquent\EloquentProvider;
use DH\Auditor\Provider\Eloquent\Persistence\Integrity\IntegrityManager;
use DH\AuditorLaravel\AuditorServiceProvider;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Verifiable integrity: the seeder seals the chained audit tables and records a verification, the viewer shows it,
 * and app:audit:tamper changes an entry that audit:verify then finds.
 */
class IntegrityTest extends TestCase
{
    use RefreshDatabase;

    private const array TABLES = ['authors_audit', 'comments_audit', 'posts_audit', 'tags_audit'];

    public function test_the_demo_data_is_sealed_verified_and_anchored(): void
    {
        $this->seed();
        $manager = new IntegrityManager($this->app->make(EloquentProvider::class));

        foreach (self::TABLES as $table) {
            $record = $manager->getLastVerification($table);
            $this->assertInstanceOf(VerificationRecord::class, $record, $table);
            $this->assertTrue($record->valid, $table);
            $this->assertTrue($record->anchored, $table);
            $this->assertNotNull($record->signature, $table);
        }

        $lines = file((string) AuditorServiceProvider::integrityOptions(config('auditor.integrity'))['anchor']['path'], FILE_IGNORE_NEW_LINES);
        $anchored = array_map(fn (string $line): array => json_decode($line, true, flags: JSON_THROW_ON_ERROR), $lines);
        $this->assertSame(self::TABLES, array_column($anchored, 'audit_table'));
        $this->assertSame([CheckpointKind::Seal->value], array_values(array_unique(array_column($anchored, 'kind'))));
    }

    public function test_the_demo_data_is_left_unsealed_without_a_signing_key(): void
    {
        config(['auditor.integrity.signing_key' => null]);
        $anchor = (string) AuditorServiceProvider::integrityOptions(config('auditor.integrity'))['anchor']['path'];
        file_put_contents($anchor, "{\"id\":1}\n");

        $this->seed();

        $manager = new IntegrityManager($this->app->make(EloquentProvider::class));
        foreach (self::TABLES as $table) {
            $this->assertNull($manager->getLastVerification($table), $table);
        }
        $this->assertSame('', file_get_contents($anchor), 'the checkpoints it listed are gone');
    }

    public function test_the_demo_data_is_sealed_without_recording_when_the_configuration_says_so(): void
    {
        config(['auditor.integrity.verify.record' => false]);

        $this->seed();

        $manager = new IntegrityManager($this->app->make(EloquentProvider::class));
        foreach (self::TABLES as $table) {
            $this->assertNotSame([], $manager->getCheckpoints($table), $table);
            $this->assertNull($manager->getLastVerification($table), $table);
        }
    }

    public function test_a_model_chained_on_its_own_is_sealed(): void
    {
        config(['auditor.integrity.enabled' => false, 'auditor.entities.'.Post::class.'.integrity' => true]);
        $this->app->forgetInstance(EloquentProvider::class);
        $this->app->forgetInstance(Configuration::class);

        $this->seed();

        $manager = new IntegrityManager($this->app->make(EloquentProvider::class));
        $this->assertSame(['posts_audit'], array_keys($manager->getChainedTables()));
        $this->assertTrue($manager->getLastVerification('posts_audit')?->valid);
    }

    public function test_a_timestamp_authority_out_of_reach_does_not_stop_the_seeding(): void
    {
        config(['auditor.integrity.timestamp.authorities' => ['http://127.0.0.1:9/tsr']]);
        $this->app->forgetInstance(EloquentProvider::class);
        $this->app->forgetInstance(Configuration::class);

        $this->seed();

        $manager = new IntegrityManager($this->app->make(EloquentProvider::class));
        foreach (self::TABLES as $table) {
            $this->assertNotSame([], $manager->getCheckpoints($table), $table);
            $this->assertTrue($manager->getLastVerification($table)?->valid, $table);
        }
    }

    public function test_the_viewer_shows_the_verified_tables_and_the_sealed_actions(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->create());

        $page = $this->page($this->get('/audit')->assertOk()->getContent());

        $tables = $page->querySelectorAll('[data-dh-auditor-integrity-table]');
        $this->assertSame(self::TABLES, array_map(fn ($table): string => $table->getAttribute('data-dh-auditor-integrity-table'), iterator_to_array($tables)));
        $badges = $page->querySelectorAll('[data-dh-auditor-integrity-table] [data-dh-auditor-integrity]');
        $this->assertSame(['verified'], array_values(array_unique(array_map(fn ($badge): string => $badge->getAttribute('data-dh-auditor-integrity'), iterator_to_array($badges)))));
        $this->assertNotNull($page->querySelector('[data-dh-auditor-sealed]'), 'the recent actions are sealed');
    }

    public function test_a_tampered_entry_is_found(): void
    {
        $this->seed();
        $id = DB::table('posts_audit')->where('type', 'update')->min('id');

        $this->artisan('app:audit:tamper')
            ->expectsOutputToContain(sprintf('Entry #%d of posts_audit', $id))
            ->expectsOutputToContain('audit:verify --anchor='.config('auditor.integrity.anchor.path'))
            ->assertSuccessful();
        $this->artisan('audit:verify', ['models' => ['App\Models\Post']])->expectsOutputToContain('modified_entry')->assertFailed();

        $this->actingAs(User::factory()->create());
        $page = $this->page($this->get('/audit')->assertOk()->getContent());
        $this->assertSame('failed', $page->querySelector('[data-dh-auditor-integrity-table="posts_audit"] [data-dh-auditor-integrity]')?->getAttribute('data-dh-auditor-integrity'));
    }

    public function test_tampering_needs_an_update(): void
    {
        $this->artisan('app:audit:tamper')->expectsOutputToContain('migrate:fresh --seed')->assertFailed();
        $this->artisan('app:audit:tamper', ['--id' => ''])->expectsOutputToContain('migrate:fresh --seed')->assertFailed();
        $this->artisan('app:audit:tamper', ['--id' => '0'])->expectsOutputToContain('No entry #0 in posts_audit.')->assertFailed();
        $this->artisan('app:audit:tamper', ['--id' => 999999])->expectsOutputToContain('No entry #999999 in posts_audit.')->assertFailed();
    }

    public function test_an_entry_written_before_the_chain_is_left_alone(): void
    {
        $this->seed();
        $first = DB::table('posts_audit')->where('type', 'update')->min('id');
        // as in a table written before integrity was enabled
        DB::table('posts_audit')->where('id', '<=', $first)->update(['hash' => null, 'previous_hash' => null]);

        $this->artisan('app:audit:tamper', ['--id' => $first])->expectsOutputToContain('written before the chain started')->assertFailed();
        $this->artisan('app:audit:tamper')->doesntExpectOutputToContain(sprintf('Entry #%d of posts_audit', $first))->assertSuccessful();
    }

    public function test_an_entry_without_hash_after_the_start_of_the_chain_is_changed(): void
    {
        $this->seed();
        $last = DB::table('posts_audit')->where('type', 'update')->max('id');
        DB::table('posts_audit')->where('id', $last)->update(['hash' => null]);

        $this->artisan('app:audit:tamper', ['--id' => $last])->expectsOutputToContain(sprintf('Entry #%d of posts_audit now tells', $last))->assertSuccessful();
    }

    public function test_tampering_needs_a_chained_table(): void
    {
        config(['auditor.integrity.enabled' => false]);
        $this->app->forgetInstance(EloquentProvider::class);
        $this->app->forgetInstance(Configuration::class);

        $this->artisan('app:audit:tamper')->expectsOutputToContain('posts_audit is not chained')->assertFailed();
    }

    private function page(string $html): HTMLDocument
    {
        return HTMLDocument::createFromString($html, LIBXML_NOERROR);
    }
}
