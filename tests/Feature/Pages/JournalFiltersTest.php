<?php

namespace Tests\Feature\Pages;

use App\Enums\PostStatus;
use App\Enums\UserRole;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use DH\AuditorLaravel\Testing\InteractsWithAudits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The filters of /history on what an entry records (auditor 5.2) and the counts of the last 30 days.
 */
class JournalFiltersTest extends TestCase
{
    use InteractsWithAudits, RefreshDatabase;

    public function test_the_actions_are_filtered_by_origin(): void
    {
        $reader = User::factory()->create();
        // made outside of any request: "system"
        Tag::factory()->create(['name' => 'quiet']);
        $this->actingAs($reader);
        $this->renameTag(Tag::factory()->create(['name' => 'web']), 'renamed on the web');

        $response = $this->get(route('history', ['origin' => 'http']))->assertOk();

        $this->assertPageReads($response, '1 action', 'renamed on the web');
        $this->assertPageDoesNotRead($response, '“quiet”');
        $this->assertMatchesRegularExpression('/<option value="http"\s+selected/', (string) $response->getContent());
    }

    public function test_the_actions_of_the_guests_are_found(): void
    {
        $reader = User::factory()->create();
        // created while signed in: blamed on the reader
        $this->actingAs($reader);
        $tag = Tag::factory()->create(['name' => 'shared']);
        $this->renameTag($tag, 'by a reader');
        $this->post(route('logout'));
        $this->renameTag($tag, 'by a guest');

        $response = $this->actingAs($reader)->get(route('history', ['who' => 'anonymous']))->assertOk();

        $this->assertPageReads($response, '1 action', '“by a guest”');
        $this->assertPageDoesNotRead($response, '“by a reader”');
    }

    public function test_the_actions_made_while_acting_as_another_user_are_found(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
        User::factory()->create(['name' => 'Editor User', 'email' => 'editor@blog.com', 'role' => UserRole::Editor]);
        $tag = Tag::factory()->create(['name' => 'acted']);
        $this->actingAs($admin);
        $this->renameTag($tag, 'by the admin');

        // the "Act as Editor" button of the navigation bar
        $this->post(route('impersonation.start', 'editor@blog.com'))->assertRedirect(route('home'));
        $this->assertPageReads($this->get(route('home')), 'Acting as Editor User', 'Stop');
        $this->renameTag($tag, 'as the editor');
        $this->post(route('impersonation.stop'))->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($admin);
        $this->assertPageDoesNotRead($this->get(route('home')), 'Acting as');

        $update = $this->getAuditEntries($tag, type: 'update')[0];
        $this->assertSame('editor@blog.com', $update->username);
        $this->assertSame('admin@example.com', $update->impersonator['username'] ?? null);

        $response = $this->get(route('history', ['who' => 'impersonated']))->assertOk();
        $this->assertPageReads($response, '1 action', '“as the editor”');
        $this->assertPageDoesNotRead($response, '“by the admin”');
    }

    public function test_the_actions_are_found_by_the_value_they_set(): void
    {
        $archived = Post::factory()->create(['title' => 'Old news', 'status' => PostStatus::Published]);
        Post::factory()->create(['title' => 'Fresh news', 'status' => PostStatus::Published]);
        $archived->update(['status' => PostStatus::Archived]);

        $response = $this->actingAs(User::factory()->create())->get(route('history', ['field' => 'status', 'value' => 'archived']))->assertOk();

        $this->assertPageReads($response, '1 action', 'moved “Old news” from Published to Archived');
        $this->assertPageDoesNotRead($response, 'Fresh news');
    }

    public function test_the_actions_are_found_by_the_route_that_made_them(): void
    {
        $tag = Tag::factory()->create(['name' => 'routed']);
        $this->actingAs(User::factory()->create());
        $this->renameTag($tag, 'from the form');

        // the extra data of the entries hold the route of the request (extra_data_provider)
        $this->assertSame(['route' => 'tags.update'], $this->getAuditEntries($tag, type: 'update')[0]->extraData);

        $response = $this->get(route('history', ['route' => 'tags.update']))->assertOk();
        $this->assertPageReads($response, '1 action', '“from the form”');
        $this->assertPageDoesNotRead($response, 'created tag');
    }

    public function test_the_filters_are_kept_from_page_to_page_and_in_the_counts(): void
    {
        // one by one: 26 actions
        for ($i = 0; $i < 26; $i++) {
            Tag::factory()->create();
        }
        Post::factory()->create();

        $response = $this->actingAs(User::factory()->create())->get(route('history', ['model' => 'App-Models-Tag', 'origin' => 'system']))->assertOk();

        // 26 actions, 26 entries, all today
        $this->assertPageReads($response, '26 actions · 26 entries in the last 30 days', 'Tag 26 / 26');
        $this->assertMatchesRegularExpression('/data-actions="26"><\/li>\s*<\/ol>/', (string) $response->getContent());
        $this->assertSame(1, preg_match('/<a href="([^"]+)"[^>]*rel="next"/', (string) $response->getContent(), $older));
        $this->assertStringContainsString('model=App-Models-Tag', html_entity_decode($older[1]));
        $this->assertStringContainsString('origin=system', html_entity_decode($older[1]));
    }

    public function test_the_counts_leave_out_the_actions_older_than_30_days(): void
    {
        $old = Tag::factory()->create(['name' => 'ancient']);
        Tag::factory()->create(['name' => 'recent']);
        DB::table('tags_audit')->where('object_id', (string) $old->id)->update(['created_at' => now()->subDays(40)->format('Y-m-d H:i:s.u')]);

        $response = $this->actingAs(User::factory()->create())->get(route('history', ['model' => 'App-Models-Tag']))->assertOk();

        // the journal lists both, the counts only the recent one
        $this->assertPageReads($response, '1 action · 1 entry in the last 30 days', '“recent”', '“ancient”');
    }

    public function test_a_value_is_searched_as_typed(): void
    {
        $post = Post::factory()->create(['title' => 'Plain']);
        $post->update(['title' => ' Padded ']);

        $this->actingAs(User::factory()->create());

        $this->assertPageReads($this->get(route('history', ['field' => 'title', 'value' => ' Padded '])), '1 action');
        $this->assertPageReads($this->get(route('history', ['field' => 'title', 'value' => 'Padded'])), '0 actions');
    }

    public function test_the_counts_are_shown_on_the_first_page_only(): void
    {
        for ($i = 0; $i < 26; $i++) {
            Tag::factory()->create();
        }
        $this->actingAs(User::factory()->create());

        $first = $this->get(route('history'))->assertOk();
        $this->assertSame(1, preg_match('/<a href="([^"]+)"[^>]*rel="next"/', (string) $first->getContent(), $older));

        $this->assertPageReads($first, 'in the last 30 days');
        $this->assertPageDoesNotRead($this->get(html_entity_decode($older[1]))->assertOk(), 'in the last 30 days');
    }

    public function test_filters_the_form_cannot_send_are_refused(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([['origin' => 'mars'], ['origin' => ['http']], ['origin' => 'messenger'], ['who' => 'everybody'], ['field' => 'status'], ['value' => 'archived'], ['field' => 'st"atus', 'value' => 'x']] as $query) {
            $this->get(route('history', $query))->assertStatus(400);
        }
    }

    private function renameTag(Tag $tag, string $name): TestResponse
    {
        return $this->put(route('tags.update', $tag), ['name' => $name, 'color' => $tag->color])->assertRedirect(route('tags.index'));
    }
}
