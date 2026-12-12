<x-layouts.app title="New Tag">
    <a href="{{ route('tags.index') }}" class="back-link">← Tags</a>

    <div class="max-w-md">
        <h1 class="page-title mb-6">New Tag</h1>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('tags.store') }}" class="space-y-4">
                    @csrf
                    @include('tags._form')
                    <hr class="divider">
                    <div class="flex gap-3">
                        <button type="submit" class="btn btn-primary">Create Tag</button>
                        <a href="{{ route('tags.index') }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
