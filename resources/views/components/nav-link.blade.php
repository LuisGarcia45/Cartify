@props(['active', 'icon' => null])

@php
$classes = ($active ?? false)
            ? 'inline-flex shrink-0 items-center gap-2.5 rounded-2xl bg-white px-4 py-2.5 text-sm font-semibold leading-5 text-[color:var(--app-brand-deep)] shadow-[0_12px_24px_rgba(10,31,68,0.18)] transition duration-150 ease-in-out'
            : 'inline-flex shrink-0 items-center gap-2.5 rounded-2xl px-4 py-2.5 text-sm font-medium leading-5 text-white/74 transition duration-150 ease-in-out hover:bg-[rgba(255,255,255,0.12)] hover:text-white';

$iconClasses = ($active ?? false)
            ? 'inline-flex h-8 w-8 items-center justify-center rounded-xl bg-[rgba(27,86,184,0.12)] text-[color:var(--app-brand-deep)]'
            : 'inline-flex h-8 w-8 items-center justify-center rounded-xl bg-[rgba(255,255,255,0.1)] text-white/88 transition duration-150 ease-in-out group-hover:bg-[rgba(255,255,255,0.16)] group-hover:text-white';
@endphp

<a {{ $attributes->merge(['class' => $classes . ' group']) }}>
    @if($icon)
        <span class="{{ $iconClasses }}" aria-hidden="true">
            <iconify-icon icon="{{ $icon }}" class="text-[1.1rem]"></iconify-icon>
        </span>
    @endif
    <span>{{ $slot }}</span>
</a>
