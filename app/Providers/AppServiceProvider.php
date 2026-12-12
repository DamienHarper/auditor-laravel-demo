<?php

namespace App\Providers;

use App\Audit\AuthorNameLabelResolver;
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
    }
}
