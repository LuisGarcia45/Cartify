<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-[color:var(--app-ink)]">
                {{ __('Usuarios') }}
            </h2>
            <p class="text-sm text-[color:var(--app-muted)]">Revision de cuentas administrativas y propietarios de restaurante.</p>
        </div>
    </x-slot>

    <livewire:admin-users-panel />
</x-app-layout>