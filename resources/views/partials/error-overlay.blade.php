<div
    id="app-error-overlay"
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="app-error-overlay-title"
    aria-live="assertive"
    class="pointer-events-none fixed inset-0 z-[200] flex items-center justify-center p-4 opacity-0 transition-opacity duration-300">

    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-gray-900/70 backdrop-blur-sm"></div>

    {{-- Card --}}
    <div class="relative z-10 w-full max-w-md rounded-3xl bg-white px-8 py-10 text-center shadow-2xl">

        {{-- Icon --}}
        <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-red-100">
            <iconify-icon icon="heroicons:exclamation-triangle" class="text-3xl text-red-600" noobserver></iconify-icon>
        </div>

        <h2 id="app-error-overlay-title" class="mb-2 text-xl font-bold text-gray-900">
            Algo salió mal
        </h2>
        <p id="app-error-overlay-message" class="mb-8 text-sm text-gray-500">
            Por favor intenta nuevamente más tarde.
        </p>

        <button
            id="app-error-overlay-dismiss"
            type="button"
            class="w-full rounded-2xl bg-red-600 px-6 py-3 text-sm font-semibold text-white shadow transition-colors hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
            Aceptar
        </button>
    </div>
</div>
