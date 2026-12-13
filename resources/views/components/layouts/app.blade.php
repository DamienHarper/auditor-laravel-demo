@props(['title' => null, 'auditStyles' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ? $title.' — ' : '' }}auditor-laravel Demo</title>
    <script src="{{ asset('js/demo.js') }}"></script>
    @if ($auditStyles)
        {{-- the auditor views (history component, rows of the viewer) are styled by the stylesheet of the viewer --}}
        <link rel="stylesheet" href="{{ asset('vendor/auditor/app.css') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/demo.css') }}">
</head>
<body>

<nav class="navbar">
    <div class="navbar-inner">
        <div class="flex items-center">
            <a href="{{ route('home') }}" class="navbar-brand">auditor-laravel<span class="navbar-brand-suffix"> Demo</span></a>
            <div class="navbar-links">
                <a href="{{ route('home') }}" class="nav-link">Blog</a>
                <a href="{{ route('posts.index') }}" class="nav-link">Posts</a>
                <a href="{{ route('authors.index') }}" class="nav-link">Authors</a>
                <a href="{{ route('tags.index') }}" class="nav-link">Tags</a>
                @can('viewAudit')
                    <a href="{{ route('history') }}" class="nav-link audit">Audit History</a>
                    {{-- the viewer routes only exist while the viewer is enabled (AUDITOR_VIEWER_ENABLED) --}}
                    @if (Route::has('auditor.index'))
                        <a href="{{ route('auditor.index') }}" class="nav-link audit" target="_blank">Audit Viewer</a>
                    @endif
                @endcan
            </div>
        </div>
        <div class="navbar-right">
            <button class="theme-toggle" id="theme-toggle" type="button" aria-label="Toggle theme">
                <span class="icon-sun">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                </span>
                <span class="icon-moon">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path>
                    </svg>
                </span>
            </button>
            @auth
                @if (session()->has(App\Auth\Impersonation::SESSION_KEY))
                    {{-- App\Auth\Impersonation: the changes made meanwhile are blamed on this user, with the admin as impersonator --}}
                    <span class="user-name">Acting as {{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('impersonation.stop') }}" class="inline-form">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Stop</button>
                    </form>
                @else
                    <span class="user-name">{{ auth()->user()->name }}</span>
                    @can('impersonate')
                        @foreach (['editor@blog.com' => 'Editor', 'viewer@blog.com' => 'Viewer'] as $email => $label)
                            <form method="POST" action="{{ route('impersonation.start', $email) }}" class="inline-form">
                                @csrf
                                <button type="submit" class="btn btn-ghost btn-sm" title="Act as {{ $email }}">Act as {{ $label }}</button>
                            </form>
                        @endforeach
                    @endcan
                @endif
                <form method="POST" action="{{ route('logout') }}" class="inline-form">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm">Logout</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Login</a>
            @endauth
        </div>
    </div>
</nav>

<main class="container py-8">
    @foreach (['success', 'error', 'info'] as $level)
        @if (session($level))
            <div class="flash flash-{{ $level }}">{{ session($level) }}</div>
        @endif
    @endforeach

    {{ $slot }}
</main>

<footer class="site-footer">
    <p>auditor-laravel Demo &mdash; <a href="https://github.com/DamienHarper/auditor-laravel">damienharper/auditor-laravel</a> v1</p>
</footer>

</body>
</html>
