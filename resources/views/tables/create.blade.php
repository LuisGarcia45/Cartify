<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="system-kicker">Nueva mesa</p>
            <h2 class="text-3xl font-semibold leading-tight text-[color:var(--app-ink)]">{{ __('Nueva Mesa') }}</h2>
            <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Crea una mesa con una ficha mas clara y visualmente alineada con todo el sistema.</p>
        </div>
    </x-slot>

    <livewire:table-form />
</x-app-layout>