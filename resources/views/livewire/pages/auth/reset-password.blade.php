<?php

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    #[Locked]
    public string $token = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Mount the component.
     */
    public function mount(string $token): void
    {
        $this->token = $token;

        $this->email = request()->string('email');
    }

    /**
     * Reset the password for the given user.
     */
    public function resetPassword(): void
    {
        $this->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            $this->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) {
                $user->forceFill([
                    'password' => Hash::make($this->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        if ($status != Password::PASSWORD_RESET) {
            $this->addError('email', __($status));

            return;
        }

        Session::flash('status', __($status));

        $this->redirectRoute('login', navigate: true);
    }
}; ?>

<div>
    <div class="space-y-6">
        <div class="space-y-3 text-center sm:text-left">
            <span class="app-heading-chip">Nueva contrasena</span>
            <div>
                <h1 class="font-['Fraunces'] text-3xl font-semibold text-slate-950">Restablece tu contrasena</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">Define una nueva contrasena segura para volver a entrar al sistema.</p>
            </div>
        </div>

        <form wire:submit="resetPassword" class="space-y-5">
            <div>
                <x-input-label for="email" :value="__('Correo electronico')" class="text-sm font-semibold text-slate-700" />
                <x-text-input wire:model="email" id="email" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white/90 px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" type="email" name="email" required autofocus autocomplete="username" placeholder="tu@restaurante.com" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password" :value="__('Nueva contrasena')" class="text-sm font-semibold text-slate-700" />
                <x-text-input wire:model="password" id="password" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white/90 px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" type="password" name="password" required autocomplete="new-password" placeholder="Nueva contrasena" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password_confirmation" :value="__('Confirmar contrasena')" class="text-sm font-semibold text-slate-700" />
                <x-text-input wire:model="password_confirmation" id="password_confirmation" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white/90 px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Repite la nueva contrasena" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>

            <x-primary-button class="w-full justify-center py-3 text-sm">
                {{ __('Guardar nueva contrasena') }}
            </x-primary-button>
        </form>
    </div>
</div>
