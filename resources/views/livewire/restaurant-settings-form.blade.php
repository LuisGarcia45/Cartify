@php
    $resolveTextColor = static function (string $hex): string {
        $sanitized = ltrim($hex, '#');

        if (strlen($sanitized) !== 6) {
            return '#0f172a';
        }

        $red = hexdec(substr($sanitized, 0, 2));
        $green = hexdec(substr($sanitized, 2, 2));
        $blue = hexdec(substr($sanitized, 4, 2));
        $luminance = (($red * 299) + ($green * 587) + ($blue * 114)) / 1000;

        return $luminance > 150 ? '#0f172a' : '#ffffff';
    };
@endphp

<div class="space-y-6" x-data="{
    activeTab: 'general',
    appearanceHeaderBackground: $wire.entangle('publicMenuHeaderBackground').live,
    appearanceMainBackground: $wire.entangle('publicMenuMainBackground').live,
    appearanceHeroKicker: $wire.entangle('publicMenuHeroKicker').live,
    appearanceHeroTitle: $wire.entangle('publicMenuHeroTitle').live,
    appearanceHeroBody: $wire.entangle('publicMenuHeroBody').live,
    appearanceHeroGradientFrom: $wire.entangle('publicMenuHeroGradientFrom').live,
    appearanceHeroGradientVia: $wire.entangle('publicMenuHeroGradientVia').live,
    appearanceHeroGradientTo: $wire.entangle('publicMenuHeroGradientTo').live,
    appearanceSelectedPreset: $wire.entangle('selectedAppearancePreset').live,
    presetCarouselOffset: 0,
    restorePresetCarousel() {
        this.$nextTick(() => {
            if (this.$refs.presetTrack) {
                this.$refs.presetTrack.scrollLeft = this.presetCarouselOffset;
            }
        });
    },
    resolveTextColor(hex) {
        const sanitized = String(hex || '').replace('#', '');

        if (sanitized.length !== 6) {
            return '#0f172a';
        }

        const red = parseInt(sanitized.slice(0, 2), 16);
        const green = parseInt(sanitized.slice(2, 4), 16);
        const blue = parseInt(sanitized.slice(4, 6), 16);
        const luminance = ((red * 299) + (green * 587) + (blue * 114)) / 1000;

        return luminance > 150 ? '#0f172a' : '#ffffff';
    }
}" x-on:appearance-preset-applied.window="restorePresetCarousel()">
    <div class="app-note app-note-brand mb-8">
        <p class="mb-2 text-xs font-medium uppercase tracking-wide text-[color:var(--app-muted)]">Tu menú en línea</p>
        <div>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <code class="flex-1 break-all rounded-2xl border border-[color:var(--app-stroke)] bg-white/82 px-3 py-2 text-sm text-[color:var(--app-brand-deep)]" id="public-menu-url">{{ route('public.menu', ['restaurant' => $restaurant->slug]) }}</code>
                <div class="flex flex-wrap gap-2 shrink-0">
                    <button type="button" data-action="copy-public-menu-url" class="app-muted-btn gap-2 text-sm">
                        <iconify-icon icon="mdi:content-copy" class="text-lg"></iconify-icon>
                        Copiar
                    </button>
                    <a href="{{ route('public.menu', ['restaurant' => $restaurant->slug]) }}" target="_blank" rel="noopener noreferrer" class="app-primary-btn inline-block gap-2 text-center text-sm">
                        <iconify-icon icon="mdi:open-in-new" class="text-lg"></iconify-icon>
                        Abrir
                    </a>
                    <a href="{{ route('restaurant.qr') }}" class="app-muted-btn inline-flex gap-2 text-sm">
                        <iconify-icon icon="mdi:qrcode-scan" class="text-lg"></iconify-icon>
                        Ver QR
                    </a>
                </div>
            </div>
            <p class="mt-3 text-xs text-[color:var(--app-muted)]">Abre el QR en una vista separada para imprimirlo o descargarlo como imagen.</p>
        </div>
    </div>

    <div class="flex flex-wrap gap-3">
        <button type="button" x-on:click="activeTab = 'general'" x-bind:class="activeTab === 'general' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/55 text-[color:var(--app-brand-deep)] shadow-[0_14px_28px_rgba(29,99,201,0.12)]' : 'border-[color:var(--app-stroke)] bg-white text-[color:var(--app-muted)]'" class="inline-flex items-center gap-2 rounded-2xl border px-4 py-2.5 text-sm font-semibold transition">
            <iconify-icon icon="mdi:storefront-outline" class="text-lg"></iconify-icon>
            General
        </button>
        <button type="button" x-on:click="activeTab = 'appearance'" x-bind:class="activeTab === 'appearance' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/55 text-[color:var(--app-brand-deep)] shadow-[0_14px_28px_rgba(29,99,201,0.12)]' : 'border-[color:var(--app-stroke)] bg-white text-[color:var(--app-muted)]'" class="inline-flex items-center gap-2 rounded-2xl border px-4 py-2.5 text-sm font-semibold transition">
            <iconify-icon icon="mdi:palette-outline" class="text-lg"></iconify-icon>
            Apariencia del menú público
        </button>
    </div>

    <form wire:submit.prevent="save" enctype="multipart/form-data" class="space-y-6">
        <div x-show="activeTab === 'general'" x-cloak class="rounded-3xl border border-[color:var(--app-stroke)] bg-white/90 p-5 shadow-[0_18px_38px_rgba(15,23,42,0.06)] sm:p-6">
            <div class="mb-5">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-brand)]">Configuración general</p>
                <h3 class="mt-1 text-lg font-semibold text-[color:var(--app-ink)]">Identidad y contacto del restaurante</h3>
                <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Aquí defines el nombre público, la URL de la carta y los elementos base que se reutilizan en el resto del sistema.</p>
            </div>

            <div class="space-y-6">
                <div>
                    <x-input-label for="name" :value="__('Nombre del restaurante')" />
                    <x-text-input id="name" wire:model="name" type="text" class="mt-1 block w-full" required autofocus />
                    <x-input-error class="mt-2" :messages="$errors->get('name')" />
                </div>

                <div>
                    <x-input-label for="slug" :value="__('URL pública (slug)')" />
                    <x-text-input id="slug" wire:model.live="slug" type="text" class="mt-1 block w-full font-mono text-sm" required />
                    <p class="mt-1 text-xs text-[color:var(--app-muted)]">Solo letras minúsculas, números y guiones. La carta estará en <span class="font-mono">/m/<span id="slug-preview">{{ $slug }}</span></span></p>
                    <x-input-error class="mt-2" :messages="$errors->get('slug')" />
                </div>

                <div>
                    <x-input-label for="whatsapp_number" :value="__('WhatsApp (opcional)')" />
                    <x-text-input id="whatsapp_number" wire:model="whatsappNumber" type="text" class="mt-1 block w-full" placeholder="+34 600 000 000" />
                    <p class="mt-1 text-xs text-[color:var(--app-muted)]">Se mostrará un botón flotante en la carta pública.</p>
                    <x-input-error class="mt-2" :messages="$errors->get('whatsappNumber')" />
                </div>

                <div>
                    <x-input-label for="logo" :value="__('Logo (opcional)')" />
                    @if($restaurant->logo)
                        <div class="mt-2 mb-2 flex items-center gap-4">
                            <img src="{{ asset('storage/'.$restaurant->logo) }}" alt="" class="h-16 w-auto rounded-2xl border border-[color:var(--app-stroke)] bg-white/90 p-1">
                            <label class="inline-flex items-center gap-2 text-sm text-[color:var(--app-ink)]/84">
                                <input type="checkbox" wire:model="removeLogo" class="rounded border-[color:var(--app-stroke)] text-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.18)]">
                                Quitar logo actual
                            </label>
                        </div>
                    @endif
                    <input id="logo" wire:model="logo" type="file" accept="image/*" class="mt-1 block w-full text-sm text-[color:var(--app-muted)] file:mr-4 file:rounded-2xl file:border-0 file:bg-[color:var(--app-brand-soft)] file:px-4 file:py-2 file:text-sm file:font-medium file:text-[color:var(--app-brand-deep)] hover:file:bg-[rgba(29,99,201,0.18)]" />
                    <x-input-error class="mt-2" :messages="$errors->get('logo')" />
                </div>
            </div>
        </div>

        <div x-show="activeTab === 'appearance'" x-cloak class="rounded-3xl border border-[color:var(--app-stroke)] bg-white/90 p-5 shadow-[0_18px_38px_rgba(15,23,42,0.06)] sm:p-6">
            <div class="mb-5">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-brand)]">Apariencia del menú público</p>
                <h3 class="mt-1 text-lg font-semibold text-[color:var(--app-ink)]">Personaliza fondo principal y header</h3>
                <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Estos colores se aplican solo a la carta pública. No afectan el panel administrativo ni el módulo de promociones.</p>
            </div>

            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/35 px-4 py-3">
                <p class="text-sm text-[color:var(--app-muted)]">Puedes probar combinaciones libremente y volver al estilo base cuando quieras.</p>
                <button type="button" wire:click="resetPublicMenuAppearance" class="app-muted-btn gap-2 text-sm">
                    <iconify-icon icon="mdi:restore" class="text-lg"></iconify-icon>
                    Restablecer apariencia por defecto
                </button>
            </div>

            <div class="mb-6">
                <div class="flex items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-brand)]">Estilos definidos</p>
                        <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Aplica una base visual lista para usar. Después puedes ajustar colores y hero sin perder el estilo.</p>
                    </div>
                    <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1 text-xs font-medium text-[color:var(--app-muted)]">{{ collect($appearancePresets)->sum(fn ($groupPresets) => count($groupPresets)) }} presets</span>
                </div>

                @php
                    $flatAppearancePresets = collect($appearancePresets)
                        ->flatMap(function ($groupPresets, $groupKey) {
                            return collect($groupPresets)->map(function ($preset, $presetKey) use ($groupKey) {
                                return [
                                    'key' => $presetKey,
                                    'group_key' => $groupKey,
                                    'group_label' => $groupKey === 'negocio' ? 'Negocio' : 'General',
                                    'group_description' => $groupKey === 'negocio'
                                        ? 'Pensado para rubros concretos.'
                                        : 'Paleta versátil para cualquier carta.',
                                    'preset' => $preset,
                                ];
                            });
                        })
                        ->values();
                @endphp

                <div x-data class="mt-4 space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h4 class="text-sm font-semibold text-[color:var(--app-ink)]">Carrusel de estilos</h4>
                            <p class="mt-1 text-xs text-[color:var(--app-muted)]">Todos los presets están en una sola pista. Cada tarjeta indica si es un estilo general o pensado para un negocio específico.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-muted)]">{{ $flatAppearancePresets->count() }} estilos</span>
                            <button type="button" x-on:click="$refs.presetTrack.scrollBy({ left: -320, behavior: 'smooth' })" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-[color:var(--app-stroke)] bg-white text-[color:var(--app-muted)] transition hover:border-[color:var(--app-brand)] hover:text-[color:var(--app-brand)]">
                                <iconify-icon icon="mdi:chevron-left" class="text-lg"></iconify-icon>
                            </button>
                            <button type="button" x-on:click="$refs.presetTrack.scrollBy({ left: 320, behavior: 'smooth' })" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-[color:var(--app-stroke)] bg-white text-[color:var(--app-muted)] transition hover:border-[color:var(--app-brand)] hover:text-[color:var(--app-brand)]">
                                <iconify-icon icon="mdi:chevron-right" class="text-lg"></iconify-icon>
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2 text-[11px] font-medium text-[color:var(--app-muted)]">
                        <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1">General</span>
                        <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1">Negocio</span>
                    </div>

                    <div wire:ignore x-ref="presetTrack" x-on:scroll.passive="presetCarouselOffset = $event.target.scrollLeft" class="flex snap-x snap-mandatory gap-3 overflow-x-auto pb-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                        @foreach($flatAppearancePresets as $presetEntry)
                            @php
                                $presetKey = $presetEntry['key'];
                                $groupKey = $presetEntry['group_key'];
                                $preset = $presetEntry['preset'];
                            @endphp
                            <label
                                wire:key="appearance-preset-{{ $presetKey }}"
                                x-bind:class="appearanceSelectedPreset === '{{ $presetKey }}' ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]/22 shadow-[0_22px_40px_rgba(29,99,201,0.16)]' : 'border-[color:var(--app-stroke)] bg-white shadow-[0_14px_28px_rgba(15,23,42,0.06)] hover:-translate-y-0.5 hover:shadow-[0_18px_34px_rgba(15,23,42,0.1)]'"
                                class="group w-[290px] shrink-0 snap-start overflow-hidden rounded-[26px] border text-left transition sm:w-[320px]"
                            >
                                <input type="radio" x-model="appearanceSelectedPreset" x-on:change="presetCarouselOffset = $refs.presetTrack.scrollLeft; $wire.set('selectedAppearancePreset', '{{ $presetKey }}', true)" value="{{ $presetKey }}" class="sr-only">
                                <div class="relative px-4 py-4" style="background: linear-gradient(160deg, {{ $preset['header'] }} 0%, color-mix(in srgb, {{ $preset['header'] }} 70%, black 30%) 100%); color: {{ $resolveTextColor($preset['header']) }};">
                                    <div class="absolute inset-x-4 bottom-0 h-px" style="background: color-mix(in srgb, {{ $resolveTextColor($preset['header']) }} 18%, transparent 82%);"></div>
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.16em]" style="background: color-mix(in srgb, {{ $resolveTextColor($preset['header']) }} 14%, transparent 86%);">{{ $groupKey === 'negocio' ? 'Negocio' : 'General' }}</span>
                                            <div class="mt-2 flex items-center gap-2">
                                                <span class="inline-flex h-9 w-9 items-center justify-center rounded-2xl border text-lg" style="border-color: color-mix(in srgb, {{ $resolveTextColor($preset['header']) }} 16%, transparent 84%); background: color-mix(in srgb, {{ $resolveTextColor($preset['header']) }} 10%, transparent 90%);">
                                                    <iconify-icon icon="{{ $preset['icon'] ?? 'mdi:palette-outline' }}"></iconify-icon>
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="truncate text-sm font-semibold">{{ $preset['label'] }}</p>
                                                    <p class="mt-0.5 text-[11px] uppercase tracking-[0.18em] opacity-70">Header</p>
                                                </div>
                                            </div>
                                        </div>
                                        <span x-cloak x-show="appearanceSelectedPreset === '{{ $presetKey }}'" class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.16em]" style="background: color-mix(in srgb, {{ $resolveTextColor($preset['header']) }} 14%, transparent 86%);">
                                                <iconify-icon icon="mdi:check-bold" class="text-sm"></iconify-icon>
                                                Activo
                                            </span>
                                    </div>
                                </div>

                                <div class="min-h-[176px] px-4 py-4" style="background: linear-gradient(180deg, {{ $preset['main'] }} 0%, color-mix(in srgb, {{ $preset['main'] }} 82%, white 18%) 100%);">
                                    <div class="flex h-full flex-col justify-between gap-4">
                                        <div class="rounded-[22px] border px-3 py-3 shadow-sm" style="background: rgba(255,255,255,0.72); border-color: rgba(15,23,42,0.08); color: #0f172a;">
                                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-stone-500">Main</p>
                                            <p class="mt-1 text-sm font-semibold text-stone-900">{{ $preset['description'] }}</p>
                                            <p class="mt-2 text-[11px] font-medium uppercase tracking-[0.14em] text-stone-500">{{ $presetEntry['group_description'] }}</p>
                                            <p class="mt-2 text-xs leading-5 text-stone-600">{{ $preset['hero_title'] ?? 'Hero sugerido incluido en el preset.' }}</p>
                                            <div class="mt-3 flex flex-wrap gap-2 text-[11px] font-medium text-stone-600">
                                                <span class="rounded-full bg-stone-900/5 px-2.5 py-1">Hero</span>
                                                <span class="rounded-full bg-stone-900/5 px-2.5 py-1">Categorías</span>
                                                <span class="rounded-full bg-stone-900/5 px-2.5 py-1">Productos</span>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-2 gap-2 text-[11px] font-mono text-stone-600">
                                            <div class="rounded-2xl border border-stone-900/8 bg-white/55 px-3 py-2">
                                                <p class="font-semibold uppercase tracking-[0.14em] text-stone-500">Header</p>
                                                <p class="mt-1 truncate">{{ $preset['header'] }}</p>
                                            </div>
                                            <div class="rounded-2xl border border-stone-900/8 bg-white/55 px-3 py-2">
                                                <p class="font-semibold uppercase tracking-[0.14em] text-stone-500">Main</p>
                                                <p class="mt-1 truncate">{{ $preset['main'] }}</p>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2">
                                            <span class="h-3.5 w-3.5 rounded-full border border-white/70 shadow-sm" style="background: {{ $preset['hero_gradient_from'] ?? '#0f172a' }};"></span>
                                            <span class="h-3.5 w-3.5 rounded-full border border-white/70 shadow-sm" style="background: {{ $preset['hero_gradient_via'] ?? '#0f766e' }};"></span>
                                            <span class="h-3.5 w-3.5 rounded-full border border-white/70 shadow-sm" style="background: {{ $preset['hero_gradient_to'] ?? '#2563eb' }};"></span>
                                            <span class="text-[11px] font-medium text-stone-600">Gradiente del hero</span>
                                        </div>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="grid gap-6 xl:grid-cols-[minmax(0,0.95fr)_minmax(320px,1.05fr)]">
                <div class="space-y-6">
                    <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/45 p-4">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <x-input-label for="public_menu_header_background" :value="__('Background del header')" />
                                <p class="mt-1 text-xs text-[color:var(--app-muted)]">Se usa en la barra superior fija donde aparecen logo, nombre y accesos rápidos.</p>
                            </div>
                            <span x-text="appearanceHeaderBackground" class="inline-flex rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1 font-mono text-xs text-[color:var(--app-muted)]"></span>
                        </div>
                        <div class="mt-4 flex items-center gap-4">
                            <input id="public_menu_header_background" x-model="appearanceHeaderBackground" type="color" class="h-14 w-20 cursor-pointer rounded-2xl border border-[color:var(--app-stroke)] bg-white p-2">
                            <x-text-input x-model="appearanceHeaderBackground" type="text" class="block w-full font-mono text-sm" />
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuHeaderBackground')" />
                    </div>

                    <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/45 p-4">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <x-input-label for="public_menu_main_background" :value="__('Background del contenido principal')" />
                                <p class="mt-1 text-xs text-[color:var(--app-muted)]">Define el fondo base de la carta pública, detrás de categorías, productos y promociones.</p>
                            </div>
                            <span x-text="appearanceMainBackground" class="inline-flex rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1 font-mono text-xs text-[color:var(--app-muted)]"></span>
                        </div>
                        <div class="mt-4 flex items-center gap-4">
                            <input id="public_menu_main_background" x-model="appearanceMainBackground" type="color" class="h-14 w-20 cursor-pointer rounded-2xl border border-[color:var(--app-stroke)] bg-white p-2">
                            <x-text-input x-model="appearanceMainBackground" type="text" class="block w-full font-mono text-sm" />
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuMainBackground')" />
                    </div>

                    <div class="rounded-[26px] border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/45 p-4 sm:p-5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-sm font-semibold text-[color:var(--app-ink)]">Hero del menú</p>
                                <p class="mt-1 text-xs text-[color:var(--app-muted)]">Edita el bloque principal que recibe al cliente cuando abre la carta pública.</p>
                            </div>
                            <span class="rounded-full border border-[color:var(--app-stroke)] bg-white px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-muted)]">Editable</span>
                        </div>

                        <div class="mt-4 space-y-4">
                            <div>
                                <x-input-label for="public_menu_hero_kicker" :value="__('Etiqueta superior del hero')" />
                                <x-text-input id="public_menu_hero_kicker" x-model="appearanceHeroKicker" type="text" class="mt-1 block w-full" maxlength="80" />
                                <p class="mt-1 text-xs text-[color:var(--app-muted)]">Ejemplo: Lo mejor de tu carta, especial de la casa o pedido del día. Si lo dejas vacío, se restaurará el texto por defecto.</p>
                                <x-input-error class="mt-2" :messages="$errors->get('publicMenuHeroKicker')" />
                            </div>

                            <div>
                                <x-input-label for="public_menu_hero_title" :value="__('Título principal del hero')" />
                                <textarea id="public_menu_hero_title" x-model="appearanceHeroTitle" rows="3" maxlength="160" class="mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white/90 text-sm text-[color:var(--app-ink)] shadow-sm focus:border-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.18)]"></textarea>
                                <p class="mt-1 text-xs text-[color:var(--app-muted)]">Debe vender el menú en una sola idea clara y apetecible. Si lo dejas vacío, volverá al texto base.</p>
                                <x-input-error class="mt-2" :messages="$errors->get('publicMenuHeroTitle')" />
                            </div>

                            <div>
                                <x-input-label for="public_menu_hero_body" :value="__('Texto de apoyo del hero')" />
                                <textarea id="public_menu_hero_body" x-model="appearanceHeroBody" rows="4" maxlength="280" class="mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white/90 text-sm text-[color:var(--app-ink)] shadow-sm focus:border-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.18)]"></textarea>
                                <p class="mt-1 text-xs text-[color:var(--app-muted)]">Úsalo para orientar al cliente: combos, categorías destacadas o forma de pedir. Si lo dejas vacío, se usará la descripción predeterminada.</p>
                                <x-input-error class="mt-2" :messages="$errors->get('publicMenuHeroBody')" />
                            </div>

                            <div>
                                <div class="flex items-center justify-between gap-3">
                                    <x-input-label :value="__('Gradiente del hero')" />
                                    <span class="text-xs text-[color:var(--app-muted)]">Tres puntos de color para el bloque principal. Si borras un valor manual, vuelve al color por defecto.</span>
                                </div>

                                <div class="mt-2 grid gap-3 sm:grid-cols-3">
                                    <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-white/80 p-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-muted)]">Inicio</p>
                                        <div class="mt-3 flex items-center gap-3">
                                            <input x-model="appearanceHeroGradientFrom" type="color" class="h-12 w-16 cursor-pointer rounded-2xl border border-[color:var(--app-stroke)] bg-white p-2">
                                            <x-text-input x-model="appearanceHeroGradientFrom" type="text" class="block w-full font-mono text-sm" />
                                        </div>
                                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuHeroGradientFrom')" />
                                    </div>

                                    <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-white/80 p-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-muted)]">Centro</p>
                                        <div class="mt-3 flex items-center gap-3">
                                            <input x-model="appearanceHeroGradientVia" type="color" class="h-12 w-16 cursor-pointer rounded-2xl border border-[color:var(--app-stroke)] bg-white p-2">
                                            <x-text-input x-model="appearanceHeroGradientVia" type="text" class="block w-full font-mono text-sm" />
                                        </div>
                                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuHeroGradientVia')" />
                                    </div>

                                    <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-white/80 p-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-muted)]">Final</p>
                                        <div class="mt-3 flex items-center gap-3">
                                            <input x-model="appearanceHeroGradientTo" type="color" class="h-12 w-16 cursor-pointer rounded-2xl border border-[color:var(--app-stroke)] bg-white p-2">
                                            <x-text-input x-model="appearanceHeroGradientTo" type="text" class="block w-full font-mono text-sm" />
                                        </div>
                                        <x-input-error class="mt-2" :messages="$errors->get('publicMenuHeroGradientTo')" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-[28px] border border-[color:var(--app-stroke)] bg-[color:var(--app-panel)]/38 p-4 shadow-[0_16px_34px_rgba(15,23,42,0.06)] sm:p-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-brand)]">Vista previa rápida</p>
                    <p class="mt-2 text-sm text-[color:var(--app-muted)]">Así se verá la estructura base del menú público con tus colores actuales.</p>

                    <div class="mt-4 space-y-4">
                        <div class="overflow-hidden rounded-[28px] border border-stone-200/70 bg-white shadow-[0_20px_44px_rgba(15,23,42,0.1)]">
                            <div class="px-4 py-3" x-bind:style="`background: ${appearanceHeaderBackground}; color: ${resolveTextColor(appearanceHeaderBackground)};`">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <div class="flex h-10 w-10 items-center justify-center rounded-2xl border border-white/20" style="background: rgba(255,255,255,0.14);">
                                            <iconify-icon icon="mdi:storefront-outline" class="text-lg"></iconify-icon>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold">{{ $name ?: 'Mi restaurante' }}</p>
                                            <p class="text-xs opacity-75">Header del menú público</p>
                                        </div>
                                    </div>
                                    <div class="rounded-2xl px-3 py-2 text-xs font-semibold" style="background: rgba(255,255,255,0.16);">Pedir</div>
                                </div>
                            </div>

                            <div class="p-4 sm:p-5" x-bind:style="`background: radial-gradient(circle at top left, rgba(255,255,255,0.24), transparent 28%), linear-gradient(180deg, ${appearanceMainBackground} 0%, color-mix(in srgb, ${appearanceMainBackground} 78%, white 22%) 100%); color: ${resolveTextColor(appearanceMainBackground)};`">
                                <div class="rounded-[24px] px-4 py-5" x-bind:style="`background: linear-gradient(135deg, ${appearanceHeroGradientFrom} 0%, ${appearanceHeroGradientVia} 52%, ${appearanceHeroGradientTo} 100%); color: white;`">
                                    <p x-text="appearanceHeroKicker || 'Hero del menú'" class="text-[11px] font-semibold uppercase tracking-[0.24em] text-white/68"></p>
                                    <p x-text="appearanceHeroTitle || 'Elige tu antojo y completa tu pedido.'" class="mt-3 font-['Fraunces'] text-2xl font-semibold leading-tight"></p>
                                    <p x-text="appearanceHeroBody || 'Presenta tus destacados, promociones y categorías principales desde el primer vistazo.'" class="mt-3 max-w-xl text-sm leading-6 text-white/82"></p>
                                </div>

                                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                    <div class="rounded-[22px] border px-4 py-4 shadow-sm" style="background: rgba(255,255,255,0.72); border-color: rgba(15,23,42,0.08); color: #0f172a;">
                                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-stone-500">Categoría</p>
                                        <p class="mt-2 text-lg font-semibold">Entradas</p>
                                        <p class="mt-2 text-sm text-stone-600">Aquí vivirán productos, promociones y llamadas a la acción.</p>
                                    </div>
                                    <div class="rounded-[22px] border px-4 py-4 shadow-sm" style="background: rgba(255,255,255,0.72); border-color: rgba(15,23,42,0.08); color: #0f172a;">
                                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-stone-500">Producto</p>
                                        <p class="mt-2 text-lg font-semibold">Combo recomendado</p>
                                        <p class="mt-2 text-sm text-stone-600">El fondo principal ayuda a marcar el tono visual del menú completo.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-[28px] border border-stone-200/70 bg-[linear-gradient(180deg,#f8fafc,#eef2ff)] p-4 shadow-[0_18px_38px_rgba(15,23,42,0.08)]">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-brand)]">Vista móvil</p>
                                    <p class="mt-1 text-xs text-[color:var(--app-muted)]">Simulación compacta del primer scroll del menú.</p>
                                </div>
                                <span class="rounded-full border border-stone-300 bg-white px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-500">360 px</span>
                            </div>

                            <div class="mx-auto mt-4 w-[248px] overflow-hidden rounded-[32px] border-[8px] border-slate-900 bg-slate-900 shadow-[0_22px_40px_rgba(15,23,42,0.18)]">
                                <div class="flex items-center justify-center py-2">
                                    <div class="h-1.5 w-20 rounded-full bg-white/16"></div>
                                </div>

                                <div x-bind:style="`background: radial-gradient(circle at top left, rgba(255,255,255,0.2), transparent 24%), linear-gradient(180deg, ${appearanceMainBackground} 0%, color-mix(in srgb, ${appearanceMainBackground} 80%, white 20%) 100%); color: ${resolveTextColor(appearanceMainBackground)};`">
                                    <div class="px-3 py-3" x-bind:style="`background: ${appearanceHeaderBackground}; color: ${resolveTextColor(appearanceHeaderBackground)};`">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold">{{ $name ?: 'Mi restaurante' }}</p>
                                                <p class="text-[11px] opacity-75">Carta digital</p>
                                            </div>
                                            <span class="rounded-full px-2 py-1 text-[10px] font-semibold" style="background: rgba(255,255,255,0.16);">Pedir</span>
                                        </div>
                                    </div>

                                    <div class="p-3">
                                        <div class="rounded-[24px] px-3 py-4 text-white shadow-[0_18px_30px_rgba(15,23,42,0.18)]" x-bind:style="`background: linear-gradient(155deg, ${appearanceHeroGradientFrom} 0%, ${appearanceHeroGradientVia} 50%, ${appearanceHeroGradientTo} 100%);`">
                                            <p x-text="appearanceHeroKicker" class="text-[10px] font-semibold uppercase tracking-[0.22em] text-white/68"></p>
                                            <p x-text="appearanceHeroTitle" class="mt-2 font-['Fraunces'] text-lg font-semibold leading-tight"></p>
                                            <p x-text="appearanceHeroBody" class="mt-2 text-xs leading-5 text-white/82"></p>
                                        </div>

                                        <div class="mt-3 grid gap-2">
                                            <div class="rounded-[20px] border border-stone-900/8 bg-white/78 px-3 py-3 text-slate-900 shadow-sm">
                                                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-500">Categoría</p>
                                                <p class="mt-1 text-sm font-semibold">Promos y destacados</p>
                                            </div>
                                            <div class="rounded-[20px] border border-stone-900/8 bg-white/78 px-3 py-3 text-slate-900 shadow-sm">
                                                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-500">Producto</p>
                                                <p class="mt-1 text-sm font-semibold">Combo recomendado</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-form-actions items-center justify-between gap-3">
            <p class="text-sm text-[color:var(--app-muted)]">Guarda aquí la base visual y operativa del restaurante. La pestaña Apariencia solo modifica la carta pública.</p>
            <x-primary-button wire:loading.attr="disabled" wire:target="save,logo,promoImage">
                <span wire:loading.remove wire:target="save,logo,promoImage">{{ __('Guardar cambios') }}</span>
                <span wire:loading wire:target="save,logo,promoImage">{{ __('Guardando...') }}</span>
            </x-primary-button>
        </div>
    </form>
</div>