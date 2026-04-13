<button {{ $attributes->merge(['type' => 'submit', 'class' => 'app-primary-btn text-xs uppercase tracking-[0.18em] focus:outline-none focus:ring-2 focus:ring-[rgba(29,99,201,0.24)] focus:ring-offset-2']) }}>
    {{ $slot }}
</button>
