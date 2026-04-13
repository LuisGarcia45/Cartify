@props(['order'])

<span {{ $attributes->merge(['class' => 'rounded-full text-sm font-medium ' . $order->status_badge_classes]) }}>
    {{ $order->status_display }}
</span>