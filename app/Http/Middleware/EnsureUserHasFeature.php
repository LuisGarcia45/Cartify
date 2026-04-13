<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response|RedirectResponse
    {
        $user = $request->user();
        $restaurant = $user?->restaurant;

        if (! $user || ! $user->hasFeatureForRestaurant($feature, $restaurant)) {
            return redirect()
                ->route($user?->isAdmin() ? 'admin.dashboard' : 'dashboard')
                ->with('error', User::featureGateMessage($feature));
        }

        return $next($request);
    }
}