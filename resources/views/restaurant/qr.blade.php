<x-app-layout>
    <x-slot name="header">
        <div class="app-page-title-row">
            <span class="app-page-icon" aria-hidden="true">
                <iconify-icon icon="mdi:qrcode-scan"></iconify-icon>
            </span>
            <div>
                <p class="system-kicker">Codigo QR</p>
                <h2 class="text-3xl font-semibold leading-tight text-[color:var(--app-ink)]">{{ __('QR del menú') }}</h2>
                <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Escanea este código para abrir directamente la carta pública de {{ $restaurant->name }}.</p>
            </div>
        </div>
    </x-slot>

    <div class="system-page" data-table-qr-page>
        <div class="mx-auto max-w-4xl">
            <div class="system-panel overflow-hidden">
                <div class="p-8">
                    <div class="mb-6">
                        <p class="text-sm text-[color:var(--app-muted)]">Escanea para ver el menú público del restaurante</p>
                    </div>

                    <div class="rounded-[28px] border-2 border-dashed border-[color:var(--app-stroke)] bg-white/75 p-8 text-center">
                        <div class="inline-block rounded-[28px] bg-white p-8 shadow-[0_24px_48px_rgba(15,50,104,0.12)]">
                            <img src="{{ $qrCodeBase64 }}" alt="QR del menú de {{ $restaurant->name }}" class="mx-auto">
                            <div class="mt-6 space-y-2">
                                <p class="text-2xl font-bold text-[color:var(--app-ink)]">{{ $restaurant->name }}</p>
                                <p class="text-sm text-[color:var(--app-muted)]">{{ route('public.menu', ['restaurant' => $restaurant->slug]) }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="app-note app-note-brand mt-8">
                        <h3 class="text-sm font-semibold text-[color:var(--app-brand-deep)]">Instrucciones</h3>
                        <ol class="mt-3 space-y-2 text-sm text-[color:var(--app-brand)]">
                            <li>1. Abre la cámara del celular.</li>
                            <li>2. Apunta al código QR.</li>
                            <li>3. Abre el enlace detectado.</li>
                            <li>4. El cliente verá la carta pública del restaurante.</li>
                        </ol>
                    </div>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <button type="button" data-action="print-qr"
                                class="app-primary-btn flex-1 justify-center gap-2 text-sm">
                            <iconify-icon icon="mdi:printer-outline" class="text-lg"></iconify-icon>
                            Imprimir
                        </button>
                        <a href="{{ route('restaurant.qr.download') }}"
                           class="app-muted-btn flex-1 justify-center gap-2 text-sm">
                            <iconify-icon icon="mdi:download-outline" class="text-lg"></iconify-icon>
                            Descargar PNG
                        </a>
                    </div>

                    <div class="mt-6 text-center">
                        <a href="{{ route('restaurant.edit') }}" class="app-soft-link">
                            ← Volver a Mi restaurante
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>