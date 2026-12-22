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
        if (!$user || $user->role !== 'petugas') return $next($request);
        if (!$user->onboarding_required) {
            return $request->routeIs('petugas.onboarding.*') ? redirect()->route('petugas.dashboard') : $next($request);
        }
        if ($request->routeIs('logout')) return $next($request);

        $route = $request->route()?->getName();
        $profileRoutes = ['petugas.onboarding.profile', 'petugas.onboarding.profile.update'];
        $passwordRoutes = ['petugas.onboarding.password', 'petugas.onboarding.password.update'];
        $photoRoutes = ['petugas.onboarding.photo', 'petugas.onboarding.photo.update'];

        if (!$user->profile_completed_at) {
            return in_array($route, $profileRoutes, true) ? $next($request) : redirect()->route('petugas.onboarding.profile');
        }
        if ($user->must_change_password) {
            return in_array($route, $passwordRoutes, true) ? $next($request) : redirect()->route('petugas.onboarding.password');
        }
        if (!$user->profile_photo_path) {
            return in_array($route, $photoRoutes, true) ? $next($request) : redirect()->route('petugas.onboarding.photo');
        }
        $user->forceFill(['onboarding_required' => false])->save();
        return $request->routeIs('petugas.onboarding.*') ? redirect()->route('petugas.dashboard') : $next($request);
    }
}
