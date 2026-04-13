@php
    $logoPath = storage_path('app/public/images/Logo.png');
@endphp

@if (file_exists($logoPath))
    <img src="{{ asset('storage/images/Logo.png') }}" alt="Cartify" {{ $attributes->merge(['class' => 'w-auto max-w-none object-contain']) }} />
@else
    <svg viewBox="0 0 128 128" xmlns="http://www.w3.org/2000/svg" fill="none" {{ $attributes }}>
        <defs>
            <linearGradient id="cartify-shell" x1="20" y1="18" x2="108" y2="112" gradientUnits="userSpaceOnUse">
                <stop stop-color="#F4D7A1" />
                <stop offset="0.55" stop-color="#D3A85A" />
                <stop offset="1" stop-color="#9B6B28" />
            </linearGradient>
            <linearGradient id="cartify-core" x1="30" y1="24" x2="96" y2="100" gradientUnits="userSpaceOnUse">
                <stop stop-color="#18342F" />
                <stop offset="1" stop-color="#0F231F" />
            </linearGradient>
        </defs>
        <rect x="12" y="12" width="104" height="104" rx="32" fill="url(#cartify-shell)" />
        <rect x="18" y="18" width="92" height="92" rx="26" fill="url(#cartify-core)" />
        <path d="M45 41H84" stroke="#EFD8A4" stroke-width="4.5" stroke-linecap="round" opacity="0.9" />
        <path d="M55 30L64.5 20L74 30" stroke="#EFD8A4" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" opacity="0.9" />
        <path d="M44 63C44 51.402 53.402 42 65 42H82V52H66C60.477 52 56 56.477 56 62C56 67.523 60.477 72 66 72H74C85.046 72 94 80.954 94 92V96H82V92C82 86.477 77.523 82 72 82H64C52.954 82 44 73.046 44 62V63Z" fill="#FFF6E1" />
        <path d="M37 86H92" stroke="#CDA15A" stroke-width="3" stroke-linecap="round" opacity="0.8" />
        <circle cx="94" cy="35" r="5" fill="#F6E7C2" opacity="0.95" />
    </svg>
@endif