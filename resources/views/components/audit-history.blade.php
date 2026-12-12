@if ($viewable)
    <x-auditor::history :model="$model" :limit="$limit" details="viewAuditDetails">
        <x-slot:title>{{ $title }}</x-slot:title>
    </x-auditor::history>
@else
    <x-sign-in-card :title="$title" />
@endif
