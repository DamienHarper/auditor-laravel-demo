<x-layouts.app :title="'Edit '.$tag->name">
    <a href="{{ route('tags.index') }}" class="back-link">← Tags</a>

    <div class="max-w-md">
        <h1 class="page-title mb-6">Edit Tag</h1>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('tags.update', $tag) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    @include('tags._form')
                    <hr class="divider">
                    <div class="flex gap-3">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <a href="{{ route('tags.index') }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
