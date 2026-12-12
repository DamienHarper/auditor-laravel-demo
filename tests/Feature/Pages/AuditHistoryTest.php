<?php

namespace Tests\Feature\Pages;

use App\Models\Author;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The journal of the blog (/history): one line per action across the audit tables, newest first, by pages of 25.
 */
class AuditHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('history'))->assertRedirect(route('login'));
    }

    public function test_a_user_refused_by_the_view_audit_gate_gets_neither_the_journal_nor_its_link(): void
    {
        // the gate decides who reads the audit trail: narrowed here to nobody
        Gate::define('viewAudit', fn (User $user): bool => false);
        $this->actingAs(User::factory()->create());

        $this->get(route('history'))->assertForbidden();
        $this->get(route('home'))->assertOk()->assertDontSee('Audit History')->assertDontSee('Audit Viewer');
    }

    public function test_an_action_on_several_models_is_one_line(): void
    {
        $author = Author::factory()->create(['name' => 'Alice Martin']);
        DB::transaction(function () use ($author): void {
            $post = Post::factory()->for($author)->create(['title' => 'Together']);
            $post->tags()->attach(Tag::factory()->create(['name' => 'together']));
            Comment::factory()->for($post)->create();
        });

        $response = $this->actingAs(User::factory()->create())->get(route('history'))->assertOk();

        $this->assertSame(2, $this->actionCount($response));
        $this->assertSame([['App\Models\Comment', 'App\Models\Post', 'App\Models\Tag'], ['App\Models\Author']], $this->actionEntities($response));
        $this->assertPageReads($response, 'Audit History', 'drafted the post “Together”', 'created author “Alice Martin”');
    }

    public function test_the_actions_are_read_by_pages_of_25(): void
    {
        Author::factory()->create();
        $tags = Tag::factory()->count(26)->create();
        $this->actingAs(User::factory()->create());

        // the filter is kept from page to page
        $first = $this->get(route('history', ['model' => 'App-Models-Tag']))->assertOk()->assertDontSee('← Newest');
        $this->assertSame(25, $this->actionCount($first));
        $this->assertPageReads($first, 'created tag “'.$tags->last()->name.'”');
        preg_match('/href="([^"]*after=[^"]*)" class="[^"]*" rel="next"/', (string) $first->getContent(), $older);
        $this->assertNotEmpty($older);

        $second = $this->get(html_entity_decode($older[1]))->assertOk()->assertSee('← Newest')->assertDontSee('rel="next"', false);
        $this->assertSame(1, $this->actionCount($second));
        $this->assertPageReads($second, 'created tag “'.$tags->first()->name.'”');
    }

    public function test_the_actions_are_filtered_by_model(): void
    {
        Author::factory()->create();
        Tag::factory()->create();

        $response = $this->actingAs(User::factory()->create())->get(route('history', ['model' => 'App-Models-Tag']))->assertOk();

        $this->assertSame([['App\Models\Tag']], $this->actionEntities($response));
        $response->assertSee('<option value="App-Models-Tag" selected>Tag</option>', false)
            ->assertSee(e(route('auditor.export', ['entity' => 'App-Models-Tag', 'format' => 'csv'])), false);

        // an unknown model reads them all
        $this->assertSame(2, $this->actionCount($this->get(route('history', ['model' => 'User']))->assertOk()));
    }

    public function test_an_invalid_cursor_is_refused(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('history', ['after' => 'nope']))->assertBadRequest();
        $this->get(route('history', ['after' => ['nope']]))->assertBadRequest();
        $this->get(route('history', ['model' => ['App-Models-Tag']]))->assertBadRequest();
    }

    public function test_a_page_left_empty_leads_back_to_the_newest_actions(): void
    {
        $tags = Tag::factory()->count(26)->create();
        $this->actingAs(User::factory()->create());
        preg_match('/href="([^"]*after=[^"]*)" class="[^"]*" rel="next"/', (string) $this->get(route('history'))->getContent(), $older);
        // the oldest action is pruned in the meantime
        DB::table('tags_audit')->where('object_id', (string) $tags->first()->id)->delete();

        $this->get(html_entity_decode($older[1]))
            ->assertOk()
            ->assertSee('No audit entries found.')
            ->assertDontSee('to load the demo data')
            ->assertSee('← Newest');
    }

    public function test_the_technical_details_are_for_administrators_only(): void
    {
        Tag::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('history'))->assertDontSee('data-dh-auditor-details', false);
        $this->actingAs(User::factory()->admin()->create())->get(route('history'))->assertSee('data-dh-auditor-details', false);
    }

    public function test_the_export_link_streams_the_entries_of_the_model(): void
    {
        $tag = Tag::factory()->create(['name' => 'exported']);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('auditor.export', ['entity' => 'App-Models-Tag', 'format' => 'csv']))
            ->assertOk();

        $this->assertStringContainsString('exported', $response->streamedContent());
        $this->assertStringContainsString((string) $tag->id, $response->streamedContent());
    }

    private function actionCount(TestResponse $response): int
    {
        return substr_count((string) $response->getContent(), 'data-dh-auditor-action=');
    }

    /**
     * @return list<list<string>> the models of each action, sorted
     */
    private function actionEntities(TestResponse $response): array
    {
        preg_match_all('/data-dh-auditor-entities="([^"]*)"/', (string) $response->getContent(), $matches);

        return array_map(function (string $entities): array {
            $list = explode(' ', html_entity_decode($entities));
            sort($list);

            return $list;
        }, $matches[1]);
    }
}
