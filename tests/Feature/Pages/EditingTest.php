<?php

namespace Tests\Feature\Pages;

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
 * The forms of the blog: each submission is one action of the audit trail, blamed on the signed-in user (or on
 * nobody for a guest), and the invalid ones change nothing.
 */
class EditingTest extends TestCase
{
    use InteractsWithAudits;
    use RefreshDatabase;

    public function test_a_post_and_its_tags_are_created_in_one_action_blamed_on_the_user(): void
    {
        $user = User::factory()->create(['email' => 'editor@example.com']);
        $author = Author::factory()->create();
        $tags = Tag::factory()->count(2)->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'A new post',
            'body' => 'Its body.',
            'status' => PostStatus::Draft->value,
            'author_id' => $author->id,
            'tags' => $tags->modelKeys(),
        ])->assertRedirect(route('posts.index'));

        $post = Post::query()->where('title', 'A new post')->sole();
        $this->assertEqualsCanonicalizing($tags->modelKeys(), $post->tags()->pluck('tags.id')->all());
        $entries = $this->getAuditEntries($post);
        $this->assertSame(['associate', 'associate', 'insert'], array_map(fn (Entry $entry): string => $entry->type, $entries));
        $this->assertCount(1, array_unique(array_map(fn (Entry $entry): ?string => $entry->transactionId, $entries)));
        $this->assertSame(['editor@example.com'], array_values(array_unique(array_map(fn (Entry $entry): ?string => $entry->username, $entries))));
    }

    public function test_the_ip_address_of_the_editor_is_recorded_anonymized(): void
    {
        $tag = Tag::factory()->create();

        $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.42'])
            ->put(route('tags.update', $tag), ['name' => 'renamed', 'color' => $tag->color])
            ->assertRedirect();

        // anonymize_ip in config/auditor.php
        $this->assertSame('192.168.1.0', $this->getAuditEntries($tag, type: 'update')[0]->ip);
    }

    public function test_a_guest_edits_a_post_anonymously(): void
    {
        $post = Post::factory()->create();
        $keep = Tag::factory()->create();
        $drop = Tag::factory()->create();
        $post->tags()->attach([$keep->id, $drop->id]);

        $this->put(route('posts.update', $post), [
            'title' => 'Retitled',
            'body' => $post->body,
            'status' => PostStatus::Published->value,
            'tags' => [$keep->id],
        ])->assertRedirect(route('posts.show', $post));

        $this->assertAuditFieldChanged($post, 'title', $post->title, 'Retitled');
        $this->assertAuditFieldChanged($post, 'status', PostStatus::Draft->value, PostStatus::Published->value);
        $this->assertSame([$keep->id], $post->tags()->pluck('tags.id')->all());
        $entries = $this->getAuditEntries($post);
        $this->assertSame(['dissociate', 'update'], array_map(fn (Entry $entry): string => $entry->type, array_slice($entries, 0, 2)));
        $this->assertSame($entries[0]->transactionId, $entries[1]->transactionId);
        $this->assertNull($entries[1]->username);
    }

    public function test_a_post_saved_from_the_browser_with_its_text_untouched_records_no_change(): void
    {
        $post = Post::factory()->create(['body' => "First paragraph.\n\nSecond paragraph.", 'excerpt' => null]);

        // a <textarea> submits its line breaks as "\r\n", and an empty field as an empty string
        $this->put(route('posts.update', $post), [
            'title' => $post->title,
            'excerpt' => '',
            'body' => "First paragraph.\r\n\r\nSecond paragraph.",
            'status' => $post->status->value,
        ])->assertRedirect(route('posts.show', $post));

        $this->assertSame("First paragraph.\n\nSecond paragraph.", $post->refresh()->body);
        $this->assertNull($post->excerpt);
        $this->assertAuditCount(0, $post, type: 'update');
    }

    public function test_the_line_breaks_of_a_new_comment_are_stored_as_line_feeds(): void
    {
        $post = Post::factory()->create();

        $this->post(route('posts.comments.store', $post), ['author_name' => 'Jane', 'body' => "Nice.\r\nVery nice.\rThanks."])
            ->assertRedirect(route('posts.show', $post));

        $this->assertSame("Nice.\nVery nice.\nThanks.", $post->comments()->sole()->body);
    }

    public function test_an_invalid_post_is_refused(): void
    {
        $author = Author::factory()->create();
        $tag = Tag::factory()->create();

        $this->from(route('posts.create'))->post(route('posts.store'), [
            'title' => 'Two hats',
            'body' => 'Body.',
            'status' => 'pending',
            'author_id' => $author->id,
            'coauthor_id' => $author->id,
            'tags' => [$tag->id, $tag->id, 999],
        ])->assertRedirect(route('posts.create'))->assertSessionHasErrors(['status', 'coauthor_id', 'tags.0', 'tags.2']);

        $this->assertDatabaseMissing('posts', ['title' => 'Two hats']);

        // tags that are not a list are refused, and the form shows them again
        $this->followingRedirects()
            ->from(route('posts.create'))
            ->post(route('posts.store'), ['title' => 'Not a list', 'body' => 'Body.', 'status' => 'draft', 'tags' => 'php'])
            ->assertOk()
            ->assertSee('The tags field must be an array.');
    }

    public function test_deleting_a_post_deletes_its_comments(): void
    {
        $post = Post::factory()->create();
        Comment::factory()->for($post)->create();

        $this->delete(route('posts.destroy', $post))->assertRedirect(route('posts.index'));

        $this->assertModelMissing($post);
        $this->assertDatabaseCount('comments', 0);
        $this->assertAuditCount(1, $post, type: 'remove');
    }

    public function test_comments_are_added_and_deleted_from_the_post_page(): void
    {
        $post = Post::factory()->create();

        $this->post(route('posts.comments.store', $post), ['author_name' => 'Jane', 'body' => 'Nice.'])
            ->assertRedirect(route('posts.show', $post));
        $comment = $post->comments()->sole();
        $this->assertAuditCount(1, $comment, type: 'insert');

        $this->delete(route('comments.destroy', $comment))->assertRedirect(route('posts.show', $post));
        $this->assertModelMissing($comment);
        $this->assertAuditCount(1, $comment, type: 'remove');

        $this->post(route('posts.comments.store', $post), ['author_name' => '', 'body' => ''])
            ->assertSessionHasErrors(['author_name', 'body']);
    }

    public function test_authors_are_created_updated_and_deleted(): void
    {
        $this->post(route('authors.store'), ['name' => 'Alice', 'email' => 'alice@example.com'])
            ->assertRedirect(route('authors.index'));
        $author = Author::query()->where('email', 'alice@example.com')->sole();

        $this->put(route('authors.update', $author), ['name' => 'Alice Martin', 'email' => 'alice@example.com', 'bio' => 'Writes.'])
            ->assertRedirect(route('authors.show', $author));
        $this->assertAuditFieldChanged($author, 'name', 'Alice', 'Alice Martin');

        $this->post(route('authors.store'), ['name' => 'Copy', 'email' => 'alice@example.com'])
            ->assertSessionHasErrors('email');

        $this->delete(route('authors.destroy', $author))->assertRedirect(route('authors.index'));
        $this->assertModelMissing($author);
        $this->assertAuditCount(1, $author, type: 'remove');
    }

    public function test_tags_are_created_updated_and_deleted(): void
    {
        $this->post(route('tags.store'), ['name' => 'testing', 'color' => '#3b82f6'])
            ->assertRedirect(route('tags.index'));
        $tag = Tag::query()->where('name', 'testing')->sole();

        $this->put(route('tags.update', $tag), ['name' => 'testing', 'color' => '#9333ea'])
            ->assertRedirect(route('tags.index'));
        $this->assertAuditFieldChanged($tag, 'color', ['value' => '#3b82f6', 'label' => 'Blue'], ['value' => '#9333ea', 'label' => 'Purple']);

        $this->post(route('tags.store'), ['name' => 'testing', 'color' => 'blue'])
            ->assertSessionHasErrors(['name', 'color']);
        // a colour is stored as #rrggbb, the keys of TagColorLabelResolver
        $this->post(route('tags.store'), ['name' => 'short', 'color' => '#abc'])
            ->assertSessionHasErrors('color');

        $this->delete(route('tags.destroy', $tag))->assertRedirect(route('tags.index'));
        $this->assertModelMissing($tag);
    }
}
