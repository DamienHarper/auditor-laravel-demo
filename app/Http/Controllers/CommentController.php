<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommentRequest;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;

class CommentController extends Controller
{
    public function store(CommentRequest $request, Post $post): RedirectResponse
    {
        $post->comments()->create($request->validated());

        return to_route('posts.show', $post)->with('success', 'Comment added.');
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        $comment->delete();

        return to_route('posts.show', $comment->post_id)->with('success', 'Comment deleted.');
    }
}
