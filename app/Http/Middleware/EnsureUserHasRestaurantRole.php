<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRestaurantRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response|RedirectResponse
    {
        $user = $request->user();
        $restaurant = $user?->restaurant;

        if ($user?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if (! $restaurant) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'No hay una sucursal activa para validar este acceso.');
        }

        if ($user && $user->hasRestaurantRole($roles, $restaurant)) {
            return $next($request);
        }

        return redirect()
            ->route('dashboard')
            ->with('error', 'No tienes acceso a este apartado dentro de la sucursal activa.');
    }
}