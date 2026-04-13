<x-app-layout>
    <x-slot name="header">
        <div class="menu-header-bar">
            <div class="app-page-title-row">
                <span class="app-page-icon" aria-hidden="true">
                    <iconify-icon icon="mdi:book-open-page-variant-outline"></iconify-icon>
                </span>
                <div>
                    <p class="menu-eyebrow">Panel de menu</p>
                    <h2 class="menu-header-title">
                        {{ __('Mi Menú') }}
                    </h2>
                    <p class="menu-header-subtitle">Organiza la carta de {{ $restaurant->name }} con una estructura clara y lista para crecer.</p>
                </div>
            </div>
            <a href="{{ route('public.menu', ['restaurant' => $restaurant->slug]) }}" target="_blank" rel="noopener noreferrer"
               class="app-primary-btn menu-header-cta gap-2">
                <iconify-icon icon="mdi:open-in-new" class="text-lg"></iconify-icon>
                Ver carta publica
            </a>
        </div>
    </x-slot>

    <section class="menu-hero">
        <div class="menu-hero-grid menu-hero-grid-tight">
            <div class="menu-hero-copy">
                <span class="app-heading-chip">Operacion del menu</span>
                <h3 class="menu-hero-title">Controla categorias, productos y combos desde una sola vista operativa.</h3>
                <p class="menu-hero-text">
                    Manten la carta ordenada, revisa rapido cuanto contenido esta visible y abre la version publica cuando necesites validar como la veran tus clientes.
                </p>
                <div class="menu-hero-actions">
                    <button type="button" x-data x-on:click="$dispatch('menu-request-new-category-modal')" class="app-primary-btn gap-2">
                        <iconify-icon icon="mdi:shape-outline" class="text-lg"></iconify-icon>
                        Nueva categoria
                    </button>
                    <a href="{{ route('promotions.index') }}" class="app-muted-btn gap-2">
                        <iconify-icon icon="mdi:brightness-percent" class="text-lg"></iconify-icon>
                        Promociones
                    </a>
                    <a href="{{ route('restaurant.qr') }}" class="app-muted-btn gap-2">
                        <iconify-icon icon="mdi:qrcode" class="text-lg"></iconify-icon>
                        QR del restaurante
                    </a>
                </div>
            </div>

            <div class="menu-hero-stats">
                <article class="menu-stat-card menu-stat-card-primary">
                    <span class="menu-stat-label">Estructura base</span>
                    <strong class="menu-stat-value">{{ $menuMetrics['category_count'] }}</strong>
                    <p class="menu-stat-footnote">{{ $menuMetrics['product_count'] }} productos distribuidos en categorias activas.</p>
                </article>

                <article class="menu-stat-card menu-stat-card-accent">
                    <span class="menu-stat-label">Carta visible</span>
                    <strong class="menu-stat-value menu-stat-value-sm">{{ $menuMetrics['available_product_count'] }} productos</strong>
                    <p class="menu-stat-footnote">{{ $menuMetrics['available_combo_count'] }} combos listos para mostrarse en la carta publica.</p>
                </article>

                <article class="menu-stat-card">
                    <span class="menu-stat-label">Impulso comercial</span>
                    <strong class="menu-stat-value menu-stat-value-sm">{{ $menuMetrics['combo_count'] }} combos</strong>
                    <p class="menu-stat-footnote">{{ $menuMetrics['promotion_count'] }} promociones configuradas para reforzar la venta.</p>
                </article>
            </div>
        </div>
    </section>

    <livewire:menu-categories-panel :restaurant-id="$restaurant->id" />

    <livewire:menu-combos-panel :restaurant-id="$restaurant->id" />
</x-app-layout>