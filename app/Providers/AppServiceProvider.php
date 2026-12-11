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
        // The "view" role of the audited models (config/auditor.php): any signed-in user may read their audits.
        Gate::define('view-audits', fn (User $user): bool => true);

        // The technical details of the audit entries (transaction, blame, raw diffs): administrators only.
        Gate::define('view-audit-details', fn (User $user): bool => $user->isAdmin());
    }
}
