<x-app-layout>
    <x-slot name="header">
        <div class="app-page-title-row">
            <span class="app-page-icon" aria-hidden="true">
                <iconify-icon icon="mdi:cash-register"></iconify-icon>
            </span>
            <div>
                <p class="system-kicker">Caja y cierre</p>
                <h2 class="text-3xl font-semibold leading-tight text-[color:var(--app-ink)]">{{ __('Cobros') }}</h2>
                <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Revisa cuentas pendientes por mesa, marca pedidos como pagados y abre una boleta imprimible sin salir del sistema.</p>
            </div>
        </div>
    </x-slot>

    <livewire:payments-panel />
</x-app-layout>