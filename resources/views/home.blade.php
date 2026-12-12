<x-layouts.app title="Blog">
    <div class="page-heading">
        <div>
            <h1 class="page-title">Blog</h1>
            <p class="page-subtitle">Published posts</p>
        </div>
        <a href="{{ route('posts.create') }}" class="btn btn-primary">+ New Post</a>
    </div>

    @if ($posts->isEmpty())
        <div class="card empty-state">
            <p>No published posts yet.</p>
            <a href="{{ route('posts.create') }}" class="btn btn-primary mt-4">Create a post</a>
        </div>
    @else
        <div class="grid grid-cards-3">
            @foreach ($posts as $post)
                <article class="card card-hover card-column">
                    <div class="card-body flex-1">
                        <div class="flex flex-wrap gap-1 mb-3">
                            @foreach ($post->tags as $tag)
                                <x-tag-chip :tag="$tag" />
                            @endforeach
                        </div>
                        <h2 class="card-title"><a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a></h2>
                        <p class="card-excerpt line-clamp-3">{{ $post->excerpt ?? Str::limit($post->body, 150) }}</p>
                    </div>
                    <div class="card-footer">
                        <span>
                            @if ($post->author)
                                by <a href="{{ route('authors.show', $post->author) }}" class="text-primary font-medium">{{ $post->author->name }}</a>
                                @if ($post->coauthor)
                                    &amp; <a href="{{ route('authors.show', $post->coauthor) }}" class="text-primary font-medium">{{ $post->coauthor->name }}</a>
                                @endif
                            @else
                                No author
                            @endif
                        </span>
                        <span>{{ $post->created_at?->format('M d, Y') }}</span>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</x-layouts.app>
