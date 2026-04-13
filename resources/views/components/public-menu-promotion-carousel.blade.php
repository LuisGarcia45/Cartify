@props([
    'promotions',
    'preview' => false,
    'showModeBadge' => false,
])

@php
    $items = collect($promotions)->values();
    $isSquareImageCarousel = $items->isNotEmpty()
        && $items->every(fn ($promotion) => (bool) data_get($promotion, 'image_only', false) && data_get($promotion, 'image_frame', 'landscape') === 'square');
@endphp

@if($items->count() === 1)
    <x-public-menu-promotion-block :promotion="$items->first()" :preview="$preview" :show-mode-badge="$showModeBadge" {{ $attributes }} />
@elseif($items->isNotEmpty())
    <section {{ $attributes->class(['relative']) }} data-promotion-carousel data-carousel-layout="{{ $isSquareImageCarousel ? 'square-pair' : 'single' }}">
        <div class="mb-3 flex items-center justify-between gap-3">
            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-stone-500">Promociones destacadas</div>
            <div class="flex items-center gap-2">
                <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-stone-200 bg-white text-stone-700 shadow-sm transition hover:border-stone-300 hover:bg-stone-50 disabled:cursor-not-allowed disabled:opacity-45" data-promotion-carousel-prev aria-label="Promoción anterior">
                    <iconify-icon icon="mdi:chevron-left" class="text-xl"></iconify-icon>
                </button>
                <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-stone-200 bg-white text-stone-700 shadow-sm transition hover:border-stone-300 hover:bg-stone-50 disabled:cursor-not-allowed disabled:opacity-45" data-promotion-carousel-next aria-label="Promoción siguiente">
                    <iconify-icon icon="mdi:chevron-right" class="text-xl"></iconify-icon>
                </button>
            </div>
        </div>

        <div class="flex snap-x snap-mandatory {{ $isSquareImageCarousel ? 'gap-4' : 'gap-0' }} overflow-x-auto scroll-smooth pb-3 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" data-promotion-carousel-track>
            @foreach($items as $promotion)
                <div class="{{ $isSquareImageCarousel ? 'w-[calc(50%-0.5rem)] min-w-[calc(50%-0.5rem)]' : 'w-full min-w-full' }} snap-center shrink-0" data-carousel-slide-shape="{{ data_get($promotion, 'image_frame', 'landscape') }}">
                    <x-public-menu-promotion-block :promotion="$promotion" :preview="$preview" :show-mode-badge="$showModeBadge" class="h-full" />
                </div>
            @endforeach
        </div>
    </section>
@endif