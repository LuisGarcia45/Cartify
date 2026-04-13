<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Código QR - {{ $table->number }}
        </h2>
    </x-slot>

    <div class="py-12" data-table-qr-page>
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="qr-print-card bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-8">
                    <div class="mb-6">
                        <p class="text-sm text-gray-600">Escanea para ver el menú y hacer pedidos</p>
                    </div>

                    {{-- QR Code Display --}}
                    <div class="border-2 border-dashed border-gray-300 rounded-xl p-8 text-center bg-gray-50">
                        <div class="inline-block bg-white p-8 rounded-2xl shadow-lg">
                            <img src="{{ $qrCodeBase64 }}" alt="QR Code {{ $table->number }}" class="mx-auto">
                            <div class="mt-6 space-y-2">
                                <p class="text-2xl font-bold text-gray-900">{{ $table->number }}</p>
                                <p class="text-sm text-gray-600">Capacidad: {{ $table->capacity }} personas</p>
                            </div>
                        </div>
                    </div>

                    {{-- Instrucciones --}}
                    <div class="qr-print-instructions mt-8 bg-blue-50 border border-blue-200 rounded-lg p-6">
                        <h3 class="text-sm font-semibold text-blue-900 mb-3">📱 Instrucciones para tus clientes:</h3>
                        <ol class="space-y-2 text-sm text-blue-800">
                            <li class="flex items-start">
                                <span class="font-bold mr-2">1.</span>
                                <span>Abre la cámara de tu celular</span>
                            </li>
                            <li class="flex items-start">
                                <span class="font-bold mr-2">2.</span>
                                <span>Apunta al código QR</span>
                            </li>
                            <li class="flex items-start">
                                <span class="font-bold mr-2">3.</span>
                                <span>Toca la notificación que aparece</span>
                            </li>
                            <li class="flex items-start">
                                <span class="font-bold mr-2">4.</span>
                                <span>Selecciona tus productos y envía tu pedido</span>
                            </li>
                        </ol>
                    </div>

                    {{-- Acciones --}}
                    <div class="qr-print-actions mt-8 flex flex-col sm:flex-row gap-3">
                        <button type="button" data-action="print-qr"
                                class="flex-1 inline-flex justify-center items-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                            </svg>
                            Imprimir
                        </button>
                        <a href="{{ route('tables.qr.download', $table) }}" 
                           class="flex-1 inline-flex justify-center items-center px-6 py-3 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg transition">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            Descargar PNG
                        </a>
                    </div>

                    {{-- Tips --}}
                    <div class="qr-print-tips mt-8 border-t border-gray-200 pt-6">
                        <h3 class="text-sm font-semibold text-gray-900 mb-3">💡 Consejos:</h3>
                        <ul class="space-y-2 text-sm text-gray-600">
                            <li class="flex items-start">
                                <svg class="w-5 h-5 mr-2 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                <span>Imprime en tamaño A5 o mayor para mejor escaneo</span>
                            </li>
                            <li class="flex items-start">
                                <svg class="w-5 h-5 mr-2 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                <span>Plastifica el QR para mayor durabilidad</span>
                            </li>
                            <li class="flex items-start">
                                <svg class="w-5 h-5 mr-2 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                <span>Coloca el QR en un lugar visible de la mesa</span>
                            </li>
                        </ul>
                    </div>

                    <div class="mt-6 text-center">
                        <a href="{{ route('tables.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
                            ← Volver a Mesas
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>