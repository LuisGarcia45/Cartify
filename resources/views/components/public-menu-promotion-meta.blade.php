@props([
    'badge' => null,
    'badgeClasses' => '',
    'showModeBadge' => false,
    'modeLabel' => null,
    'modeBadgeClasses' => '',
    'scheduleLabel' => null,
    'mutedClasses' => '',
    'preview' => false,
])

@php
    $badgeTextClass = $preview ? 'text-[0.95rem]' : 'text-xs';
    $scheduleTextClass = $preview ? 'text-[0.95rem]' : 'text-xs';
@endphp

<div class="flex flex-wrap items-center gap-3">
    @if($badge)
        <span class="inline-flex rounded-full px-3 py-1 font-semibold uppercase tracking-[0.18em] {{ $badgeTextClass }} {{ $badgeClasses }}">{{ $badge }}</span>
    @endif
    @if($showModeBadge && $modeLabel)
        <span class="inline-flex rounded-full border border-white/20 px-3 py-1 font-semibold uppercase tracking-[0.18em] {{ $badgeTextClass }} {{ $modeBadgeClasses }}">{{ $modeLabel }}</span>
    @endif
    @if($scheduleLabel)
        <span class="font-semibold uppercase tracking-[0.16em] {{ $scheduleTextClass }} {{ $mutedClasses }}">{{ $scheduleLabel }}</span>
    @endif
</div>