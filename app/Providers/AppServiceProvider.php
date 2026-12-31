<?php

namespace App\Providers;

use App\Audit\AuthorNameLabelResolver;
use App\Auth\Impersonation;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // #[DiffLabel] resolvers are built by the container at each use: one instance per request or job keeps the
        // names of the authors deleted during it
        $this->app->scoped(AuthorNameLabelResolver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Who may open the audit viewer (/audit) and read the audits of the models (their "view" role in
        // config/auditor.php): any signed-in user, as ROLE_USER in auditor-bundle-demo. Guests never get there: the
        // viewer routes require a user (auth middleware), and so does the role checker of auditor-laravel.
        Gate::define('viewAudit', fn (User $user): bool => true);

        // The technical details of the audit entries (transaction, blame, raw diffs): administrators only.
        Gate::define('viewAuditDetails', fn (User $user): bool => $user->isAdmin());

        // Who may revert an action from its page in the viewer (viewer.revert_ability): administrators only.
        Gate::define('revertAudit', fn (User $user): bool => $user->isAdmin());

        // Who may read the audit trail through the MCP server (auditor.mcp.http.required_ability): the administrators
        // and the editors, as ROLE_EDITOR in auditor-bundle-demo; a viewer gets a 403.
        Gate::define('readAuditWithMcp', fn (User $user): bool => in_array($user->role, [UserRole::Admin, UserRole::Editor], true));

        // An administrator may act as another user (App\Auth\Impersonation), never as themselves nor while already
        // acting as someone else (another administrator included): "Stop" goes back to who started it.
        Gate::define('impersonate', fn (User $user, ?User $target = null): bool => $user->isAdmin()
            && ! $user->is($target)
            && $this->app->make(Impersonation::class)->impersonator() === null);
    }
}
