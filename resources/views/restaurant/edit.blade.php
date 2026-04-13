<x-app-layout>
    <x-slot name="header">
        <div class="app-page-title-row">
            <span class="app-page-icon" aria-hidden="true">
                <iconify-icon icon="mdi:store-cog-outline"></iconify-icon>
            </span>
            <div>
                <p class="system-kicker">Configuracion</p>
                <h2 class="text-3xl font-semibold leading-tight text-[color:var(--app-ink)]">{{ __('Mi restaurante') }}</h2>
                <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Ajusta la identidad visual y los datos principales del local con una presentacion mas limpia.</p>
            </div>
        </div>
    </x-slot>

    <div class="system-page" data-restaurant-edit>
        <div class="system-panel">
            <div class="max-w-6xl p-6 text-[color:var(--app-ink)] sm:p-8">
                <livewire:restaurant-settings-form :restaurant="$restaurant" />
            </div>
    </div>
</x-app-layout>
