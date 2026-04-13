<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        event(new Registered($user = User::create($validated)));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="space-y-6">
        <div class="space-y-3 text-center sm:text-left">
            <span class="app-heading-chip">Registro</span>
            <div>
                <h1 class="font-['Fraunces'] text-3xl font-semibold text-slate-950">Crea tu cuenta</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">Activa tu acceso para administrar restaurante, carta, mesas y pedidos desde un solo lugar.</p>
            </div>
        </div>

        <form wire:submit="register" class="space-y-5">
            <div>
                <x-input-label for="name" :value="__('Nombre completo')" class="text-sm font-semibold text-slate-700" />
                <x-text-input wire:model="name" id="name" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white/90 px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" type="text" name="name" required autofocus autocomplete="name" placeholder="Tu nombre o el del responsable" />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="email" :value="__('Correo electronico')" class="text-sm font-semibold text-slate-700" />
                <x-text-input wire:model="email" id="email" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white/90 px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" type="email" name="email" required autocomplete="username" placeholder="tu@restaurante.com" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password" :value="__('Contrasena')" class="text-sm font-semibold text-slate-700" />
                <x-text-input wire:model="password" id="password" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white/90 px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" type="password" name="password" required autocomplete="new-password" placeholder="Crea una contrasena segura" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password_confirmation" :value="__('Confirmar contrasena')" class="text-sm font-semibold text-slate-700" />
                <x-text-input wire:model="password_confirmation" id="password_confirmation" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white/90 px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Repite la contrasena" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>

            <div class="space-y-3 pt-2">
                <x-primary-button class="w-full justify-center py-3 text-sm">
                    {{ __('Crear cuenta') }}
                </x-primary-button>

                <a href="{{ route('login') }}" class="app-muted-btn w-full">
                    {{ __('Ya tengo una cuenta') }}
                </a>
            </div>
        </form>
    </div>
</div>
