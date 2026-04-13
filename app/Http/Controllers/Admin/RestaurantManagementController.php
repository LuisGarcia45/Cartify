<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RestaurantManagementController extends Controller
{
    public function index(): View
    {
        return view('admin.restaurants.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'restaurant_slug' => filled($request->restaurant_slug) ? Str::slug($request->string('restaurant_slug')) : null,
        ]);

        $validated = $request->validate([
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'owner_password' => ['required', 'confirmed', Password::defaults()],
            'owner_access_level' => ['required', 'string', 'in:'.implode(',', array_keys(User::planAccessLevelOptions()))],
            'restaurant_name' => ['required', 'string', 'max:255'],
            'restaurant_slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:restaurants,slug'],
            'whatsapp_number' => ['nullable', 'string', 'max:50'],
        ]);

        DB::transaction(function () use ($validated): void {
            $owner = User::query()->create([
                'name' => $validated['owner_name'],
                'email' => $validated['owner_email'],
                'password' => $validated['owner_password'],
                'email_verified_at' => now(),
                'access_level' => $validated['owner_access_level'],
                'is_admin' => false,
            ]);

            $customSlug = $validated['restaurant_slug'] ?? null;

            Restaurant::query()->create([
                'user_id' => $owner->id,
                'name' => $validated['restaurant_name'],
                'slug' => $customSlug
                    ? Str::slug($customSlug)
                    : Str::slug($validated['restaurant_name']).'-'.$owner->id,
                'whatsapp_number' => $validated['whatsapp_number'] ?: null,
            ]);
        });

        return redirect()
            ->route('admin.restaurants.index')
            ->with('success', 'Restaurante y usuario propietario creados correctamente.');
    }

    public function destroy(Restaurant $restaurant): RedirectResponse
    {
        DB::transaction(function () use ($restaurant): void {
            $owner = $restaurant->user;

            if ($owner && ! $owner->isAdmin() && $owner->restaurants()->count() === 1) {
                $owner->delete();

                return;
            }

            $restaurant->delete();
        });

        return redirect()
            ->route('admin.restaurants.index')
            ->with('success', 'Restaurante eliminado correctamente.');
    }
}