<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePetugasOnboarding
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->role !== 'petugas') {
            return $next($request);
        }
        if (! $user->onboarding_required) {
            return $request->routeIs('petugas.onboarding.*')
                ? redirect()->route('petugas.dashboard')
                : $next($request);
        }

        $profileRoute = in_array($request->route()?->getName(), [
            'petugas.onboarding.profile',
            'petugas.onboarding.profile.update',
        ], true);
        $passwordRoute = in_array($request->route()?->getName(), [
            'petugas.onboarding.password',
            'petugas.onboarding.password.update',
        ], true);
        $logoutRoute = $request->routeIs('logout');

        if ($logoutRoute) {
            return $next($request);
        }
        if (! $user->profile_completed_at) {
            return $profileRoute ? $next($request) : redirect()->route('petugas.onboarding.profile');
        }
        if ($user->must_change_password) {
            return $passwordRoute ? $next($request) : redirect()->route('petugas.onboarding.password');
        }
        if ($profileRoute || $passwordRoute) {
            return redirect()->route('petugas.dashboard');
        }

        return redirect()->route(
            $user->profile_completed_at ? 'petugas.onboarding.password' : 'petugas.onboarding.profile'
        );
    }
}
