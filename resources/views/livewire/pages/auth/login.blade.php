<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="space-y-6">
        <div class="space-y-3 text-center">
            <span class="app-heading-chip inline-flex items-center gap-2"><iconify-icon icon="mdi:login-variant" class="text-base"></iconify-icon>Acceso al producto</span>
            <div>
                <h1 class="font-['Fraunces'] text-3xl font-semibold text-slate-950">Inicia sesion y vuelve a operar con claridad</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">Accede a la plataforma para gestionar tu menu, tus pedidos, tus mesas y el ritmo diario del restaurante desde un solo lugar.</p>
            </div>
        </div>

        <x-auth-session-status class="rounded-2xl border border-emerald-200 bg-[linear-gradient(180deg,rgba(236,253,245,0.96),rgba(220,252,231,0.86))] px-4 py-3 text-sm text-emerald-700 shadow-sm" :status="session('status')" />

        <form wire:submit="login" class="space-y-5">
            <div>
                <x-input-label for="email" :value="__('Correo electronico')" class="text-sm font-semibold text-slate-700" />
                <div class="relative mt-2">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-blue-700">
                        <iconify-icon icon="mdi:email-outline" class="text-lg"></iconify-icon>
                    </span>
                    <x-text-input wire:model="form.email" id="email" class="block w-full rounded-2xl border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.95),rgba(239,246,255,0.86))] py-3 pl-12 pr-4 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" type="email" name="email" required autofocus autocomplete="username" placeholder="tu@restaurante.com" />
                </div>
                <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
            </div>

            <div>
                <div class="flex items-center justify-between gap-3">
                    <x-input-label for="password" :value="__('Contrasena')" class="text-sm font-semibold text-slate-700" />
                    @if (Route::has('password.request'))
                        <a class="text-sm font-medium text-[color:var(--app-brand-deep)] transition hover:text-[color:var(--app-brand)]" href="{{ route('password.request') }}">
                            {{ __('Olvide mi contrasena') }}
                        </a>
                    @endif
                </div>

                <div class="relative mt-2">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-emerald-700">
                        <iconify-icon icon="mdi:lock-outline" class="text-lg"></iconify-icon>
                    </span>
                    <x-text-input wire:model="form.password" id="password" class="block w-full rounded-2xl border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.95),rgba(236,253,245,0.84))] py-3 pl-12 pr-4 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" type="password" name="password" required autocomplete="current-password" placeholder="Ingresa tu contrasena" />
                </div>
                <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
            </div>

            <label for="remember" class="flex items-center gap-3 rounded-2xl border border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.84),rgba(239,246,255,0.68))] px-4 py-3 text-sm text-slate-600 shadow-sm">
                <input wire:model="form.remember" id="remember" type="checkbox" class="rounded border-slate-300 text-[color:var(--app-brand)] shadow-sm focus:ring-[color:var(--app-brand)]" name="remember">
                <span>Mantener sesion iniciada en este dispositivo</span>
            </label>

            <div class="space-y-3 pt-2">
                <x-primary-button class="w-full justify-center gap-2 py-3 text-sm">
                    <iconify-icon icon="mdi:arrow-right-circle-outline" class="text-lg"></iconify-icon>
                    {{ __('Entrar al sistema') }}
                </x-primary-button>

                <p class="text-center text-xs leading-6 text-slate-500">
                    La activacion de nuevas cuentas de restaurante se realiza desde el panel administrativo.
                </p>
            </div>
        </form>
    </div>
</div>
