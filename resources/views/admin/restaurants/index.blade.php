<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-[color:var(--app-ink)]">
                {{ __('Restaurantes') }}
            </h2>
            <p class="text-sm text-[color:var(--app-muted)]">Alta y control de propietarios desde el panel administrativo.</p>
        </div>
    </x-slot>

    <livewire:admin-restaurants-panel />
</x-app-layout>