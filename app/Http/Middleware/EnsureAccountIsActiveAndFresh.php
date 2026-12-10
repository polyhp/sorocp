<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActiveAndFresh
{
    /**
     * Enforce account active status and configurable inactivity timeout on authenticated sessions.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $user->loadMissing(['roles', 'permissions']);

        if (! $user->is_active) {
            return $this->forceLogout($request, 'Votre compte a été désactivé. Veuillez contacter un administrateur.');
        }

        $timeoutMinutes = (int) config('soroc.inactivity_timeout_minutes', 30);
        $lastActivity = $request->session()->get('last_activity_at');

        if ($timeoutMinutes > 0 && $lastActivity !== null && (now()->timestamp - (int) $lastActivity) > ($timeoutMinutes * 60)) {
            return $this->forceLogout($request, 'Votre session a expiré suite à une période d\'inactivité.');
        }

        if (! $request->routeIs('admin.notifications.stream')
            && ($lastActivity === null || (now()->timestamp - (int) $lastActivity) >= 30)) {
            $request->session()->put('last_activity_at', now()->timestamp);
        }

        return $next($request);
    }

    private function forceLogout(Request $request, string $message): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('connexion')
            ->with('status', $message);
    }
}
