<?php

namespace App\Http\Controllers;

use App\Assistant\EditorialAssistant;
use App\Enums\PostStatus;
use App\Http\Requests\PostRequest;
use App\Models\Author;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(): View
    {
        return view('posts.index', [
            'posts' => Post::query()->with(['author', 'tags'])->withCount('comments')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('posts.create', $this->formData(new Post));
    }

    public function store(PostRequest $request): RedirectResponse
    {
        // one transaction: the post and its tags are one action of the audit trail
        DB::transaction(function () use ($request): void {
            Post::create($request->safe()->except('tags'))->tags()->sync($request->tagIds());
        });

        return to_route('posts.index')->with('success', 'Post created successfully.');
    }

    public function show(Post $post): View
    {
        $post->load(['author', 'coauthor', 'tags', 'comments' => fn ($query) => $query->orderBy('id')]);

        return view('posts.show', ['post' => $post]);
    }

    public function edit(Post $post): View
    {
        return view('posts.edit', $this->formData($post));
    }

    public function update(PostRequest $request, Post $post): RedirectResponse
    {
        DB::transaction(function () use ($request, $post): void {
            $post->update($request->safe()->except('tags'));
            $post->tags()->sync($request->tagIds());
        });

        return to_route('posts.show', $post)->with('success', 'Post updated.');
    }

    /**
     * The assistant finishes the post for the signed-in user (App\Assistant\EditorialAssistant).
     */
    public function assistant(Post $post, EditorialAssistant $assistant): RedirectResponse
    {
        if ($post->status !== PostStatus::Draft) {
            return to_route('posts.show', $post)->with('error', 'The assistant only finishes drafts.');
        }

        $assistant->finish(collect([$post]));

        return to_route('posts.show', $post)->with('success', 'The scripted assistant finished the post: its history shows what it changed.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $post->delete();

        return to_route('posts.index')->with('success', 'Post deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Post $post): array
    {
        return [
            'post' => $post,
            'statuses' => PostStatus::cases(),
            'authors' => Author::query()->orderBy('name')->get(),
            'tags' => Tag::query()->orderBy('name')->get(),
        ];
    }
}
