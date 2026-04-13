@props([
    'label' => null,
    'url' => null,
    'preview' => false,
    'classes' => '',
    'shrink' => false,
])

@php
    $wrapperClasses = 'inline-flex min-h-[48px] items-center justify-center rounded-full px-5 py-3 font-semibold tracking-[0.01em] shadow-[0_14px_30px_rgba(15,23,42,0.12)]';

    $wrapperClasses .= $preview ? ' text-[1.08rem]' : ' text-sm';

    if ($shrink) {
        $wrapperClasses .= ' shrink-0';
    }
@endphp

@if($label)
    @if($preview)
        <span class="{{ $wrapperClasses }} {{ $classes }}">{{ $label }}</span>
    @elseif($url)
        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="{{ $wrapperClasses }} transition hover:brightness-105 {{ $classes }}">{{ $label }}</a>
    @else
        <span class="{{ $wrapperClasses }} {{ $classes }}">{{ $label }}</span>
    @endif
@endif