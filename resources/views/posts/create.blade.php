<x-layouts.app title="New Post">
    <a href="{{ route('posts.index') }}" class="back-link">← Posts</a>

    <div class="max-w-3xl">
        <h1 class="page-title mb-6">New Post</h1>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('posts.store') }}" class="space-y-4">
                    @csrf
                    @include('posts._form')
                    <hr class="divider">
                    <div class="flex gap-3">
                        <button type="submit" class="btn btn-primary">Create Post</button>
                        <a href="{{ route('posts.index') }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
