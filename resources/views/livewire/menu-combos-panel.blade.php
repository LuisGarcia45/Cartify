@php
    $comboCount = $combos->count();
    $availableComboCount = $combos->where('is_available', true)->count();
@endphp

<div
    class="menu-page mt-10"
    x-data="{
        deleteCombo: null,
        showNewComboModal: false,
        showEditComboModal: false,
        requestDeleteCombo(id, name) {
            this.deleteCombo = { id, name };
            $dispatch('open-modal', 'confirm-combo-delete');
        },
        confirmDeleteCombo() {
            if (!this.deleteCombo) {
                return;
            }

            $wire.deleteCombo(this.deleteCombo.id);
            $dispatch('close-modal', 'confirm-combo-delete');
            this.deleteCombo = null;
        },
        openNewComboModal() { this.showNewComboModal = true; },
        closeNewComboModal() { this.showNewComboModal = false; },
        openEditComboModal() { this.showEditComboModal = true; },
        closeEditComboModal() { this.showEditComboModal = false; }
    }"
    x-on:menu-open-new-combo-modal.window="openNewComboModal()"
    x-on:menu-close-new-combo-modal.window="closeNewComboModal()"
    x-on:menu-open-edit-combo-modal.window="openEditComboModal()"
    x-on:menu-close-edit-combo-modal.window="closeEditComboModal()"
>
    <section class="menu-section-head">
        <div>
            <p class="menu-section-kicker">Combos</p>
            <h3 class="menu-section-title">Packs y sugerencias del menú</h3>
        </div>
        <div class="flex items-center gap-3">
            <p class="menu-section-text">{{ $comboCount }} combos, {{ $availableComboCount }} visibles en la carta.</p>
            <button type="button" wire:click="startCreatingCombo" class="app-primary-btn gap-2">
                <iconify-icon icon="mdi:food-turkey" class="text-lg"></iconify-icon>
                Nuevo Combo
            </button>
        </div>
    </section>

    @if($combos->isNotEmpty())
        <div class="menu-category-grid">
            @foreach($combos as $combo)
                <article class="menu-category-card" wire:key="combo-{{ $combo->id }}">
                    <div class="menu-category-card-inner">
                        <div class="menu-card-topline"></div>
                        @if($combo->image_path)
                            <div class="mb-4 overflow-hidden rounded-[22px] border border-[color:var(--app-stroke)] bg-stone-100">
                                <img src="{{ asset('storage/'.$combo->image_path) }}" alt="{{ $combo->name }}" class="h-44 w-full object-cover">
                            </div>
                        @endif
                        <div class="menu-category-head">
                            <div>
                                <span class="menu-category-index">Combo</span>
                                <h3 class="menu-category-title flex items-center gap-3">
                                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-[18px] border border-stone-200 bg-amber-50 text-amber-700 shadow-sm">
                                        <iconify-icon icon="mdi:food-takeout-box-outline" class="text-xl"></iconify-icon>
                                    </span>
                                    <span>{{ $combo->name }}</span>
                                </h3>
                                <p class="menu-category-copy">{{ $combo->summaryLabel() }}</p>
                            </div>
                            <div class="menu-icon-actions">
                                <button type="button" wire:click="startEditingCombo({{ $combo->id }})" class="menu-icon-button" aria-label="Editar combo {{ $combo->name }}">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </button>
                                <button type="button" x-on:click="requestDeleteCombo({{ $combo->id }}, @js($combo->name))" class="menu-icon-button menu-icon-button-danger" aria-label="Eliminar combo {{ $combo->name }}">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        @if($combo->description)
                            <p class="text-sm leading-6 text-[color:var(--app-muted)]">{{ $combo->description }}</p>
                        @endif

                        <div class="mt-4 flex flex-wrap gap-2">
                            <span class="app-badge {{ $combo->is_available ? 'app-badge-success' : 'menu-badge-danger' }}">{{ $combo->is_available ? 'Disponible' : 'No disponible' }}</span>
                            <span class="app-badge app-badge-neutral">{{ $combo->comboItems->count() }} productos base</span>
                            <span class="app-badge app-badge-brand">S/ {{ number_format($combo->price, 2) }}</span>
                        </div>

                        <div class="mt-4 space-y-2 rounded-2xl border border-[color:var(--app-stroke)] bg-white/80 p-3 text-sm text-[color:var(--app-ink)]">
                            @foreach($combo->comboItems as $comboItem)
                                <div class="flex items-center justify-between gap-3">
                                    <span class="truncate">{{ $comboItem->product?->name ?? 'Producto' }}</span>
                                    <span class="rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-600">x{{ $comboItem->quantity }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="menu-category-footer">
                            <p class="menu-category-footnote">Gestiona un combo como una propuesta fija que puede mezclar productos de distintas categorías.</p>
                            <button type="button" wire:click="toggleAvailability({{ $combo->id }})" class="menu-inline-link">
                                <iconify-icon icon="mdi:eye-outline" class="text-base"></iconify-icon>
                                {{ $combo->is_available ? 'Ocultar combo' : 'Mostrar combo' }}
                            </button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="menu-empty-state">
            <div class="menu-empty-icon">
                <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
            </div>
            <span class="app-heading-chip mx-auto">Venta sugerida</span>
            <h3 class="menu-empty-title">Aún no has creado combos</h3>
            <p class="menu-empty-copy">Agrupa productos de distintas categorías, ponles un nombre comercial y muéstralos como una oferta fija dentro de tu carta.</p>
            <div class="menu-empty-actions">
                <button type="button" wire:click="startCreatingCombo" class="app-primary-btn gap-2">
                    <iconify-icon icon="mdi:food-takeout-box-outline" class="text-lg"></iconify-icon>
                    Crear primer combo
                </button>
            </div>
        </div>
    @endif

    <x-modal name="confirm-combo-delete" focusable maxWidth="lg">
        <div class="p-6 sm:p-7" x-on:close="deleteCombo = null">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[rgba(200,75,92,0.12)] text-[color:var(--app-danger)]">
                    <iconify-icon icon="mdi:food-off-outline" class="text-[1.4rem]"></iconify-icon>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-danger)]">Eliminar combo</p>
                    <h3 class="mt-1 text-xl font-semibold text-[color:var(--app-ink)]">Confirma esta acción</h3>
                    <p class="mt-3 text-sm leading-6 text-[color:var(--app-muted)]">El combo <span class="font-semibold text-[color:var(--app-ink)]" x-text="deleteCombo?.name ?? ''"></span> se quitará de la carta.</p>
                </div>
            </div>
            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-end">
                <button type="button" x-on:click="deleteCombo = null; $dispatch('close-modal', 'confirm-combo-delete')" class="app-muted-btn justify-center px-5 py-3 text-sm font-medium">Mantener combo</button>
                <button type="button" x-on:click="confirmDeleteCombo()" class="rounded-2xl bg-[linear-gradient(135deg,#d35b68,#b33c4b)] px-5 py-3 text-sm font-semibold text-white transition hover:brightness-105">Eliminar combo</button>
            </div>
        </div>
    </x-modal>

    <div x-cloak x-show="showNewComboModal" x-on:click.self="closeNewComboModal()" class="menu-modal-overlay">
        <div class="menu-modal-card menu-modal-card-wide">
            <div class="menu-modal-head">
                <div>
                    <p class="menu-eyebrow">Nuevo combo</p>
                    <h3 class="menu-modal-title">Arma una propuesta compuesta</h3>
                </div>
                <button type="button" x-on:click="closeNewComboModal()" class="menu-modal-close">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <form wire:submit.prevent="storeCombo" class="space-y-4">
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Nombre</label>
                        <input type="text" wire:model="newComboName" class="app-input w-full rounded-2xl px-3 py-2">
                        @error('newComboName') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Precio final (S/)</label>
                        <input type="number" wire:model="newComboPrice" min="0.01" step="0.01" class="app-input w-full rounded-2xl px-3 py-2">
                        @error('newComboPrice') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="app-label mb-2 block text-sm font-bold">Descripción</label>
                    <textarea wire:model="newComboDescription" rows="3" class="app-input w-full rounded-2xl px-3 py-2"></textarea>
                </div>
                <div>
                    <label class="app-label mb-2 block text-sm font-bold">Imagen del combo (opcional)</label>
                    <input type="file" wire:model="newComboImage" accept="image/*" class="block w-full text-sm text-[color:var(--app-muted)] file:mr-4 file:rounded-2xl file:border-0 file:bg-[color:var(--app-brand-soft)] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-[color:var(--app-brand-deep)] hover:file:bg-[rgba(29,99,201,0.18)]">
                    @error('newComboImage') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                </div>
                <label class="menu-check-row">
                    <input type="checkbox" wire:model="newComboIsAvailable" class="menu-check-input">
                    <span class="text-sm font-bold text-[color:var(--app-ink)]">Disponible en la carta</span>
                </label>
                <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-white/80 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-brand)]">Componentes</p>
                            <p class="mt-1 text-sm text-[color:var(--app-muted)]">Selecciona productos de cualquier categoría.</p>
                        </div>
                        <button type="button" wire:click="addNewComboItem" class="app-muted-btn gap-2 text-sm">
                            <iconify-icon icon="mdi:plus" class="text-base"></iconify-icon>
                            Agregar línea
                        </button>
                    </div>
                    <div class="mt-4 space-y-3">
                        @foreach($newComboItems as $index => $item)
                            <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_120px_auto]" wire:key="new-combo-item-{{ $index }}">
                                <div>
                                    <select wire:model="newComboItems.{{ $index }}.product_id" class="app-input w-full rounded-2xl px-3 py-2 text-sm">
                                        <option value="">Selecciona un producto</option>
                                        @foreach($products as $product)
                                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('newComboItems.'.$index.'.product_id') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <input type="number" min="1" max="99" wire:model="newComboItems.{{ $index }}.quantity" class="app-input w-full rounded-2xl px-3 py-2 text-sm" placeholder="Cant.">
                                    @error('newComboItems.'.$index.'.quantity') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                                </div>
                                <button type="button" wire:click="removeNewComboItem({{ $index }})" class="menu-action-pill menu-action-pill-danger-soft">Quitar</button>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="menu-modal-actions">
                    <button type="submit" class="app-primary-btn flex-1 justify-center">Guardar combo</button>
                    <button type="button" x-on:click="closeNewComboModal()" class="app-muted-btn flex-1 justify-center">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <div x-cloak x-show="showEditComboModal" x-on:click.self="closeEditComboModal()" class="menu-modal-overlay">
        <div class="menu-modal-card menu-modal-card-wide">
            <div class="menu-modal-head">
                <div>
                    <p class="menu-eyebrow">Editar combo</p>
                    <h3 class="menu-modal-title">Ajusta nombre, precio y componentes</h3>
                </div>
                <button type="button" x-on:click="closeEditComboModal()" class="menu-modal-close">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <form wire:submit.prevent="updateCombo" class="space-y-4">
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Nombre</label>
                        <input type="text" wire:model="editingComboName" class="app-input w-full rounded-2xl px-3 py-2">
                        @error('editingComboName') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Precio final (S/)</label>
                        <input type="number" wire:model="editingComboPrice" min="0.01" step="0.01" class="app-input w-full rounded-2xl px-3 py-2">
                        @error('editingComboPrice') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="app-label mb-2 block text-sm font-bold">Descripción</label>
                    <textarea wire:model="editingComboDescription" rows="3" class="app-input w-full rounded-2xl px-3 py-2"></textarea>
                </div>
                <div>
                    <label class="app-label mb-2 block text-sm font-bold">Nueva imagen (opcional)</label>
                    <input type="file" wire:model="editingComboImage" accept="image/*" class="block w-full text-sm text-[color:var(--app-muted)] file:mr-4 file:rounded-2xl file:border-0 file:bg-[color:var(--app-brand-soft)] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-[color:var(--app-brand-deep)] hover:file:bg-[rgba(29,99,201,0.18)]">
                    @error('editingComboImage') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                </div>
                <label class="menu-check-row">
                    <input type="checkbox" wire:model="editingComboIsAvailable" class="menu-check-input">
                    <span class="text-sm font-bold text-[color:var(--app-ink)]">Disponible en la carta</span>
                </label>
                <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-white/80 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-brand)]">Componentes</p>
                            <p class="mt-1 text-sm text-[color:var(--app-muted)]">Cada línea representa un producto base del combo.</p>
                        </div>
                        <button type="button" wire:click="addEditingComboItem" class="app-muted-btn gap-2 text-sm">
                            <iconify-icon icon="mdi:plus" class="text-base"></iconify-icon>
                            Agregar línea
                        </button>
                    </div>
                    <div class="mt-4 space-y-3">
                        @foreach($editingComboItems as $index => $item)
                            <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_120px_auto]" wire:key="editing-combo-item-{{ $index }}">
                                <div>
                                    <select wire:model="editingComboItems.{{ $index }}.product_id" class="app-input w-full rounded-2xl px-3 py-2 text-sm">
                                        <option value="">Selecciona un producto</option>
                                        @foreach($products as $product)
                                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('editingComboItems.'.$index.'.product_id') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <input type="number" min="1" max="99" wire:model="editingComboItems.{{ $index }}.quantity" class="app-input w-full rounded-2xl px-3 py-2 text-sm" placeholder="Cant.">
                                    @error('editingComboItems.'.$index.'.quantity') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                                </div>
                                <button type="button" wire:click="removeEditingComboItem({{ $index }})" class="menu-action-pill menu-action-pill-danger-soft">Quitar</button>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="menu-modal-actions">
                    <button type="submit" class="app-primary-btn flex-1 justify-center">Actualizar combo</button>
                    <button type="button" x-on:click="closeEditComboModal()" class="app-muted-btn flex-1 justify-center">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
</div>