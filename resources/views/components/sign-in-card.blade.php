{{-- Shown instead of the audits of a model to a reader not granted its "view" role (config/auditor.php). --}}
@props(['title'])
<div class="card">
    <div class="card-header">{{ $title }}</div>
    <div class="card-body">
        <p class="text-muted text-sm m-0">
            <a href="{{ route('login') }}" class="text-primary font-medium">Sign in</a> to see who changed what.
        </p>
    </div>
</div>
