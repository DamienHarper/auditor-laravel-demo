<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Lets an administrator act as another user, as switch_user does in auditor-bundle-demo. Laravel has no impersonation
 * of its own: the session keeps who started it, and the "impersonator_resolver" of config/auditor.php hands that user
 * to auditor, which stores it as the impersonator of the changes made meanwhile.
 *
 * The auth and the session are read through facades, at call time: auditor-laravel builds the resolver once, and
 * under Octane each request has its own.
 */
class Impersonation
{
    public const string SESSION_KEY = 'impersonator_id';

    /**
     * The impersonator of the signed-in user, for auditor: null outside an HTTP request with a session.
     */
    public function __invoke(): ?Authenticatable
    {
        return $this->impersonator();
    }

    /**
     * @throws \LogicException while an impersonation is already running: its impersonator would be lost
     */
    public function start(User $target): void
    {
        if ($this->impersonator() !== null) {
            throw new \LogicException('An impersonation is already running: stop it first.');
        }
        $impersonator = Auth::guard()->user();
        $this->session()?->put(self::SESSION_KEY, $impersonator?->getAuthIdentifier());
        Auth::guard()->login($target);
        Request::session()->regenerate();
    }

    /**
     * Back to the impersonator; false when nobody was impersonated.
     */
    public function stop(): bool
    {
        $impersonator = $this->impersonator();
        $this->session()?->forget(self::SESSION_KEY);
        if (! $impersonator instanceof User) {
            return false;
        }
        Auth::guard()->login($impersonator);
        Request::session()->regenerate();

        return true;
    }

    public function impersonator(): ?User
    {
        $id = $this->session()?->get(self::SESSION_KEY);

        return $id === null ? null : User::find($id);
    }

    private function session(): ?Session
    {
        return Request::hasSession() ? Request::session() : null;
    }
}
