<?php

namespace App\Http\Controllers;

use App\Models\RestaurantStaffAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RestaurantStaffController extends Controller
{
    public function index(Request $request): View
    {
        $restaurant = $request->user()?->restaurant;

        abort_unless($restaurant && $request->user()->ownsRestaurant($restaurant), 403);

        $restaurant->load('managerAssignment.user:id,name,email');

        $staffMembers = $restaurant->staffUsers()
            ->select('users.id', 'users.name', 'users.email')
            ->withCount('staffAssignments')
            ->orderBy('users.name')
            ->get();

        $roleBreakdown = $restaurant->staffAssignments()
            ->reorder('role')
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return view('restaurant.staff', [
            'restaurant' => $restaurant,
            'staffMembers' => $staffMembers,
            'roleOptions' => RestaurantStaffAssignment::roleOptions(),
            'roleBreakdown' => $roleBreakdown,
            'currentManager' => $restaurant->managerAssignment?->user,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $restaurant = $request->user()?->restaurant;

        abort_unless($restaurant && $request->user()->ownsRestaurant($restaurant), 403);

        $email = mb_strtolower(trim((string) $request->input('email')));
        $replaceCurrentManager = $request->boolean('replace_current_manager');
        $existingUser = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        $validated = $request->validate([
            'name' => [Rule::requiredIf(! $existingUser), 'nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => [
                Rule::requiredIf(! $existingUser),
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
            'role' => ['required', Rule::in(array_keys(RestaurantStaffAssignment::roleOptions()))],
        ]);

        $staffUser = $existingUser;

        if ($staffUser && $this->belongsToDifferentOwnerGroup($staffUser, (int) $restaurant->user_id)) {
            return back()->withErrors([
                'email' => 'Este correo ya esta vinculado a restaurantes de otro propietario y no puede reutilizarse en esta sucursal.',
            ])->withInput();
        }

        if (! $staffUser) {
            $staffUser = User::create([
                'name' => $validated['name'],
                'email' => $email,
                'access_level' => User::ACCESS_LEVEL_BASIC,
                'is_admin' => false,
                'password' => Hash::make($validated['password']),
            ]);
        }

        if ($staffUser->isAdmin() || $staffUser->id === $request->user()->id) {
            return back()->withErrors([
                'email' => 'No puedes asignar esta cuenta como personal operativo.',
            ])->withInput();
        }

        if ($validated['role'] === RestaurantStaffAssignment::ROLE_MANAGER) {
            $currentManagerAssignment = $restaurant->staffAssignments()
                ->where('role', RestaurantStaffAssignment::ROLE_MANAGER)
                ->first();

            if ($currentManagerAssignment && (int) $currentManagerAssignment->user_id !== (int) $staffUser->id && ! $replaceCurrentManager) {
                return back()->withErrors([
                    'role' => 'Esta sucursal ya tiene un gerente asignado. Debes reemplazarlo o editar esa cuenta existente.',
                ])->withInput();
            }
        }

        DB::transaction(function () use ($restaurant, $staffUser, $validated, $replaceCurrentManager): void {
            if ($validated['role'] === RestaurantStaffAssignment::ROLE_MANAGER && $replaceCurrentManager) {
                $restaurant->staffAssignments()
                    ->where('role', RestaurantStaffAssignment::ROLE_MANAGER)
                    ->where('user_id', '<>', $staffUser->id)
                    ->delete();
            }

            $restaurant->staffAssignments()->updateOrCreate(
                ['user_id' => $staffUser->id],
                ['role' => $validated['role']],
            );
        });

        $successMessage = $validated['role'] === RestaurantStaffAssignment::ROLE_MANAGER && $replaceCurrentManager
            ? 'Gerente de la sucursal reemplazado correctamente.'
            : 'Personal asignado a la sucursal correctamente.';

        return redirect()
            ->route('restaurant.staff.index')
            ->with('success', $successMessage);
    }

    private function belongsToDifferentOwnerGroup(User $user, int $ownerId): bool
    {
        $ownsForeignRestaurant = $user->restaurants()
            ->where('user_id', '<>', $ownerId)
            ->exists();

        if ($ownsForeignRestaurant) {
            return true;
        }

        return $user->staffAssignments()
            ->whereHas('restaurant', function ($query) use ($ownerId): void {
                $query->where('user_id', '<>', $ownerId);
            })
            ->exists();
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $restaurant = $request->user()?->restaurant;

        abort_unless($restaurant && $request->user()->ownsRestaurant($restaurant), 403);

        $restaurant->staffAssignments()->where('user_id', $user->id)->delete();

        return redirect()
            ->route('restaurant.staff.index')
            ->with('success', 'Acceso del personal retirado de la sucursal.');
    }
}