<x-layouts.app :title="$post->title" audit-styles>
    <a href="{{ route('posts.index') }}" class="back-link">← All Posts</a>

    <div class="grid grid-main-aside">
        <div class="space-y-6">
            <article class="card">
                <div class="card-body">
                    <div class="post-header">
                        <div class="flex-1">
                            <div class="flex flex-wrap gap-1 mb-3">
                                @foreach ($post->tags as $tag)
                                    <x-tag-chip :tag="$tag" />
                                @endforeach
                            </div>
                            <h1 class="post-title">{{ $post->title }}</h1>
                            <div class="post-meta">
                                @if ($post->author)
                                    <span>by <a href="{{ route('authors.show', $post->author) }}" class="text-primary font-medium">{{ $post->author->name }}</a>
                                    @if ($post->coauthor)
                                        &amp; <a href="{{ route('authors.show', $post->coauthor) }}" class="text-primary font-medium">{{ $post->coauthor->name }}</a>
                                    @endif
                                    </span>
                                @endif
                                <x-status-badge :status="$post->status" />
                            </div>
                        </div>
                        <div class="flex gap-2">
                            {{-- two actions attributed to the agent, for the signed-in user (App\Assistant\EditorialAssistant) --}}
                            @if (auth()->check() && $post->status === App\Enums\PostStatus::Draft)
                                <form method="POST" action="{{ route('posts.assistant', $post) }}" class="inline-form">
                                    @csrf
                                    <button type="submit" class="btn btn-secondary btn-sm" title="A script stands in for the AI agent: it writes the summary and publishes the post">Ask the assistant to publish</button>
                                </form>
                            @endif
                            <a href="{{ route('posts.edit', $post) }}" class="btn btn-secondary btn-sm">Edit</a>
                            <form method="POST" action="{{ route('posts.destroy', $post) }}" data-confirm="Delete post?" class="inline-form">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </div>
                    <hr class="divider">
                    <div class="post-body">{!! nl2br(e($post->body)) !!}</div>
                </div>
            </article>

            <div class="card">
                <div class="card-header">Comments ({{ $post->comments->count() }})</div>
                <div class="card-body">
                    @if ($post->comments->isEmpty())
                        <p class="text-muted text-sm mb-6">No comments yet.</p>
                    @else
                        <div class="space-y-3 mb-6">
                            @foreach ($post->comments as $comment)
                                <div class="card comment">
                                    <div class="card-body">
                                        <div class="flex items-center justify-between mb-2">
                                            <span class="comment-author">{{ $comment->author_name }}</span>
                                            <div class="flex items-center gap-3">
                                                <span class="text-muted text-xs">{{ $comment->created_at?->format('M d, H:i') }}</span>
                                                <form method="POST" action="{{ route('comments.destroy', $comment) }}" data-confirm="Delete comment?" class="inline-form">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-xs" aria-label="Delete comment">×</button>
                                                </form>
                                            </div>
                                        </div>
                                        <p class="comment-body">{{ $comment->body }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <hr class="divider">
                    <p class="form-heading">Add a comment</p>
                    <form method="POST" action="{{ route('posts.comments.store', $post) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="author_name" class="form-label form-label-sm">Your name</label>
                            <input type="text" id="author_name" name="author_name" value="{{ old('author_name') }}" class="form-input" required>
                            @error('author_name')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="comment_body" class="form-label form-label-sm">Comment</label>
                            <textarea id="comment_body" name="body" rows="3" class="form-textarea" required>{{ old('body') }}</textarea>
                            @error('body')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Post Comment</button>
                    </form>
                </div>
            </div>

            {{-- History of the post and of its comments (#[AuditRoot('post')] on Comment), told as phrases --}}
            <x-audit-history :model="$post" title="History of this post" />
        </div>

        <div>
            <x-last-changes :model="$post" :fields="['title', 'status', 'author_id', 'body']" />
        </div>
    </div>
</x-layouts.app>
