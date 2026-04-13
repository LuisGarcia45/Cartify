@php
    $categoryCount = $categories->count();
    $productCount = $categories->sum('products_count');
@endphp

<div
    class="menu-page"
    data-menu-index
    x-data="{
        deleteCategory: null,
        showNewCategoryModal: false,
        showEditCategoryModal: false,
        requestDeleteCategory(id, name) {
            this.deleteCategory = { id, name };
            $dispatch('open-modal', 'confirm-category-delete');
        },
        confirmDeleteCategory() {
            if (!this.deleteCategory) {
                return;
            }

            $wire.deleteCategory(this.deleteCategory.id);
            $dispatch('close-modal', 'confirm-category-delete');
            this.deleteCategory = null;
        },
        openNewCategoryModal() {
            this.showNewCategoryModal = true;
        },
        closeNewCategoryModal() {
            this.showNewCategoryModal = false;
        },
        openEditCategoryModal() {
            this.showEditCategoryModal = true;
        },
        closeEditCategoryModal() {
            this.showEditCategoryModal = false;
        }
    }"
    x-on:menu-request-new-category-modal.window="$wire.startCreatingCategory()"
    x-on:menu-open-new-category-modal.window="openNewCategoryModal()"
    x-on:menu-open-edit-category-modal.window="openEditCategoryModal()"
    x-on:menu-close-new-category-modal.window="closeNewCategoryModal()"
    x-on:menu-close-edit-category-modal.window="closeEditCategoryModal()"
>
    <section class="menu-section-head">
        <div>
            <p class="menu-section-kicker">Estructura actual</p>
            <h3 class="menu-section-title">Categorias del restaurante</h3>
        </div>
        <p class="menu-section-text">{{ $categoryCount }} categorias y {{ $productCount }} productos registrados.</p>
    </section>

    @if($categories->count() > 0)
        <div class="menu-category-grid">
            @foreach($categories as $category)
                <article class="menu-category-card" wire:key="category-{{ $category->id }}">
                    <div class="menu-category-card-inner">
                        <div class="menu-card-topline"></div>
                        <div class="menu-category-head">
                            <div>
                                <span class="menu-category-index">Categoria</span>
                                <h3 class="menu-category-title flex items-center gap-3">
                                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-[18px] border border-stone-200 bg-stone-50 shadow-sm" @if($category->accent_color) style="background-color: color-mix(in srgb, {{ $category->accent_color }} 12%, white 88%); color: {{ $category->accent_color }}; border-color: color-mix(in srgb, {{ $category->accent_color }} 18%, white 82%);" @endif>
                                        <iconify-icon icon="{{ $category->resolved_icon ?: 'mdi:auto-fix' }}" class="text-xl"></iconify-icon>
                                    </span>
                                    <span>{{ $category->name }}</span>
                                </h3>
                                <p class="menu-category-copy">{{ $category->products_count }} productos registrados.</p>
                            </div>
                            <div class="menu-icon-actions">
                                <button
                                    type="button"
                                    wire:click="startEditingCategory({{ $category->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="startEditingCategory({{ $category->id }})"
                                    class="menu-icon-button"
                                    aria-label="Editar categoria {{ $category->name }}"
                                >
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    x-on:click="requestDeleteCategory({{ $category->id }}, @js($category->name))"
                                    class="menu-icon-button menu-icon-button-danger"
                                    aria-label="Eliminar categoria {{ $category->name }}"
                                >
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="menu-category-meta">
                            <span class="app-badge app-badge-neutral">{{ $category->products_count > 0 ? 'Con contenido' : 'Pendiente de completar' }}</span>
                            <span class="app-badge app-badge-neutral">{{ $category->icon ? 'Icono manual' : 'Icono automático' }}</span>
                            <span class="app-badge app-badge-neutral">{{ $category->accent_color ? 'Color manual' : 'Color automático' }}</span>
                        </div>

                        <div class="menu-category-footer">
                            <p class="menu-category-footnote">Accede al detalle para editar productos.</p>
                            <a href="{{ route('menu.category', $category) }}" class="menu-inline-link">
                                <iconify-icon icon="mdi:food-outline" class="text-base"></iconify-icon>
                                Ver productos
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="menu-empty-state">
            <div class="menu-empty-icon">
                <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <span class="app-heading-chip mx-auto">Primer paso</span>
            <h3 class="menu-empty-title">Tu menu aun no tiene categorias</h3>
            <p class="menu-empty-copy">Crea una base ordenada para mostrar mejor tu oferta y trabajar cada seccion con mas claridad.</p>
            <div class="menu-empty-actions">
                <button type="button" wire:click="startCreatingCategory" class="app-primary-btn gap-2">
                    <iconify-icon icon="mdi:shape-outline" class="text-lg"></iconify-icon>
                    Nueva Categoría
                </button>
                <a href="{{ route('restaurant.edit') }}" class="app-muted-btn gap-2"><iconify-icon icon="mdi:store-cog-outline" class="text-lg"></iconify-icon>Editar restaurante</a>
            </div>
        </div>
    @endif

    <x-modal name="confirm-category-delete" focusable maxWidth="lg">
        <div class="p-6 sm:p-7" x-on:close="deleteCategory = null">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[rgba(200,75,92,0.12)] text-[color:var(--app-danger)]">
                    <iconify-icon icon="mdi:shape-off-outline" class="text-[1.4rem]"></iconify-icon>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-danger)]">Eliminar categoría</p>
                    <h3 class="mt-1 text-xl font-semibold text-[color:var(--app-ink)]">Confirma esta acción</h3>
                    <p class="mt-3 text-sm leading-6 text-[color:var(--app-muted)]">
                        La categoría <span class="font-semibold text-[color:var(--app-ink)]" x-text="deleteCategory?.name ?? ''"></span> se eliminará si no tiene productos asociados.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-end">
                <button type="button" x-on:click="deleteCategory = null; $dispatch('close-modal', 'confirm-category-delete')" class="app-muted-btn justify-center px-5 py-3 text-sm font-medium">
                    Mantener categoría
                </button>
                <button type="button" x-on:click="confirmDeleteCategory()" class="rounded-2xl bg-[linear-gradient(135deg,#d35b68,#b33c4b)] px-5 py-3 text-sm font-semibold text-white transition hover:brightness-105">
                    Eliminar categoría
                </button>
            </div>
        </div>
    </x-modal>

    <div id="newCategoryModal" x-cloak x-show="showNewCategoryModal" x-on:click.self="closeNewCategoryModal()" class="menu-modal-overlay">
        <div class="menu-modal-card">
            <div class="menu-modal-head">
                <div>
                    <p class="menu-eyebrow">Nueva categoria</p>
                    <h3 class="menu-modal-title">Crea una nueva seccion</h3>
                </div>
                <button type="button" x-on:click="closeNewCategoryModal()" class="menu-modal-close">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form wire:submit.prevent="storeCategory">
                <div class="mb-4">
                    <label class="app-label mb-2 block text-sm font-bold">Nombre</label>
                    <input type="text" wire:model="newCategoryName" required class="app-input w-full rounded-2xl px-3 py-2 text-sm leading-tight" placeholder="Ej: Entradas, Platos Fuertes">
                    @error('newCategoryName')
                        <p class="mt-2 text-sm font-medium text-[color:var(--app-danger)]">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_140px]">
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Icono</label>
                        <select wire:model="newCategoryIcon" class="app-input w-full rounded-2xl px-3 py-2 text-sm leading-tight">
                            <option value="">Automático según nombre</option>
                            @foreach($iconOptions as $iconValue => $iconLabel)
                                <option value="{{ $iconValue }}">{{ $iconLabel }}</option>
                            @endforeach
                        </select>
                        @error('newCategoryIcon')
                            <p class="mt-2 text-sm font-medium text-[color:var(--app-danger)]">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Color</label>
                        <input type="color" wire:model="newCategoryAccentColor" class="h-[46px] w-full cursor-pointer rounded-2xl border border-[color:var(--app-stroke)] bg-white px-2 py-2">
                        @error('newCategoryAccentColor')
                            <p class="mt-2 text-sm font-medium text-[color:var(--app-danger)]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <p class="mt-3 text-xs text-[color:var(--app-muted)]">Si dejas el icono vacío, el sistema intentará asignarlo automáticamente. El color manual siempre tiene prioridad.</p>
                <div class="menu-modal-actions">
                    <button type="submit" class="app-primary-btn flex-1 justify-center" wire:loading.attr="disabled" wire:target="storeCategory">Crear</button>
                    <button type="button" x-on:click="closeNewCategoryModal()" class="app-muted-btn flex-1 justify-center">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <div id="editCategoryModal" x-cloak x-show="showEditCategoryModal" x-on:click.self="closeEditCategoryModal()" class="menu-modal-overlay">
        <div class="menu-modal-card">
            <div class="menu-modal-head">
                <div>
                    <p class="menu-eyebrow">Edicion</p>
                    <h3 class="menu-modal-title">Actualiza la categoria</h3>
                </div>
                <button type="button" x-on:click="closeEditCategoryModal()" class="menu-modal-close">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="editCategoryForm" wire:submit.prevent="updateCategory">
                <div class="mb-4">
                    <label class="app-label mb-2 block text-sm font-bold">Nombre</label>
                    <input type="text" wire:model="editingCategoryName" id="editCategoryName" required class="app-input w-full rounded-2xl px-3 py-2 text-sm leading-tight">
                    @error('editingCategoryName')
                        <p class="mt-2 text-sm font-medium text-[color:var(--app-danger)]">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_140px]">
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Icono</label>
                        <select wire:model="editingCategoryIcon" class="app-input w-full rounded-2xl px-3 py-2 text-sm leading-tight">
                            <option value="">Automático según nombre</option>
                            @foreach($iconOptions as $iconValue => $iconLabel)
                                <option value="{{ $iconValue }}">{{ $iconLabel }}</option>
                            @endforeach
                        </select>
                        @error('editingCategoryIcon')
                            <p class="mt-2 text-sm font-medium text-[color:var(--app-danger)]">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Color</label>
                        <input type="color" wire:model="editingCategoryAccentColor" class="h-[46px] w-full cursor-pointer rounded-2xl border border-[color:var(--app-stroke)] bg-white px-2 py-2">
                        @error('editingCategoryAccentColor')
                            <p class="mt-2 text-sm font-medium text-[color:var(--app-danger)]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <p class="mt-3 text-xs text-[color:var(--app-muted)]">Puedes fijar manualmente el icono y color para esta categoría o dejar que el menú los resuelva automáticamente.</p>
                <div class="menu-modal-actions">
                    <button type="submit" class="app-primary-btn flex-1 justify-center" wire:loading.attr="disabled" wire:target="updateCategory">Actualizar</button>
                    <button type="button" x-on:click="closeEditCategoryModal()" class="app-muted-btn flex-1 justify-center">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
</div>