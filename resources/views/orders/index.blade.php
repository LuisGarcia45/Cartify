<x-app-layout>
    <x-slot name="header">
        <div class="app-page-title-row">
            <span class="app-page-icon" aria-hidden="true">
                <iconify-icon icon="mdi:clipboard-list-outline"></iconify-icon>
            </span>
            <div>
                <p class="system-kicker">Pedidos en vivo</p>
                <h2 class="text-3xl font-semibold leading-tight text-[color:var(--app-ink)]">{{ __('Órdenes') }}</h2>
                <p class="mt-2 text-sm text-[color:var(--app-muted)]">Seguimiento automatico, estados claros y lectura visual mas consistente para la operacion diaria.</p>
            </div>
        </div>
    </x-slot>

    <div class="system-page">
        <div>
            <livewire:orders-panel :status="request()->get('status')" />
        </div>
    </div>
</x-app-layout>