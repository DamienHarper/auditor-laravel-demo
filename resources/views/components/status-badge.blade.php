@props(['status'])
<span class="badge badge-status-{{ $status->value }}">{{ $status->label() }}</span>
