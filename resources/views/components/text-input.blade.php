@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'app-input border-[color:var(--app-stroke)] focus:border-[color:var(--app-brand)] focus:ring-[rgba(37,99,235,0.18)]']) }}>
