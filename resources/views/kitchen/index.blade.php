<x-app-layout>
    <x-slot name="header">
        <div class="app-page-title-row">
            <span class="app-page-icon" aria-hidden="true">
                <iconify-icon icon="mdi:chef-hat"></iconify-icon>
            </span>
            <div>
                <p class="system-kicker">Operacion de cocina</p>
                <h2 class="text-3xl font-semibold leading-tight text-[color:var(--app-ink)]">{{ __('Cocina') }}</h2>
                <p class="mt-2 text-sm text-[color:var(--app-muted)]">Flujo enfocado en confirmacion, preparacion y salida de pedidos sin mezclar cobros ni configuracion.</p>
            </div>
        </div>
    </x-slot>

    <div class="system-page">
        <div>
            <livewire:orders-panel :status="request()->get('status')" surface="kitchen" />
        </div>
    </div>
</x-app-layout>