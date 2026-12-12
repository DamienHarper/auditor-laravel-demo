<x-layouts.app title="Authors">
    <div class="page-heading">
        <div>
            <h1 class="page-title">Authors</h1>
            <p class="page-subtitle">{{ $authors->count() }} {{ Str::plural('author', $authors->count()) }}</p>
        </div>
        <a href="{{ route('authors.create') }}" class="btn btn-primary">+ New Author</a>
    </div>

    @if ($authors->isEmpty())
        <div class="card empty-state"><p>No authors yet.</p></div>
    @else
        <div class="grid grid-cards-3">
            @foreach ($authors as $author)
                <div class="card card-hover">
                    <div class="card-body">
                        <div class="flex items-center justify-between mb-2">
                            <div>
                                <h2 class="author-name">{{ $author->name }}</h2>
                                <p class="text-primary author-email">{{ $author->email }}</p>
                            </div>
                            <span class="badge badge-entity">{{ $author->posts_count }} {{ Str::plural('post', $author->posts_count) }}</span>
                        </div>
                        @if ($author->bio)
                            <p class="card-excerpt line-clamp-2 mt-2">{{ $author->bio }}</p>
                        @endif
                        <div class="flex gap-2 mt-4">
                            <a href="{{ route('authors.show', $author) }}" class="btn btn-secondary btn-xs">View</a>
                            <a href="{{ route('authors.edit', $author) }}" class="btn btn-ghost btn-xs">Edit</a>
                            <form method="POST" action="{{ route('authors.destroy', $author) }}" data-confirm="Delete {{ $author->name }}?" class="inline-form">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-layouts.app>
