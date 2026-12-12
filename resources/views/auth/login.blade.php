<x-layouts.app title="Login">
    <div class="login">
        <div class="login-box">
            <div class="text-center mb-8">
                <h1 class="page-title">Sign in</h1>
                <p class="page-subtitle">Read the audit trail: histories, last changes, viewer</p>
            </div>

            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                        @csrf
                        @error('email')<div class="flash flash-error">{{ $message }}</div>@enderror
                        <div>
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" autofocus class="form-input" placeholder="admin@blog.com" required>
                        </div>
                        <div>
                            <label for="password" class="form-label">Password</label>
                            <input type="password" id="password" name="password" autocomplete="current-password" class="form-input" placeholder="••••••••" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-full">Sign in</button>
                    </form>

                    <hr class="divider">

                    <p class="text-muted text-center text-xs mb-2">Demo credentials (password: <span class="code-inline">password</span>):</p>
                    <div class="credentials">
                        @foreach (['Admin' => 'admin@blog.com', 'Editor' => 'editor@blog.com', 'Viewer' => 'viewer@blog.com'] as $role => $email)
                            <div class="card credential">
                                <p class="credential-role">{{ $role }}</p>
                                <p class="text-muted text-xs m-0">{{ $email }}</p>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-muted text-xs mt-2 mb-0">Only the admin sees the technical details of the actions.</p>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
