<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center rounded-2xl border border-transparent px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-white transition duration-150 ease-in-out focus:outline-none focus:ring-2 focus:ring-[rgba(200,75,92,0.2)] focus:ring-offset-2', 'style' => 'background: linear-gradient(135deg, var(--app-danger) 0%, #a7374b 100%); box-shadow: 0 12px 24px rgba(200, 75, 92, 0.18);']) }}>
    {{ $slot }}
</button>
