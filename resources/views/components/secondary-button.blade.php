<button {{ $attributes->merge(['type' => 'button', 'class' => 'app-muted-btn text-xs uppercase tracking-widest focus:outline-none focus:ring-2 focus:ring-[rgba(37,99,235,0.18)] focus:ring-offset-2 disabled:opacity-25']) }}>
    {{ $slot }}
</button>
