<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            $this->only('email')
        );

        if ($status != Password::RESET_LINK_SENT) {
            $this->addError('email', __($status));

            return;
        }

        $this->reset('email');

        session()->flash('status', __($status));
    }
}; ?>

<div>
    <div class="space-y-6">
        <div class="space-y-3 text-center sm:text-left">
            <span class="app-heading-chip">Recuperacion</span>
            <div>
                <h1 class="font-['Fraunces'] text-3xl font-semibold text-slate-950">Recupera tu acceso</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">Introduce tu correo y te enviaremos un enlace para restablecer tu contrasena.</p>
            </div>
        </div>

        <x-auth-session-status class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700" :status="session('status')" />

        <form wire:submit="sendPasswordResetLink" class="space-y-5">
            <div>
                <x-input-label for="email" :value="__('Correo electronico')" class="text-sm font-semibold text-slate-700" />
                <x-text-input wire:model="email" id="email" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white/90 px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" type="email" name="email" required autofocus placeholder="tu@restaurante.com" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div class="space-y-3 pt-2">
                <x-primary-button class="w-full justify-center py-3 text-sm">
                    {{ __('Enviar enlace de recuperacion') }}
                </x-primary-button>

                <a href="{{ route('login') }}" class="app-muted-btn w-full">
                    {{ __('Volver al login') }}
                </a>
            </div>
        </form>
    </div>
</div>
