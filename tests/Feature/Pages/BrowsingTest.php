<?php

namespace Tests\Feature\Pages;

use App\Enums\PostStatus;
use App\Models\Author;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The pages of the blog, read by a guest and by signed-in users: the histories and last changes of the models are only
 * shown to users granted their "view" role, the technical details of the actions to administrators.
 */
class BrowsingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_lists_the_published_posts_only(): void
    {
        Post::factory()->published()->create(['title' => 'Published one']);
        Post::factory()->create(['title' => 'Still a draft']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Published one')
            ->assertDontSee('Still a draft');
    }

    public function test_every_listing_and_form_opens_to_a_guest(): void
    {
        $post = Post::factory()->create();
        $author = Author::factory()->create();
        $tag = Tag::factory()->create();

        foreach ([
            route('posts.index'), route('posts.create'), route('posts.edit', $post),
            route('authors.index'), route('authors.create'), route('authors.edit', $author),
            route('tags.index'), route('tags.create'), route('tags.edit', $tag),
            route('login'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_a_guest_is_invited_to_sign_in_instead_of_reading_the_history(): void
    {
        $post = Post::factory()->create(['title' => 'Guest view']);

        $response = $this->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Guest view')
            ->assertDontSee('data-dh-auditor-history', false)
            ->assertDontSee('set at creation')
            ->assertDontSee('Audit History')
            ->assertDontSee('Audit Viewer');
        // one invitation for the history, one for the last changes
        $this->assertSame(2, substr_count((string) $response->getContent(), 'Sign in</a> to see who changed what.'));
    }

    public function test_a_signed_in_user_reads_the_history_of_a_post_and_of_its_comments(): void
    {
        $post = Post::factory()->create(['title' => 'Read me']);
        Comment::factory()->for($post)->create(['author_name' => 'Jane']);
        $post->update(['status' => PostStatus::Published]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('data-dh-auditor-history', false)
            ->assertSee('Audit History')
            ->assertSee('Audit Viewer')
            ->assertDontSee('to see who changed what.');
        // newest first, with the phrases of lang/vendor/auditor/en/history.php
        $this->assertPageReads($response, 'History of this post', 'moved “Read me” from Draft to Published', 'posted Jane’s comment', 'drafted the post “Read me”');
    }

    public function test_the_tags_of_a_post_read_with_their_names(): void
    {
        $post = Post::factory()->create(['title' => 'Read me']);
        [$php, $laravel] = Tag::factory()->count(2)->sequence(['name' => 'php'], ['name' => 'laravel'])->create();
        // one action each, as the forms of the blog do
        DB::transaction(fn () => $post->tags()->attach([$php->id, $laravel->id]));
        DB::transaction(fn () => $post->tags()->detach($php));

        $response = $this->actingAs(User::factory()->create())->get(route('posts.show', $post))->assertOk();

        // the pivot entries name their relation and their tag (lang/vendor/auditor/en/history.php)
        $this->assertPageReads($response, 'untagged php from “Read me”', 'tagged “Read me” with php and laravel');
    }

    public function test_the_last_changes_of_a_post_name_who_changed_each_field(): void
    {
        $user = User::factory()->create(['email' => 'editor@example.com']);
        $post = Post::factory()->create();
        $this->actingAs($user);
        $post->update(['title' => 'Retitled']);

        $this->assertPageReads(
            $this->get(route('posts.show', $post))->assertOk(),
            'Last changes', 'Title changed by editor@example.com, just now', 'Status set at creation by System', 'Author set at creation by System',
        );
    }

    public function test_the_last_changes_tell_a_cleared_field(): void
    {
        $author = Author::factory()->create();
        $post = Post::factory()->for($author)->create();
        $author->delete();

        $this->assertPageReads(
            $this->actingAs(User::factory()->create())->get(route('posts.show', $post))->assertOk(),
            'Author cleared by System',
        );
    }

    public function test_the_technical_details_of_the_actions_are_for_administrators_only(): void
    {
        $post = Post::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('posts.show', $post))
            ->assertDontSee('data-dh-auditor-details', false);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('posts.show', $post))
            ->assertSee('data-dh-auditor-details', false);
    }

    public function test_the_history_of_an_author_takes_in_their_posts(): void
    {
        $author = Author::factory()->create(['name' => 'Alice Martin']);
        Post::factory()->for($author)->create(['title' => 'By Alice']);

        $this->assertPageReads(
            $this->actingAs(User::factory()->create())->get(route('authors.show', $author))->assertOk(),
            'History of Alice Martin and their posts', 'drafted the post “By Alice”', 'created author “Alice Martin”',
        );
    }

    public function test_the_demo_data_reads_with_the_labels_and_phrases_of_the_demo(): void
    {
        $this->seed();
        $this->actingAs(User::query()->where('email', 'viewer@blog.com')->sole());
        $post = Post::query()->whereNotNull('coauthor_id')->whereNotNull('excerpt')->orderBy('id')->firstOrFail();

        // the keys of the authors are told by their names (#[DiffLabel]), the excerpt by its label (fields.php)
        $this->assertPageReads(
            $this->get(route('posts.show', $post))->assertOk(),
            'invited '.$post->coauthor?->name.' as co-author',
            // a long summary is "edited", a short one "set" with its value
            'Summary', 'and moved “',
            'assigned '.$post->author?->name.' as author',
        );
        // the tags recorded by audit:snapshot, then the colour named by TagColorLabelResolver
        $this->assertPageReads(
            $this->get(route('auditor.index'))->assertOk(),
            'changed Colour of tag “php”: Violet → Purple',
            'recorded the initial state of 15 tags',
        );
    }
}
