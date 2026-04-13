<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class AdminUsersPanel extends Component
{
    public $users;
    public array $accessLevels = [];
    public array $planDefinitions = [];
    public array $accessLevelSummary = [];
    public array $selectedAccessLevels = [];

    public function mount(): void
    {
        $this->accessLevels = User::accessLevelOptions();
        $this->planDefinitions = User::planDefinitions();
        $this->loadUsers();
    }

    public function updateAccessLevel(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        if ($user->is(Auth::user())) {
            $this->dispatch('notify', type: 'error', message: 'No puedes cambiar tu propio nivel desde este panel.');

            return;
        }

        $validated = $this->validate([
            'selectedAccessLevels.'.$userId => ['required', 'string', 'in:'.implode(',', array_keys($this->accessLevels))],
        ]);

        $accessLevel = $validated['selectedAccessLevels'][$userId];

        $user->update([
            'access_level' => $accessLevel,
            'is_admin' => $accessLevel === User::ACCESS_LEVEL_SYSTEM_ADMIN,
        ]);

        $this->loadUsers();
        $this->dispatch('notify', type: 'success', message: 'Plan actualizado correctamente.');
    }

    public function deleteUser(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        if ($user->isAdmin()) {
            $this->dispatch('notify', type: 'error', message: 'No puedes eliminar una cuenta administradora desde este panel.');

            return;
        }

        if ($user->is(Auth::user())) {
            $this->dispatch('notify', type: 'error', message: 'No puedes eliminar tu propia cuenta desde este panel.');

            return;
        }

        $user->delete();

        $this->loadUsers();
        $this->dispatch('notify', type: 'success', message: 'Usuario eliminado correctamente.');
    }

    protected function loadUsers(): void
    {
        $this->users = User::query()
            ->with('restaurants')
            ->withCount('restaurants')
            ->latest()
            ->get();

        $this->accessLevelSummary = collect(array_keys($this->accessLevels))
            ->mapWithKeys(fn (string $accessLevel) => [
                $accessLevel => $this->users->filter(fn (User $user) => $user->accessLevel() === $accessLevel)->count(),
            ])
            ->all();

        $existingSelections = $this->selectedAccessLevels;
        $this->selectedAccessLevels = $this->users
            ->mapWithKeys(fn (User $user) => [
                $user->id => $existingSelections[$user->id] ?? $user->accessLevel(),
            ])
            ->all();
    }

    public function render()
    {
        return view('livewire.admin-users-panel');
    }
}