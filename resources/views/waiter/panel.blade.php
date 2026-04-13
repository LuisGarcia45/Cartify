<x-app-layout>
    <x-slot name="header">
        <div class="app-page-title-row">
            <span class="app-page-icon" aria-hidden="true">
                <iconify-icon icon="mdi:room-service-outline"></iconify-icon>
            </span>
            <div>
                <p class="system-kicker">Operacion rapida</p>
                <h1 class="text-3xl font-semibold text-[color:var(--app-ink)]">Panel de Mesero</h1>
                <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Una interfaz mas clara para seleccionar mesas, buscar productos y tomar pedidos con menos ruido visual.</p>
            </div>
        </div>
    </x-slot>

    <div class="system-page">
        <div class="max-w-7xl">
            <livewire:waiter-panel />
        </div>
    </div>
</x-app-layout>