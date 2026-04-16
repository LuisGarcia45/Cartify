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

        if (! $user->hasRestaurantRole($roles, $restaurant)) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'No tienes acceso a este apartado dentro de la sucursal activa.');
        }

        // Verificar que los recursos de la ruta pertenezcan a la sucursal activa
        foreach ($request->route()->parameters() as $model) {
            if (! is_object($model)) {
                continue;
            }

            $resourceRestaurantId = data_get($model, 'restaurant_id');
            if ($resourceRestaurantId !== null && (int) $resourceRestaurantId !== (int) $restaurant->id) {
                abort(403, 'El recurso no pertenece a tu sucursal activa.');
            }
        }

        return $next($request);
    }
}