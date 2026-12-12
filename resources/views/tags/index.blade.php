<x-layouts.app title="Tags">
    <div class="page-heading">
        <div>
            <h1 class="page-title">Tags</h1>
            <p class="page-subtitle">{{ $tags->count() }} {{ Str::plural('tag', $tags->count()) }}</p>
        </div>
        <a href="{{ route('tags.create') }}" class="btn btn-primary">+ New Tag</a>
    </div>

    @if ($tags->isEmpty())
        <div class="card empty-state"><p>No tags yet.</p></div>
    @else
        <div class="grid grid-cards-4">
            @foreach ($tags as $tag)
                <div class="card card-hover">
                    <div class="card-body">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="swatch" style="background: {{ $tag->color }}; box-shadow: 0 2px 8px {{ $tag->color }}55"></div>
                            <div>
                                <p class="tag-name">{{ $tag->name }}</p>
                                <p class="text-muted tag-color">{{ $tag->color }}</p>
                            </div>
                        </div>
                        <p class="text-muted text-xs mb-3">{{ $tag->posts_count }} {{ Str::plural('post', $tag->posts_count) }}</p>
                        <div class="flex gap-2">
                            <a href="{{ route('tags.edit', $tag) }}" class="btn btn-ghost btn-xs">Edit</a>
                            <form method="POST" action="{{ route('tags.destroy', $tag) }}" data-confirm="Delete tag {{ $tag->name }}?" class="inline-form">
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
