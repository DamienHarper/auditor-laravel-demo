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
        <form method="GET" action="{{ route('history') }}" class="journal-filters">
            <select name="model" class="form-select" aria-label="Model">
                <option value="">All models</option>
                @foreach ($models as $key => $name)
                    <option value="{{ $key }}" @selected($model === $key)>{{ $name }}</option>
                @endforeach
            </select>
            <select name="origin" class="form-select" aria-label="Made from">
                <option value="">From anywhere</option>
                @foreach (App\Audit\JournalFilters::ORIGINS as $key => $label)
                    <option value="{{ $key }}" @selected($filters->origin === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="who" class="form-select" aria-label="Made by">
                <option value="">By anyone</option>
                @foreach (App\Audit\JournalFilters::WHO as $key => $label)
                    <option value="{{ $key }}" @selected($filters->who === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <input type="text" name="field" value="{{ $filters->field }}" class="form-input" placeholder="Field (status)" aria-label="Field changed">
            <input type="text" name="value" value="{{ $filters->value }}" class="form-input" placeholder="to value (archived)" aria-label="To value">
            <input type="text" name="route" value="{{ $filters->route }}" class="form-input" placeholder="Route (posts.update)" aria-label="Route">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            @if ($kept !== [])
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

    {{-- the counts of auditor 5.2 (AuditStatisticsInterface), with the same filters, on the first page --}}
    @if ($count)
    <section class="card activity" aria-label="Activity of the last 30 days">
        <div class="activity-totals">
            <p><strong>{{ $count->actions }}</strong> {{ Str::plural('action', $count->actions) }} · <strong>{{ $count->entries }}</strong> {{ Str::plural('entry', $count->entries) }} <span class="text-muted">in the last 30 days</span></p>
            <ul class="activity-entities">
                @foreach ($count->entities as $class => $counts)
                    <li>{{ class_basename($class) }} <span class="text-muted">{{ $counts['actions'] }} / {{ $counts['entries'] }}</span></li>
                @endforeach
            </ul>
        </div>
        @php
            $busiest = max([1, ...array_values($days)]);
        @endphp
        <ol class="activity-days" aria-label="Actions per day">
            @foreach ($days as $day => $actions)
                <li title="{{ $day }}: {{ $actions }}" style="--h: {{ round($actions / $busiest * 100) }}%" data-actions="{{ $actions }}"></li>
            @endforeach
        </ol>
    </section>
    @endif

    @if ($rows === [])
        <div class="card empty-state">
            <p>No audit entries found.</p>
            @if ($isFirstPage && $kept === [])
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
                <a href="{{ route('history', $kept) }}" class="btn btn-secondary btn-sm">← Newest</a>
            @else
                <span></span>
            @endif
            @if ($olderCursor)
                <a href="{{ route('history', [...$kept, 'after' => $olderCursor]) }}" class="btn btn-secondary btn-sm" rel="next">Older →</a>
            @endif
        </div>
    @endif
</x-layouts.app>
