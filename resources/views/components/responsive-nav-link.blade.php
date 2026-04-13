@props(['active', 'icon' => null])

@php
$classes = ($active ?? false)
            ? 'flex w-full items-center gap-3 rounded-2xl bg-white px-4 py-2.5 text-start text-base font-semibold text-[color:var(--app-brand-deep)] shadow-[0_10px_20px_rgba(10,31,68,0.16)] transition duration-150 ease-in-out'
            : 'flex w-full items-center gap-3 rounded-2xl px-4 py-2.5 text-start text-base font-medium text-white/74 transition duration-150 ease-in-out hover:bg-[rgba(255,255,255,0.12)] hover:text-white';

$iconClasses = ($active ?? false)
            ? 'inline-flex h-9 w-9 items-center justify-center rounded-xl bg-[rgba(27,86,184,0.12)] text-[color:var(--app-brand-deep)]'
            : 'inline-flex h-9 w-9 items-center justify-center rounded-xl bg-[rgba(255,255,255,0.1)] text-white/88';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    @if($icon)
        <span class="{{ $iconClasses }}" aria-hidden="true">
            <iconify-icon icon="{{ $icon }}" class="text-[1.2rem]"></iconify-icon>
        </span>
    @endif
    <span>{{ $slot }}</span>
</a>
