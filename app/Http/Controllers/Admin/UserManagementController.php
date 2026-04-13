<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index');
    }

    public function updateAccessLevel(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'No puedes cambiar tu propio nivel desde este panel.');
        }

        $validated = $request->validate([
            'access_level' => ['required', 'string', 'in:'.implode(',', array_keys(User::accessLevelOptions()))],
        ]);

        $accessLevel = $validated['access_level'];

        $user->update([
            'access_level' => $accessLevel,
            'is_admin' => $accessLevel === User::ACCESS_LEVEL_SYSTEM_ADMIN,
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Plan actualizado correctamente.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'No puedes eliminar una cuenta administradora desde este panel.');
        }

        if ($user->is($request->user())) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'No puedes eliminar tu propia cuenta desde este panel.');
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Usuario eliminado correctamente.');
    }
}