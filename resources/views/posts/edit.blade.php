<x-layouts.app :title="'Edit '.$post->title">
    <a href="{{ route('posts.show', $post) }}" class="back-link">← {{ $post->title }}</a>

    <div class="max-w-3xl">
        <h1 class="page-title mb-6">Edit Post</h1>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('posts.update', $post) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    @include('posts._form')
                    <hr class="divider">
                    <div class="flex gap-3">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <a href="{{ route('posts.show', $post) }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
