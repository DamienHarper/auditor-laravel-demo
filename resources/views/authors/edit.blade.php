<x-layouts.app :title="'Edit '.$author->name">
    <a href="{{ route('authors.show', $author) }}" class="back-link">← {{ $author->name }}</a>

    <div class="max-w-2xl">
        <h1 class="page-title mb-6">Edit Author</h1>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('authors.update', $author) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    @include('authors._form')
                    <hr class="divider">
                    <div class="flex gap-3">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <a href="{{ route('authors.show', $author) }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
