<x-layouts.app title="Posts">
    <div class="page-heading">
        <div>
            <h1 class="page-title">All Posts</h1>
            <p class="page-subtitle">{{ $posts->count() }} {{ Str::plural('post', $posts->count()) }}</p>
        </div>
        <a href="{{ route('posts.create') }}" class="btn btn-primary">+ New Post</a>
    </div>

    @if ($posts->isEmpty())
        <div class="card empty-state"><p>No posts yet.</p></div>
    @else
        <div class="card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Status</th>
                        <th>Tags</th>
                        <th>Comments</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($posts as $post)
                        <tr>
                            <td><a href="{{ route('posts.show', $post) }}" class="table-title">{{ $post->title }}</a></td>
                            <td class="text-muted text-sm">{{ $post->author?->name ?? '—' }}</td>
                            <td><x-status-badge :status="$post->status" /></td>
                            <td>
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($post->tags as $tag)
                                        <x-tag-chip :tag="$tag" class="tag-chip-sm" />
                                    @endforeach
                                </div>
                            </td>
                            <td class="text-muted text-sm">{{ $post->comments_count }}</td>
                            <td class="text-right">
                                <div class="flex items-center gap-2 justify-end">
                                    <a href="{{ route('posts.edit', $post) }}" class="btn btn-ghost btn-xs">Edit</a>
                                    <form method="POST" action="{{ route('posts.destroy', $post) }}" data-confirm="Delete post?" class="inline-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
