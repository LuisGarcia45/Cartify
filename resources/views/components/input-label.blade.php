@props(['value'])

<label {{ $attributes->merge(['class' => 'app-label block font-medium text-sm']) }}>
    {{ $value ?? $slot }}
</label>
