<x-app-layout>
    <x-slot name="header">
        <div class="menu-header-bar">
            <div class="app-page-title-row">
                <span class="app-page-icon" aria-hidden="true">
                    <iconify-icon icon="mdi:brightness-percent"></iconify-icon>
                </span>
                <div>
                    <p class="menu-eyebrow">Módulo de promociones</p>
                    <h2 class="menu-header-title">{{ __('Promociones') }}</h2>
                    <p class="menu-header-subtitle">Gestiona campañas visibles en la carta pública de {{ $restaurant->name }} y prepara este espacio para vista previa y futuras variantes.</p>
                </div>
            </div>
            <a href="{{ route('public.menu', ['restaurant' => $restaurant->slug]) }}" target="_blank" rel="noopener noreferrer" class="app-primary-btn menu-header-cta gap-2">
                <iconify-icon icon="mdi:open-in-new" class="text-lg"></iconify-icon>
                Ver carta pública
            </a>
        </div>
    </x-slot>

    <livewire:promotions-panel :restaurant="$restaurant" />
</x-app-layout>