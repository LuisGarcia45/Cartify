<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRestaurant
{
    public function handle(Request $request, Closure $next): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if (! $user?->restaurant) {
            $targetRoute = $user?->hasFeature(User::FEATURE_MULTI_BRANCH)
                ? 'restaurants.manage'
                : 'dashboard';

            return redirect()
                ->route($targetRoute)
                ->with('error', 'No hay un restaurante asociado a tu cuenta.');
        }

        return $next($request);
    }
}