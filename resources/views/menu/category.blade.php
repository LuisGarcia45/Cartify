<x-app-layout>
    <x-slot name="header">
        <div class="menu-header-bar">
            <div class="flex items-start gap-4">
                <a href="{{ route('menu.index') }}" class="menu-back-link" aria-label="Volver al menu">
                    <iconify-icon icon="mdi:arrow-left" class="text-[1.35rem]"></iconify-icon>
                </a>
                <div class="app-page-title-row">
                    <span class="app-page-icon" aria-hidden="true">
                        <iconify-icon icon="mdi:food-outline"></iconify-icon>
                    </span>
                    <div>
                        <p class="menu-eyebrow">Detalle de categoria</p>
                        <h2 class="menu-header-title">
                            {{ $category->name }}
                        </h2>
                        <p class="menu-header-subtitle">Administra productos, disponibilidad y control de stock desde una sola vista.</p>
                    </div>
                </div>
            </div>
            <button type="button" x-data x-on:click="$dispatch('menu-request-new-product-modal')"
                    class="app-primary-btn menu-header-cta gap-2">
                <iconify-icon icon="mdi:plus-box-outline" class="text-lg"></iconify-icon>
                Nuevo Producto
            </button>
        </div>
    </x-slot>

    <livewire:menu-category-products-panel :category-id="$category->id" />
</x-app-layout>