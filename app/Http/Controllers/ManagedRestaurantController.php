<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ManagedRestaurantController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $restaurants = $request->user()
            ->accessibleRestaurantsQuery()
            ->withCount(['categories', 'products', 'tables', 'orders'])
            ->get();

        return view('restaurants.manage', [
            'restaurants' => $restaurants,
            'currentRestaurant' => $request->user()->restaurant,
            'canCreateRestaurants' => $request->user()->ownsAnyRestaurant() && $request->user()->hasOwnedFeature(User::FEATURE_MULTI_BRANCH),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if (! $request->user()->ownsAnyRestaurant() || ! $request->user()->hasOwnedFeature(User::FEATURE_MULTI_BRANCH)) {
            return redirect()
                ->route('dashboard')
                ->with('error', User::featureGateMessage(User::FEATURE_MULTI_BRANCH));
        }

        $request->merge([
            'slug' => filled($request->slug) ? Str::slug($request->string('slug')) : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('restaurants', 'slug'),
            ],
            'whatsapp_number' => ['nullable', 'string', 'max:50'],
        ]);

        $restaurant = $request->user()->restaurants()->create([
            'name' => $validated['name'],
            'slug' => $validated['slug'] ?: Str::slug($validated['name']).'-'.$request->user()->id.'-'.Str::lower(Str::random(4)),
            'whatsapp_number' => $validated['whatsapp_number'] ?: null,
        ]);

        $request->user()->setCurrentRestaurant($restaurant);

        return redirect()
            ->route('restaurants.manage')
            ->with('success', 'Nuevo restaurante creado y seleccionado correctamente.');
    }

    public function switch(Request $request, Restaurant $restaurant): RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        abort_unless($user->canAccessRestaurant($restaurant), 403);

        $user->setCurrentRestaurant($restaurant);

        return redirect()
            ->route('dashboard')
            ->with('success', 'Ahora estas gestionando '.$restaurant->name.'.');
    }

    public function openManagerReplacement(Request $request, Restaurant $restaurant): RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        abort_unless($user->ownsRestaurant($restaurant), 403);

        $user->setCurrentRestaurant($restaurant);

        return redirect()
            ->route('restaurant.staff.index', ['manager_action' => 'replace'])
            ->with('success', 'Listo para reemplazar al gerente de '.$restaurant->name.'.');
    }
}