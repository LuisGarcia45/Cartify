@php
    $isEditing = $table !== null;
@endphp

<div class="system-page">
    <div class="max-w-3xl">
        <div class="system-panel overflow-hidden">
            <div class="p-6">
                <form wire:submit.prevent="save" class="space-y-6">
                    <div>
                        <x-input-label for="number" value="Número o nombre de mesa" />
                        <x-text-input id="number" wire:model="number" type="text" class="mt-1 block w-full" placeholder="Ej: Mesa 1, A1, Terraza 5" required autofocus />
                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">Identificador único para la mesa</p>
                        <x-input-error class="mt-2" :messages="$errors->get('number')" />
                    </div>

                    <div>
                        <x-input-label for="capacity" value="Capacidad (personas)" />
                        <x-text-input id="capacity" wire:model="capacity" type="number" class="mt-1 block w-full" min="1" max="20" required />
                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">Número de personas que pueden sentarse</p>
                        <x-input-error class="mt-2" :messages="$errors->get('capacity')" />
                    </div>

                    @if($isEditing)
                        <div>
                            <x-input-label for="status" value="Estado" />
                            <select id="status" wire:model="status" required class="app-input mt-1 block w-full rounded-2xl border-[color:var(--app-stroke)] focus:border-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.16)]">
                                <option value="available">Disponible</option>
                                <option value="occupied">Ocupada</option>
                                <option value="reserved">Reservada</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('status')" />
                        </div>
                    @endif

                    @if($isEditing)
                        <div class="app-note app-note-neutral">
                            <div class="flex justify-between items-start gap-4">
                                <div>
                                    <h3 class="text-sm font-medium text-[color:var(--app-ink)]">Código QR</h3>
                                    <p class="mt-1 text-sm text-[color:var(--app-muted)]">El código QR de esta mesa se mantiene igual</p>
                                </div>
                                <a href="{{ route('tables.qr', $table) }}" class="inline-flex items-center rounded-2xl bg-[color:var(--app-accent)] px-3 py-1.5 text-xs font-medium text-white transition hover:bg-[#0c6763]">
                                    Ver QR
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="app-note app-note-brand">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-[color:var(--app-brand)]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-[color:var(--app-brand-deep)]">Código QR automático</h3>
                                    <div class="mt-2 text-sm text-[color:var(--app-brand)]">
                                        <p>Al crear la mesa, se generará automáticamente un código QR único que podrás descargar e imprimir.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="app-form-actions">
                        <x-primary-button wire:loading.attr="disabled" wire:target="save">
                            <span wire:loading.remove wire:target="save">{{ $isEditing ? __('Guardar Cambios') : __('Crear Mesa') }}</span>
                            <span wire:loading wire:target="save">{{ __('Guardando...') }}</span>
                        </x-primary-button>
                        <a href="{{ route('tables.index') }}" class="app-soft-link">
                            Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>