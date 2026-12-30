<x-layouts.app :title="$author->name" audit-styles>
    <a href="{{ route('authors.index') }}" class="back-link">← Authors</a>

    <div class="grid grid-main-aside">
        <div class="space-y-6">
            <div class="card">
                <div class="card-body">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h1 class="author-title">{{ $author->name }}</h1>
                            <p class="text-primary text-sm author-email">{{ $author->email }}</p>
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ route('authors.edit', $author) }}" class="btn btn-secondary btn-sm">Edit</a>
                            <form method="POST" action="{{ route('authors.destroy', $author) }}" data-confirm="Delete {{ $author->name }}?" class="inline-form">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </div>
                    @if ($author->bio)
                        <p class="author-bio">{!! nl2br(e($author->bio)) !!}</p>
                    @else
                        <p class="text-muted italic m-0">No bio yet.</p>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header flex items-center justify-between">
                    <span>Posts ({{ $author->posts->count() }})</span>
                    {{-- one UPDATE of the query builder, audited by the "direct_queries" option of Post --}}
                    @if ($author->posts->contains->isPublished())
                        <form method="POST" action="{{ route('authors.archive-posts', $author) }}" data-confirm="Archive the published posts of {{ $author->name }}?" class="inline-form">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-xs">Archive the published posts</button>
                        </form>
                    @endif
                </div>
                @if ($author->posts->isEmpty())
                    <div class="card-body text-muted text-sm">No posts yet.</div>
                @else
                    <div>
                        @foreach ($author->posts as $post)
                            <div class="list-row">
                                <a href="{{ route('posts.show', $post) }}" class="text-primary text-sm font-medium">{{ $post->title }}</a>
                                <x-status-badge :status="$post->status" />
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-4">
            <x-last-changes :model="$author" :fields="['name', 'email', 'bio']" />
        </div>
    </div>

    {{-- History of the author, of their posts (#[AuditRoot('author')] on Post) and of the comments on them
         (#[AuditRoot('post.author')] on Comment) --}}
    <div class="mt-6">
        <x-audit-history :model="$author" :title="'History of '.$author->name.' and their posts'" :limit="40" />
    </div>
</x-layouts.app>
