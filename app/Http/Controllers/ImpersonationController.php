<?php

namespace App\Http\Controllers;

use App\Auth\Impersonation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * "Act as Editor" and "Stop" of the navigation bar: an administrator acts as another user, the changes made
 * meanwhile are blamed on that user with the administrator as impersonator.
 */
class ImpersonationController extends Controller
{
    public function store(User $user, Impersonation $impersonation): RedirectResponse
    {
        Gate::authorize('impersonate', $user);
        $impersonation->start($user);

        return redirect()->route('home')->with('info', "You are acting as {$user->name}.");
    }

    public function destroy(Impersonation $impersonation): RedirectResponse
    {
        if (! $impersonation->stop()) {
            abort(403);
        }

        return redirect()->route('home');
    }
}
