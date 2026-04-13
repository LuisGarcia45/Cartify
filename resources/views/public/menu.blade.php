@extends('layouts.public')

@section('title', $restaurant->name.' - Carta Digital')

@push('head')
    @if($restaurant->logo)
        @php
            $logoUrl = asset('storage/'.$restaurant->logo);
        @endphp
        <link rel="icon" href="{{ $logoUrl }}" sizes="any">
        <link rel="apple-touch-icon" href="{{ $logoUrl }}">
    @endif
    @if(($table ?? false) && ($canPlaceTableOrder ?? false))
        <meta name="csrf-token" content="{{ csrf_token() }}">
    @endif
@endpush

@section('content')
    @php
        $headerBackground = $restaurant->resolved_public_menu_header_background;
        $mainBackground = $restaurant->resolved_public_menu_main_background;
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
        $headerTextColor = $resolveTextColor($headerBackground);
        $mainTextColor = $resolveTextColor($mainBackground);
        $heroGradientFrom = $restaurant->resolved_public_menu_hero_gradient_from;
        $heroGradientVia = $restaurant->resolved_public_menu_hero_gradient_via;
        $heroGradientTo = $restaurant->resolved_public_menu_hero_gradient_to;
        $categoryCount = $categories->count();
        $comboCount = $combos->count();
        $hasTableContext = (bool) ($table ?? false);
        $canPlaceTableOrder = (bool) ($canPlaceTableOrder ?? false);
        $activePromotions = $restaurant->promotions;
        $stripPromotions = $activePromotions->where('display_mode', 'strip')->values();
        $popupPromotions = $activePromotions->where('display_mode', 'popup')->values();
        $inlinePromotions = $activePromotions->where('display_mode', 'inline')->values();
        $categoryPromotions = $activePromotions->where('display_mode', 'category')->groupBy('category_id');
        $resolveCategoryIcon = static function ($category): string {
            $manualIcon = data_get($category, 'resolved_icon') ?: data_get($category, 'icon');

            if (filled($manualIcon)) {
                return $manualIcon;
            }

            $normalized = \Illuminate\Support\Str::lower((string) data_get($category, 'name', ''));

            return match (true) {
                \Illuminate\Support\Str::contains($normalized, ['bebida', 'cafe', 'café', 'jugo', 'refresco', 'coctel', 'cocktail', 'bar']) => 'mdi:cup-outline',
                \Illuminate\Support\Str::contains($normalized, ['pizza', 'hamburgues', 'burger', 'sandwich', 'sándwich', 'wrap']) => 'mdi:hamburger',
                \Illuminate\Support\Str::contains($normalized, ['pollo', 'carne', 'parrilla', 'asado', 'costilla']) => 'mdi:food-steak',
                \Illuminate\Support\Str::contains($normalized, ['pasta', 'fideo', 'spaghetti', 'lasagna', 'lasaña']) => 'mdi:pasta',
                \Illuminate\Support\Str::contains($normalized, ['sopa', 'caldo', 'ramen']) => 'mdi:noodles',
                \Illuminate\Support\Str::contains($normalized, ['ensalada', 'veg', 'saludable']) => 'mdi:food-apple-outline',
                \Illuminate\Support\Str::contains($normalized, ['postre', 'postres', 'helado', 'helados', 'torta', 'dulce', 'waffle']) => 'mdi:cake-variant',
                \Illuminate\Support\Str::contains($normalized, ['desayuno', 'brunch']) => 'mdi:coffee-outline',
                \Illuminate\Support\Str::contains($normalized, ['entrada', 'piqueo', 'aperitivo', 'snack']) => 'mdi:food-croissant',
                default => 'mdi:silverware-fork-knife',
            };
        };
        $hexToRgb = static function (string $hex): ?string {
            if (! preg_match('/^#([0-9a-fA-F]{6})$/', $hex)) {
                return null;
            }

            return implode(', ', [
                hexdec(substr($hex, 1, 2)),
                hexdec(substr($hex, 3, 2)),
                hexdec(substr($hex, 5, 2)),
            ]);
        };
        $resolveCategoryPalette = static function ($category) use ($hexToRgb): array {
            $manualAccent = data_get($category, 'accent_color');

            if (filled($manualAccent) && $hexToRgb($manualAccent)) {
                return [
                    'accent' => $hexToRgb($manualAccent),
                    'soft' => '255, 255, 255',
                    'strong' => $hexToRgb($manualAccent),
                ];
            }

            $categoryName = (string) data_get($category, 'name', '');
            $normalized = \Illuminate\Support\Str::lower($categoryName);

            $knownPalettes = [
                [['bebida', 'cafe', 'café', 'jugo', 'refresco', 'coctel', 'cocktail', 'bar'], ['15, 118, 110', '240, 253, 250', '204, 251, 241']],
                [['pizza', 'hamburgues', 'burger', 'sandwich', 'sándwich', 'wrap'], ['234, 88, 12', '255, 247, 237', '254, 215, 170']],
                [['pollo', 'carne', 'parrilla', 'asado', 'costilla'], ['220, 38, 38', '254, 242, 242', '254, 202, 202']],
                [['pasta', 'fideo', 'spaghetti', 'lasagna', 'lasaña'], ['202, 138, 4', '254, 252, 232', '254, 240, 138']],
                [['sopa', 'caldo', 'ramen'], ['2, 132, 199', '240, 249, 255', '186, 230, 253']],
                [['ensalada', 'veg', 'saludable'], ['22, 163, 74', '240, 253, 244', '187, 247, 208']],
                [['postre', 'postres', 'helado', 'helados', 'torta', 'dulce', 'waffle'], ['190, 24, 93', '253, 242, 248', '251, 207, 232']],
                [['desayuno', 'brunch'], ['217, 119, 6', '255, 251, 235', '253, 230, 138']],
                [['entrada', 'piqueo', 'aperitivo', 'snack'], ['124, 58, 237', '245, 243, 255', '221, 214, 254']],
            ];

            foreach ($knownPalettes as [$keywords, $palette]) {
                if (\Illuminate\Support\Str::contains($normalized, $keywords)) {
                    return [
                        'accent' => $palette[0],
                        'soft' => $palette[1],
                        'strong' => $palette[2],
                    ];
                }
            }

            $fallbackPalettes = [
                ['79, 70, 229', '238, 242, 255', '199, 210, 254'],
                ['8, 145, 178', '236, 254, 255', '165, 243, 252'],
                ['217, 70, 239', '253, 244, 255', '245, 208, 254'],
                ['245, 158, 11', '255, 251, 235', '253, 230, 138'],
                ['34, 197, 94', '240, 253, 244', '187, 247, 208'],
                ['239, 68, 68', '254, 242, 242', '254, 202, 202'],
            ];

            $palette = $fallbackPalettes[abs(crc32($categoryName)) % count($fallbackPalettes)];

            return [
                'accent' => $palette[0],
                'soft' => $palette[1],
                'strong' => $palette[2],
            ];
        };
        $resolveCategoryStyle = static function ($category) use ($resolveCategoryPalette): string {
            $palette = $resolveCategoryPalette($category);

            return sprintf(
                '--category-accent:%s; --category-soft:rgb(%s); --category-strong:rgb(%s);',
                $palette['accent'],
                $palette['soft'],
                $palette['strong'],
            );
        };
    @endphp

    <div class="min-h-screen" style="background: radial-gradient(circle at top left, rgba(255,255,255,0.22), transparent 24%), radial-gradient(circle at top right, rgba(15,23,42,0.08), transparent 26%), linear-gradient(180deg, {{ $mainBackground }} 0%, color-mix(in srgb, {{ $mainBackground }} 82%, white 18%) 100%); color: {{ $mainTextColor }};">
    @if($popupPromotions->isNotEmpty())
        <div x-data="{ open: true }" x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/55 px-4 py-8 backdrop-blur-sm">
            <div class="absolute inset-0" x-on:click="open = false"></div>
            <div class="relative z-10 w-full max-w-3xl">
                <button type="button" x-on:click="open = false" class="absolute right-3 top-3 z-20 rounded-full bg-white/90 p-2 text-slate-700 shadow-sm transition hover:bg-white">
                    <iconify-icon icon="mdi:close" class="text-xl"></iconify-icon>
                </button>
                <x-public-menu-promotion-carousel :promotions="$popupPromotions" class="shadow-[0_24px_60px_rgba(15,23,42,0.22)]" />
            </div>
        </div>
    @endif

    {{-- Header sticky --}}
    <header class="sticky top-0 z-40 border-b backdrop-blur-xl transition-all duration-300" style="background: color-mix(in srgb, {{ $headerBackground }} 88%, transparent 12%); border-color: color-mix(in srgb, {{ $headerTextColor }} 16%, transparent 84%); color: {{ $headerTextColor }};">
        <div class="mx-auto max-w-7xl px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    @if($restaurant->logo)
                        <img src="{{ asset('storage/'.$restaurant->logo) }}"
                             alt="{{ $restaurant->name }}"
                             class="h-11 w-11 shrink-0 rounded-2xl object-contain p-1 shadow-sm" style="border: 1px solid color-mix(in srgb, {{ $headerTextColor }} 12%, transparent 88%); background: rgba(255,255,255,0.22);">
                    @endif
                    <div class="min-w-0">
                        <h1 class="truncate text-base font-semibold tracking-tight sm:text-lg">{{ $restaurant->name }}</h1>
                        <p class="text-xs opacity-75 sm:text-sm">
                            @if($hasTableContext)
                                Pedido desde {{ $table->number }}
                            @else
                                Carta digital
                            @endif
                        </p>
                    </div>
                </div>
                
                @if($hasTableContext && $canPlaceTableOrder)
                    <button id="cart-toggle" 
                            class="relative inline-flex shrink-0 items-center gap-1.5 rounded-2xl px-3 py-2 text-xs font-medium shadow-[0_12px_24px_rgba(15,50,104,0.22)] transition hover:brightness-105 sm:text-sm" style="background: linear-gradient(135deg, {{ $headerTextColor === '#ffffff' ? '#ffffff22' : '#1d4ed8' }}, {{ $headerTextColor === '#ffffff' ? '#ffffff12' : '#0f3268' }}); color: {{ $headerTextColor }}; border: 1px solid color-mix(in srgb, {{ $headerTextColor }} 16%, transparent 84%);">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <span id="cart-count">0</span>
                    </button>
                @elseif($hasTableContext)
                    <span class="inline-flex shrink-0 items-center rounded-2xl border px-3 py-2 text-xs font-medium sm:text-sm" style="border-color: color-mix(in srgb, {{ $headerTextColor }} 16%, transparent 84%); color: {{ $headerTextColor }}; background: color-mix(in srgb, {{ $headerTextColor }} 8%, transparent 92%);">
                        Pedido en curso
                    </span>
                @elseif($restaurant->whatsapp_url)
                    <a href="{{ $restaurant->whatsapp_url }}"
                       target="_blank" rel="noopener noreferrer"
                              class="inline-flex shrink-0 items-center gap-1.5 rounded-2xl px-3 py-2 text-xs font-medium shadow-[0_12px_24px_rgba(22,163,74,0.2)] transition hover:brightness-105 sm:text-sm" style="background: linear-gradient(135deg, {{ $headerTextColor === '#ffffff' ? '#16a34a' : '#0f766e' }}, {{ $headerTextColor === '#ffffff' ? '#0f766e' : '#115e59' }}); color: #ffffff;">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                        </svg>
                        Pedir
                    </a>
                @endif
            </div>
        </div>
    </header>

    @if($stripPromotions->isNotEmpty())
        <div class="sticky top-[69px] z-30 border-b px-4 py-3 backdrop-blur-xl sm:px-6 lg:px-8" style="background: color-mix(in srgb, {{ $headerBackground }} 78%, transparent 22%); border-color: color-mix(in srgb, {{ $headerTextColor }} 12%, transparent 88%);">
            <div class="mx-auto max-w-7xl space-y-3">
                <x-public-menu-promotion-carousel :promotions="$stripPromotions" class="shadow-[0_14px_28px_rgba(15,23,42,0.1)]" />
            </div>
        </div>
    @endif

    {{-- Contenido principal --}}
        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-10">
            <section class="overflow-hidden rounded-[32px] border border-[rgba(120,113,108,0.18)] text-white shadow-[0_24px_60px_rgba(15,23,42,0.18)]" style="background: linear-gradient(135deg, {{ $heroGradientFrom }} 0%, {{ $heroGradientVia }} 54%, {{ $heroGradientTo }} 100%);" data-reveal="hero">
                <div class="px-5 py-6 sm:px-8 sm:py-8 lg:px-10 lg:py-10">
                    <div class="max-w-4xl">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.28em] text-white/68">{{ $restaurant->resolved_public_menu_hero_kicker }}</p>
                        <h2 class="mt-3 font-['Fraunces'] text-3xl font-semibold leading-tight text-white sm:text-4xl lg:text-5xl">{{ $restaurant->resolved_public_menu_hero_title }}</h2>
                        <p class="mt-4 max-w-3xl text-sm leading-7 text-white/82 sm:text-base">{{ $restaurant->resolved_public_menu_hero_body }}</p>

                        <div class="mt-6 flex flex-wrap gap-3">
                            <span class="inline-flex items-center gap-2 rounded-full border border-white/18 bg-white/10 px-4 py-2 text-sm font-medium text-white/92"><iconify-icon icon="mdi:shape-outline" class="text-base"></iconify-icon>{{ $categoryCount }} categorías</span>
                            @if($comboCount > 0)
                                <span class="inline-flex items-center gap-2 rounded-full border border-white/18 bg-white/10 px-4 py-2 text-sm font-medium text-white/92"><iconify-icon icon="mdi:food-takeout-box-outline" class="text-base"></iconify-icon>{{ $comboCount }} combos</span>
                            @endif
                            <span class="inline-flex items-center gap-2 rounded-full border border-white/18 bg-white/10 px-4 py-2 text-sm font-medium text-white/92"><iconify-icon icon="mdi:silverware-fork-knife" class="text-base"></iconify-icon>{{ $productCount }} productos</span>
                            @if($startingPrice !== null)
                                <span class="inline-flex items-center gap-2 rounded-full border border-white/18 bg-white/10 px-4 py-2 text-sm font-medium text-white/92"><iconify-icon icon="mdi:cash-fast" class="text-base"></iconify-icon>Desde S/ {{ number_format((float) $startingPrice, 2) }}</span>
                            @endif
                            @if($hasTableContext)
                                <span class="inline-flex items-center gap-2 rounded-full border border-white/18 bg-white/10 px-4 py-2 text-sm font-medium text-white/92"><iconify-icon icon="mdi:table-chair" class="text-base"></iconify-icon>{{ $table->number }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            @if($hasTableContext && ! $canPlaceTableOrder)
                <section class="mt-6 rounded-[28px] border border-amber-200 bg-[linear-gradient(135deg,rgba(255,247,237,0.95),rgba(255,255,255,0.98))] p-5 text-stone-800 shadow-[0_18px_36px_rgba(120,53,15,0.08)]" data-reveal>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-amber-700">Pedido temporalmente bloqueado</p>
                            <h3 class="mt-2 font-['Fraunces'] text-2xl font-semibold text-stone-900">Esta mesa ya tiene una orden activa</h3>
                            <p class="mt-3 max-w-3xl text-sm leading-7 text-stone-600">{{ $tableOrderingMessage }}</p>
                            <p class="mt-2 max-w-3xl text-sm leading-7 text-stone-600">Puedes seguir revisando la carta, pero el carrito se habilitará cuando la orden actual sea pagada o cancelada.</p>
                        </div>
                        <span class="inline-flex items-center gap-2 self-start rounded-full border border-amber-200 bg-white px-4 py-2 text-sm font-medium text-amber-800 shadow-sm">
                            <iconify-icon icon="mdi:receipt-text-clock-outline" class="text-base"></iconify-icon>
                            {{ $table->number }} ocupada
                        </span>
                    </div>
                </section>
            @endif

            <div class="public-menu-root {{ $hasTableContext ? 'public-menu-root--table' : 'public-menu-root--default' }} mt-8 lg:grid lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-8" data-public-menu-root @if($hasTableContext && $canPlaceTableOrder) data-table-qr="{{ $table->qr_code }}" data-order-url="{{ route('order.store', ['restaurant' => $restaurant->slug]) }}" @endif>
                <aside class="hidden lg:block">
                    <div class="sticky top-24 rounded-[28px] border border-stone-200/70 bg-white/78 p-5 shadow-[0_18px_38px_rgba(15,23,42,0.08)] backdrop-blur-md">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-stone-500">Navegación</p>
                        <h3 class="mt-2 text-lg font-semibold text-stone-900">Categorías</h3>
                        <nav class="mt-4 space-y-2">
                            @if($combos->isNotEmpty())
                                <a href="#combos" class="public-menu-category-link flex items-center justify-between rounded-2xl px-3 py-2 text-sm font-medium text-stone-700 transition hover:text-stone-900">
                                    <span class="flex min-w-0 items-center gap-3">
                                        <span class="public-menu-category-icon inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-2xl transition bg-amber-50 text-amber-700">
                                            <iconify-icon icon="mdi:food-takeout-box-outline" class="text-lg"></iconify-icon>
                                        </span>
                                        <span class="truncate">Combos</span>
                                    </span>
                                    <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs text-stone-500">{{ $comboCount }}</span>
                                </a>
                            @endif
                            @foreach($categories as $category)
                                <a href="#category-{{ $category->id }}" data-category-link="{{ $category->id }}" style="{{ $resolveCategoryStyle($category) }}" class="public-menu-category-link flex items-center justify-between rounded-2xl px-3 py-2 text-sm font-medium text-stone-700 transition hover:text-stone-900">
                                    <span class="flex min-w-0 items-center gap-3">
                                        <span class="public-menu-category-icon inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-2xl transition">
                                            <iconify-icon icon="{{ $resolveCategoryIcon($category) }}" class="text-lg"></iconify-icon>
                                        </span>
                                        <span class="truncate">{{ $category->name }}</span>
                                    </span>
                                    <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs text-stone-500">{{ $category->products->count() }}</span>
                                </a>
                            @endforeach
                        </nav>

                        <div class="mt-5 rounded-2xl bg-stone-50 p-4 text-sm text-stone-600">
                            <p class="font-semibold text-stone-900">
                                @if($hasTableContext && $canPlaceTableOrder)
                                    Pide sin esperar
                                @elseif($hasTableContext)
                                    Pedido en curso
                                @else
                                    ¿Quieres pedir directo?
                                @endif
                            </p>
                            <p class="mt-2 leading-6">
                                @if($hasTableContext && $canPlaceTableOrder)
                                    Toca “Agregar” en cada producto y abre el carrito cuando quieras revisar tu orden.
                                @elseif($hasTableContext)
                                    La mesa ya tiene una orden activa. Revisa la carta mientras el equipo termina el pedido actual.
                                @elseif($restaurant->whatsapp_url)
                                    Usa el acceso directo por WhatsApp para enviar tu pedido con más contexto al negocio.
                                @else
                                    Explora la carta completa y elige lo que más te interese.
                                @endif
                            </p>
                        </div>
                    </div>
                </aside>

                <div class="min-w-0">
                    @if($inlinePromotions->isNotEmpty())
                        <div class="mb-6 space-y-4">
                            <x-public-menu-promotion-carousel :promotions="$inlinePromotions" />
                        </div>
                    @endif

                    <div class="mb-5 flex gap-2 overflow-x-auto pb-1 lg:hidden" data-reveal>
                        @if($combos->isNotEmpty())
                            <a href="#combos" class="public-menu-category-chip whitespace-nowrap rounded-full border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-stone-700 shadow-sm transition">
                                <span class="inline-flex items-center gap-2">
                                    <iconify-icon icon="mdi:food-takeout-box-outline" class="text-base text-amber-700"></iconify-icon>
                                    Combos
                                </span>
                            </a>
                        @endif
                        @foreach($categories as $category)
                            <a href="#category-{{ $category->id }}" data-category-link="{{ $category->id }}" style="{{ $resolveCategoryStyle($category) }}" class="public-menu-category-chip whitespace-nowrap rounded-full border border-stone-200 bg-white px-4 py-2 text-sm font-medium text-stone-700 shadow-sm transition">
                                <span class="inline-flex items-center gap-2">
                                    <iconify-icon icon="{{ $resolveCategoryIcon($category) }}" class="public-menu-category-chip-icon text-base"></iconify-icon>
                                    {{ $category->name }}
                                </span>
                            </a>
                        @endforeach
                    </div>

                    @if($combos->isNotEmpty())
                        <section id="combos" class="public-menu-section mb-10 scroll-mt-28 lg:mb-12">
                            <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between" data-reveal>
                                <div>
                                    <h2 class="flex items-center gap-3 font-['Fraunces'] text-2xl font-semibold text-stone-900 sm:text-[2rem]">
                                        <span class="inline-flex h-11 w-11 items-center justify-center rounded-[18px] bg-amber-50 text-amber-700 shadow-sm">
                                            <iconify-icon icon="mdi:food-takeout-box-outline" class="text-xl"></iconify-icon>
                                        </span>
                                        <span>Combos</span>
                                    </h2>
                                    <p class="mt-2 max-w-2xl text-sm leading-7 text-stone-600">Agrupa varias categorías en una sola elección rápida para vender tickets más completos.</p>
                                </div>
                                <div class="inline-flex items-center self-start rounded-full border border-stone-200 bg-white/88 px-4 py-2 text-sm font-medium text-stone-600 shadow-sm">
                                    {{ $comboCount }} {{ $comboCount === 1 ? 'combo disponible' : 'combos disponibles' }}
                                </div>
                            </div>

                            <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
                                @foreach($combos as $combo)
                                    <article data-reveal style="--reveal-delay: {{ ($loop->index % 6) * 70 }}ms;" class="group overflow-hidden rounded-[28px] border border-amber-200/80 bg-[linear-gradient(180deg,rgba(255,251,235,0.98),rgba(255,255,255,0.94))] shadow-[0_14px_32px_rgba(120,53,15,0.08)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_22px_48px_rgba(120,53,15,0.12)]"
                                        @if($hasTableContext && $canPlaceTableOrder)
                                        data-item-type="combo"
                                        data-combo-id="{{ $combo->id }}"
                                        data-item-name="{{ $combo->name }}"
                                        data-item-price="{{ $combo->price }}"
                                        @endif>
                                        @if($combo->image_path)
                                            <div class="relative h-56 overflow-hidden bg-stone-100">
                                                <img src="{{ asset('storage/'.$combo->image_path) }}" alt="{{ $combo->name }}" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.04]">
                                                <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-slate-950/30 to-transparent"></div>
                                            </div>
                                        @endif
                                        <div class="flex h-full flex-col p-5">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="min-w-0">
                                                    <h3 class="text-lg font-semibold leading-snug text-stone-900">{{ $combo->name }}</h3>
                                                    <p class="mt-1 text-xs font-semibold uppercase tracking-[0.18em] text-amber-700">Combo recomendado</p>
                                                </div>
                                                <span class="shrink-0 rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-800">S/ {{ number_format((float) $combo->price, 2) }}</span>
                                            </div>

                                            <p class="mt-3 text-sm leading-7 text-stone-600">{{ $combo->description ?: 'Una combinación lista para resolver una elección completa en una sola tarjeta.' }}</p>

                                            <div class="mt-4 space-y-2 rounded-2xl border border-amber-100 bg-white/80 p-4">
                                                @foreach($combo->comboItems as $comboItem)
                                                    <div class="flex items-center justify-between gap-3 text-sm text-stone-700">
                                                        <span class="truncate">{{ $comboItem->product?->name ?? 'Producto' }}</span>
                                                        <span class="rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-600">x{{ $comboItem->quantity }}</span>
                                                    </div>
                                                @endforeach
                                            </div>

                                            <div class="mt-5 flex items-center justify-between gap-3 border-t border-stone-200/70 pt-4">
                                                <div class="text-xs text-stone-500">
                                                    @if($hasTableContext)
                                                        Agrégalo al pedido de {{ $table->number }}
                                                    @else
                                                        Disponible en la carta del restaurante
                                                    @endif
                                                </div>

                                                @if($hasTableContext && $canPlaceTableOrder)
                                                    <button type="button" data-add-to-cart class="inline-flex items-center justify-center rounded-2xl bg-[linear-gradient(135deg,#b45309,#7c2d12)] px-4 py-2.5 text-sm font-medium text-white shadow-[0_12px_24px_rgba(120,53,15,0.18)] transition hover:brightness-105">
                                                        <svg class="mr-1.5 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                                        </svg>
                                                        Agregar
                                                    </button>
                                                @elseif($hasTableContext)
                                                    <span class="inline-flex items-center justify-center rounded-2xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm font-medium text-amber-800">
                                                        Pedido en curso
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @forelse($categories as $index => $category)
                        <section id="category-{{ $category->id }}" data-category-section="{{ $category->id }}" class="public-menu-section mb-10 scroll-mt-28 lg:mb-12">
                            @if(($categoryPromotions[$category->id] ?? collect())->isNotEmpty())
                                <div class="mb-5" data-reveal>
                                    <x-public-menu-promotion-carousel :promotions="$categoryPromotions[$category->id]" />
                                </div>
                            @endif
                            <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between" data-reveal>
                                <div>
                                    <h2 class="flex items-center gap-3 font-['Fraunces'] text-2xl font-semibold text-stone-900 sm:text-[2rem]">
                                        <span style="{{ $resolveCategoryStyle($category) }}" class="public-menu-category-heading-icon inline-flex h-11 w-11 items-center justify-center rounded-[18px] shadow-sm">
                                            <iconify-icon icon="{{ $resolveCategoryIcon($category) }}" class="text-xl"></iconify-icon>
                                        </span>
                                        <span>{{ $category->name }}</span>
                                    </h2>
                                </div>
                                <div class="inline-flex items-center self-start rounded-full border border-stone-200 bg-white/88 px-4 py-2 text-sm font-medium text-stone-600 shadow-sm">
                                    {{ $category->products->count() }} {{ $category->products->count() === 1 ? 'opción' : 'opciones' }}
                                </div>
                            </div>
                            
                            <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
                                @foreach($category->products as $product)
                                    <article data-reveal style="--reveal-delay: {{ ($loop->index % 6) * 70 }}ms;" class="group overflow-hidden rounded-[28px] border border-stone-200/70 bg-[linear-gradient(180deg,rgba(255,255,255,0.98),rgba(248,250,252,0.92))] shadow-[0_14px_32px_rgba(15,23,42,0.08)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_22px_48px_rgba(15,23,42,0.12)]"
                                             @if($hasTableContext && $canPlaceTableOrder)
                                             data-item-type="product"
                                             data-product-id="{{ $product->id }}"
                                             data-item-name="{{ $product->name }}"
                                             data-item-price="{{ $product->price }}"
                                             @endif>
                                        @if($product->image_path)
                                            <div class="relative h-56 overflow-hidden bg-stone-100">
                                                   <img src="{{ asset('storage/'.$product->image_path) }}"
                                                     alt="{{ $product->name }}"
                                                       loading="lazy"
                                                       decoding="async"
                                                     class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.04]">
                                                <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-slate-950/30 to-transparent"></div>
                                            </div>
                                        @else
                                            <div class="flex h-44 items-center justify-center bg-[linear-gradient(135deg,rgba(15,118,110,0.1),rgba(37,99,235,0.12))] text-stone-500">
                                                <div class="text-center">
                                                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border border-white/70 bg-white/80 shadow-sm">
                                                        <iconify-icon icon="mdi:silverware-fork-knife" class="text-2xl text-teal-700"></iconify-icon>
                                                    </div>
                                                    <p class="mt-3 text-sm font-medium">Sin imagen</p>
                                                </div>
                                            </div>
                                        @endif

                                        <div class="flex h-full flex-col p-5">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="min-w-0">
                                                    <h3 class="text-lg font-semibold leading-snug text-stone-900">{{ $product->name }}</h3>
                                                    <p class="mt-1 text-xs font-semibold uppercase tracking-[0.18em] text-teal-700">Disponible ahora</p>
                                                </div>
                                                <span class="shrink-0 rounded-full bg-emerald-50 px-3 py-1 text-sm font-semibold text-emerald-700">S/ {{ number_format((float) $product->price, 2) }}</span>
                                            </div>

                                            <p class="mt-3 flex-1 text-sm leading-7 text-stone-600">{{ $product->description ?: 'Una opción lista para destacar dentro de la carta del restaurante.' }}</p>

                                            <div class="mt-5 flex items-center justify-between gap-3 border-t border-stone-200/70 pt-4">
                                                <div class="text-xs text-stone-500">
                                                    @if($hasTableContext)
                                                        Agrégalo al pedido de {{ $table->number }}
                                                    @else
                                                        Consulta disponibilidad y pedido directo
                                                    @endif
                                                </div>

                                                @if($hasTableContext && $canPlaceTableOrder)
                                                    <button type="button" data-add-to-cart class="inline-flex items-center justify-center rounded-2xl bg-[linear-gradient(135deg,#2467d0,#0f3268)] px-4 py-2.5 text-sm font-medium text-white shadow-[0_12px_24px_rgba(15,50,104,0.18)] transition hover:brightness-105">
                                                        <svg class="mr-1.5 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                                        </svg>
                                                        Agregar
                                                    </button>
                                                @elseif($hasTableContext)
                                                    <span class="inline-flex items-center justify-center rounded-2xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm font-medium text-amber-800">
                                                        Pedido en curso
                                                    </span>
                                                @elseif($restaurant->whatsapp_url)
                                                    <a href="{{ $restaurant->whatsapp_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-sm font-medium text-stone-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700">
                                                        Consultar
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @empty
                        <div class="rounded-[28px] border border-stone-200 bg-white/92 p-12 text-center shadow-[0_18px_36px_rgba(15,23,42,0.06)]">
                            <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-[28px] bg-[linear-gradient(135deg,rgba(15,118,110,0.12),rgba(37,99,235,0.12))] text-4xl">🍽️</div>
                            <p class="mt-5 text-lg font-semibold text-stone-700">No hay productos disponibles</p>
                            <p class="mt-2 text-sm text-stone-500">Vuelve pronto para ver el menú actualizado del restaurante.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </main>

    @if($hasTableContext && $canPlaceTableOrder)
        <div id="cart-panel" class="fixed inset-x-0 bottom-0 z-50 transform translate-y-full transition-transform duration-300 ease-out">
            <div class="mx-auto max-w-2xl rounded-t-3xl border-t-2 border-stone-200 bg-white shadow-2xl">
                <div class="flex justify-center pt-3 pb-2">
                    <div class="w-12 h-1.5 bg-stone-300 rounded-full"></div>
                </div>

                <div class="px-6 py-4 border-b border-stone-200">
                    <div class="flex justify-between items-center">
                        <h3 class="text-lg font-semibold text-stone-900">Tu Pedido</h3>
                        <button id="cart-close" class="text-stone-400 hover:text-stone-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div id="cart-items" class="px-6 py-4 max-h-96 overflow-y-auto">
                    <p class="text-center text-stone-500 text-sm py-8">Tu carrito está vacío</p>
                </div>

                <div class="px-6 py-4 border-t border-stone-200 bg-stone-50">
                    <div class="flex justify-between items-center mb-4">
                        <span class="text-stone-600 font-medium">Total:</span>
                        <span id="cart-total" class="text-2xl font-bold text-emerald-700">S/ 0.00</span>
                    </div>
                    <button id="send-order" disabled
                            class="w-full bg-blue-600 hover:bg-blue-700 disabled:bg-stone-300 disabled:cursor-not-allowed text-white font-semibold py-3 px-4 rounded-xl transition">
                        Enviar Pedido
                    </button>
                </div>
            </div>
        </div>

        <div id="cart-overlay" class="fixed inset-0 bg-black/50 z-40 opacity-0 pointer-events-none transition-opacity duration-300"></div>

        <div id="success-modal" class="fixed inset-0 z-[60] flex items-center justify-center opacity-0 pointer-events-none transition-opacity duration-300">
            <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-sm mx-4 transform scale-95 transition-transform duration-300">
                <div class="text-center">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-stone-900 mb-2">¡Pedido Enviado!</h3>
                    <p class="text-stone-600 mb-1">Número de orden: <span id="order-number" class="font-bold"></span></p>
                    <p class="text-sm text-stone-500 mb-6">Tu pedido ha sido recibido y pronto estará listo</p>
                    <button type="button" data-close-success-modal class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 px-4 rounded-lg transition">
                        Entendido
                    </button>
                </div>
            </div>
        </div>
    @else
        {{-- Botón flotante de WhatsApp (solo si NO viene desde mesa) --}}
        @if($restaurant->whatsapp_url)
            <div class="fixed bottom-6 right-6 z-50 sm:bottom-8 sm:right-8">
                <a href="{{ $restaurant->whatsapp_url }}"
                   target="_blank" rel="noopener noreferrer"
                   class="flex h-14 w-14 items-center justify-center rounded-full bg-[linear-gradient(135deg,#16a34a,#0f766e)] text-white shadow-lg shadow-emerald-600/30 transition-all active:scale-95 hover:brightness-105 sm:h-16 sm:w-16"
                   aria-label="Pedir por WhatsApp">
                    <svg class="w-7 h-7 sm:w-8 sm:h-8" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                    </svg>
                </a>
            </div>
        @endif
    @endif
    </div>
@endsection