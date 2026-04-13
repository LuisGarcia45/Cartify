<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="system-kicker">Edicion</p>
            <h2 class="text-3xl font-semibold leading-tight text-[color:var(--app-ink)]">{{ __('Editar Mesa') }}</h2>
            <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Ajusta capacidad y estado de la mesa con el mismo lenguaje visual del resto de pestañas.</p>
        </div>
    </x-slot>

    <livewire:table-form :table="$table" />
</x-app-layout>