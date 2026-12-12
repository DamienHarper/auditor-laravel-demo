<x-layouts.app title="Audit History" audit-styles>
    <div class="page-heading">
        <div>
            <h1 class="page-title">Audit History</h1>
            <p class="page-subtitle">Every action on the blog, one line per transaction, told as a phrase</p>
        </div>
        @if (Route::has('auditor.index'))
            <a href="{{ route('auditor.index') }}" class="btn btn-secondary btn-sm" target="_blank">Native viewer →</a>
        @endif
    </div>

    <div class="toolbar">
        <form method="GET" action="{{ route('history') }}" class="flex flex-wrap gap-3">
            <select name="model" class="form-select w-auto" aria-label="Model">
                <option value="">All models</option>
                @foreach ($models as $key => $name)
                    <option value="{{ $key }}" @selected($model === $key)>{{ $name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            @if ($model)
                <a href="{{ route('history') }}" class="btn btn-ghost btn-sm">Clear</a>
            @endif
        </form>
        @if (Route::has('auditor.export'))
            {{-- the export of auditor-laravel: every entry of the model (or of all of them), streamed --}}
            <div class="flex items-center gap-2">
                <span class="text-muted text-xs">Export</span>
                @foreach (['csv' => 'CSV', 'ndjson' => 'NDJSON'] as $format => $label)
                    <a href="{{ route('auditor.export', array_filter(['entity' => $model, 'format' => $format])) }}" class="btn btn-ghost btn-xs">{{ $label }}</a>
                @endforeach
            </div>
        @endif
    </div>

    @if ($rows === [])
        <div class="card empty-state">
            <p>No audit entries found.</p>
            @if ($isFirstPage && ! $model)
                <p class="text-muted text-xs mt-2">Run <span class="code-inline">php artisan migrate:fresh --seed</span> to load the demo data.</p>
            @endif
        </div>
    @else
        {{-- data-dh-auditor-history: the scope of the reset of the viewer stylesheet --}}
        <section class="card journal" data-dh-auditor-history="">
            <ol class="dh:divide-y dh:divide-dh-border">
                @foreach ($rows as $row)
                    @include('auditor::history.row', ['row' => $row, 'root' => null, 'dateFormat' => 'datetime', 'shorten' => 2, 'details' => $details, 'showAuthor' => true])
                @endforeach
            </ol>
        </section>
    @endif

    @if (! $isFirstPage || $olderCursor)
        <div class="pager">
            @if (! $isFirstPage)
                <a href="{{ route('history', array_filter(['model' => $model])) }}" class="btn btn-secondary btn-sm">← Newest</a>
            @else
                <span></span>
            @endif
            @if ($olderCursor)
                <a href="{{ route('history', array_filter(['model' => $model, 'after' => $olderCursor])) }}" class="btn btn-secondary btn-sm" rel="next">Older →</a>
            @endif
        </div>
    @endif
</x-layouts.app>
