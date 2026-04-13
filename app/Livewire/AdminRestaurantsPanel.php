<?php

namespace App\Livewire;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class AdminRestaurantsPanel extends Component
{
    public $restaurants;
    public array $planOptions = [];
    public array $planDefinitions = [];
    public string $ownerName = '';
    public string $ownerEmail = '';
    public string $ownerAccessLevel = User::ACCESS_LEVEL_PROFESSIONAL;
    public string $ownerPassword = '';
    public string $ownerPasswordConfirmation = '';
    public string $restaurantName = '';
    public ?string $restaurantSlug = '';
    public string $whatsappNumber = '';

    public function mount(): void
    {
        $this->planOptions = User::planAccessLevelOptions();
        $this->planDefinitions = User::planDefinitions();
        $this->loadRestaurants();
    }

    public function createRestaurant(): void
    {
        $this->restaurantSlug = filled($this->restaurantSlug) ? Str::slug($this->restaurantSlug) : null;

        $validated = $this->validate([
            'ownerName' => ['required', 'string', 'max:255'],
            'ownerEmail' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'ownerPassword' => ['required', 'confirmed:ownerPasswordConfirmation', Password::defaults()],
            'ownerAccessLevel' => ['required', 'string', Rule::in(array_keys($this->planOptions))],
            'restaurantName' => ['required', 'string', 'max:255'],
            'restaurantSlug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:restaurants,slug'],
            'whatsappNumber' => ['nullable', 'string', 'max:50'],
        ]);

        DB::transaction(function () use ($validated): void {
            $owner = User::query()->create([
                'name' => $validated['ownerName'],
                'email' => $validated['ownerEmail'],
                'password' => $validated['ownerPassword'],
                'email_verified_at' => now(),
                'access_level' => $validated['ownerAccessLevel'],
                'is_admin' => false,
            ]);

            $customSlug = $validated['restaurantSlug'] !== '' ? $validated['restaurantSlug'] : null;

            Restaurant::query()->create([
                'user_id' => $owner->id,
                'name' => $validated['restaurantName'],
                'slug' => $customSlug
                    ? Str::slug($customSlug)
                    : Str::slug($validated['restaurantName']).'-'.$owner->id,
                'whatsapp_number' => $validated['whatsappNumber'] !== '' ? $validated['whatsappNumber'] : null,
            ]);
        });

        $this->resetForm();
        $this->loadRestaurants();
        $this->dispatch('notify', type: 'success', message: 'Restaurante y propietario creados correctamente.');
    }

    public function deleteRestaurant(int $restaurantId): void
    {
        $restaurant = Restaurant::query()
            ->with('user')
            ->findOrFail($restaurantId);

        DB::transaction(function () use ($restaurant): void {
            $owner = $restaurant->user;

            if ($owner && ! $owner->isAdmin() && $owner->restaurants()->count() === 1) {
                $owner->delete();

                return;
            }

            $restaurant->delete();
        });

        $this->loadRestaurants();
        $this->dispatch('notify', type: 'success', message: 'Restaurante eliminado correctamente.');
    }

    protected function resetForm(): void
    {
        $this->resetErrorBag();
        $this->ownerName = '';
        $this->ownerEmail = '';
        $this->ownerAccessLevel = User::ACCESS_LEVEL_PROFESSIONAL;
        $this->ownerPassword = '';
        $this->ownerPasswordConfirmation = '';
        $this->restaurantName = '';
        $this->restaurantSlug = null;
        $this->whatsappNumber = '';
    }

    protected function loadRestaurants(): void
    {
        $this->restaurants = Restaurant::query()
            ->with('user')
            ->withCount(['tables', 'orders'])
            ->latest()
            ->get();
    }

    public function render()
    {
        return view('livewire.admin-restaurants-panel');
    }
}