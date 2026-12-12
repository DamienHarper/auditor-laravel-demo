@if (! $viewable)
    <x-sign-in-card title="Last changes" />
@else
    <div class="card">
        <div class="card-header">Last changes</div>
        <div class="card-body space-y-3">
            @foreach ($changes as $field => $change)
                <div>
                    <div class="field-label">{{ $auditor->fieldLabel($model, $field) }}</div>
                    @if ($change)
                        @php
                            $verb = match ($change->kind->value) {
                                'snapshot' => 'recorded',
                                'created' => 'set at creation',
                                default => 'changed',
                            };
                        @endphp
                        <p class="field-change">
                            {{ $verb }} by <strong>{{ $auditor->author($auditor->historyItem($change->entry)) }}</strong>,
                            <a href="{{ $auditor->transactionUrl($change->entry->transactionId) }}" class="text-primary" target="_blank" title="{{ $auditor->formatDateTime($change->entry->createdAt) }}">{{ $auditor->timeAgo($change->entry->createdAt) }}</a>
                        </p>
                    @else
                        <p class="field-change">no audit entry</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif
