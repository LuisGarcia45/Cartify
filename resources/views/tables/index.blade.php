<x-app-layout>
    <x-slot name="header">
        <div class="app-page-title-row">
            <span class="app-page-icon" aria-hidden="true">
                <iconify-icon icon="mdi:table-furniture"></iconify-icon>
            </span>
            <div>
                <p class="system-kicker">Salon y QR</p>
                <h2 class="text-3xl font-semibold leading-tight text-[color:var(--app-ink)]">{{ __('Mesas') }}</h2>
                <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Organiza las mesas con un fondo mas claro, estados mejor diferenciados y accesos rapidos a sus QR.</p>
            </div>
        </div>
    </x-slot>

    <div class="system-page">
        <livewire:tables-panel />
    </div>
</x-app-layout>