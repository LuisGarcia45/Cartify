@php
    $productCount = $products->count();
    $availableCount = $products->where('is_available', true)->count();
    $trackedCount = $products->filter(fn ($product) => $product->usesStockTracking())->count();
@endphp

<div
    class="menu-page"
    data-menu-category
    x-data="{
        deleteProduct: null,
        showNewProductModal: false,
        showEditProductModal: false,
        requestDeleteProduct(id, name) {
            this.deleteProduct = { id, name };
            $dispatch('open-modal', 'confirm-product-delete');
        },
        confirmDeleteProduct() {
            if (!this.deleteProduct) {
                return;
            }

            $wire.deleteProduct(this.deleteProduct.id);
            $dispatch('close-modal', 'confirm-product-delete');
            this.deleteProduct = null;
        },
        openNewProductModal() {
            this.showNewProductModal = true;
        },
        closeNewProductModal() {
            this.showNewProductModal = false;
        },
        openEditProductModal() {
            this.showEditProductModal = true;
        },
        closeEditProductModal() {
            this.showEditProductModal = false;
        }
    }"
    x-on:menu-request-new-product-modal.window="$wire.startCreatingProduct()"
    x-on:menu-open-new-product-modal.window="openNewProductModal()"
    x-on:menu-open-edit-product-modal.window="openEditProductModal()"
    x-on:menu-close-new-product-modal.window="closeNewProductModal()"
    x-on:menu-close-edit-product-modal.window="closeEditProductModal()"
>
    <section class="menu-section-head">
        <div>
            <p class="menu-section-kicker">Catalogo</p>
            <h3 class="menu-section-title">Productos de la categoria</h3>
        </div>
        <p class="menu-section-text">{{ $productCount }} productos, {{ $availableCount }} disponibles y {{ $trackedCount }} con control de stock.</p>
    </section>

    @if($products->count() > 0)
        <div class="menu-product-grid">
            @foreach($products as $product)
                <article class="menu-product-card" wire:key="product-{{ $product->id }}">
                    <div class="menu-product-media">
                        @if($product->image_path)
                            <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="menu-product-image">
                        @else
                            <div class="menu-product-placeholder">
                                <svg class="h-10 w-10 text-[color:var(--app-muted)]/70" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                        @endif
                    </div>

                    <div class="menu-product-content">
                        <div class="menu-product-top">
                            <div>
                                <p class="menu-category-index">Producto</p>
                                <h3 class="menu-product-title">{{ $product->name }}</h3>
                                @if($product->description)
                                    <p class="menu-product-description">{{ $product->description }}</p>
                                @else
                                    <p class="menu-product-description">Sin descripcion registrada todavia.</p>
                                @endif
                            </div>
                            <div class="menu-product-pricewrap">
                                <p class="menu-product-price-label">Precio</p>
                                <p class="menu-product-price">S/ {{ number_format($product->price, 2) }}</p>
                            </div>
                        </div>

                        <div class="menu-product-badges">
                            <span class="app-badge {{ $product->is_available ? 'app-badge-success' : 'menu-badge-danger' }}">{{ $product->is_available ? 'Disponible' : 'No disponible' }}</span>
                            <span class="app-badge {{ $product->usesStockTracking() ? ($product->hasStock() ? 'app-badge-brand' : 'app-badge-warning') : 'app-badge-neutral' }}">{{ $product->stockStatusLabel() }}</span>
                        </div>

                        <div class="menu-product-actions">
                            <button
                                type="button"
                                wire:click="toggleAvailability({{ $product->id }})"
                                wire:loading.attr="disabled"
                                wire:target="toggleAvailability({{ $product->id }})"
                                class="menu-action-pill {{ $product->is_available ? 'menu-action-pill-success' : 'menu-action-pill-danger' }} disabled:cursor-wait disabled:opacity-70"
                            >
                                <span wire:loading.remove wire:target="toggleAvailability({{ $product->id }})">{{ $product->is_available ? 'Disponible' : 'No Disponible' }}</span>
                                <span wire:loading wire:target="toggleAvailability({{ $product->id }})">Actualizando...</span>
                            </button>

                            <button
                                type="button"
                                wire:click="startEditingProduct({{ $product->id }})"
                                wire:loading.attr="disabled"
                                wire:target="startEditingProduct({{ $product->id }})"
                                class="menu-action-pill menu-action-pill-brand"
                            >
                                Editar
                            </button>

                            <button type="button" x-on:click="requestDeleteProduct({{ $product->id }}, @js($product->name))" class="menu-action-pill menu-action-pill-danger-soft">
                                Eliminar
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                </svg>
            </div>
            <span class="app-heading-chip mx-auto">Categoria vacia</span>
            <h3 class="menu-empty-title">Todavia no hay productos en {{ $category->name }}</h3>
            <p class="menu-empty-copy">Empieza con una ficha clara para precio, descripcion, disponibilidad e inventario.</p>
            <div class="menu-empty-actions">
                <button type="button" wire:click="startCreatingProduct" class="app-primary-btn gap-2">
                    <iconify-icon icon="mdi:plus-box-outline" class="text-lg"></iconify-icon>
                    Nuevo Producto
                </button>
                <a href="{{ route('menu.index') }}" class="app-muted-btn gap-2"><iconify-icon icon="mdi:arrow-left" class="text-lg"></iconify-icon>Volver</a>
            </div>
        </div>
    @endif

    <x-modal name="confirm-product-delete" focusable maxWidth="lg">
        <div class="p-6 sm:p-7" x-on:close="deleteProduct = null">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[rgba(200,75,92,0.12)] text-[color:var(--app-danger)]">
                    <iconify-icon icon="mdi:food-off-outline" class="text-[1.4rem]"></iconify-icon>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-danger)]">Eliminar producto</p>
                    <h3 class="mt-1 text-xl font-semibold text-[color:var(--app-ink)]">Confirma esta eliminación</h3>
                    <p class="mt-3 text-sm leading-6 text-[color:var(--app-muted)]">
                        El producto <span class="font-semibold text-[color:var(--app-ink)]" x-text="deleteProduct?.name ?? ''"></span> se quitará del menú actual.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-end">
                <button type="button" x-on:click="deleteProduct = null; $dispatch('close-modal', 'confirm-product-delete')" class="app-muted-btn justify-center px-5 py-3 text-sm font-medium">
                    Cancelar
                </button>
                <button type="button" x-on:click="confirmDeleteProduct()" class="rounded-2xl bg-[linear-gradient(135deg,#d35b68,#b33c4b)] px-5 py-3 text-sm font-semibold text-white transition hover:brightness-105">
                    Eliminar producto
                </button>
            </div>
        </div>
    </x-modal>

    <div id="newProductModal" x-cloak x-show="showNewProductModal" x-on:click.self="closeNewProductModal()" class="menu-modal-overlay">
        <div class="menu-modal-card menu-modal-card-wide">
            <div class="menu-modal-head">
                <div>
                    <p class="menu-eyebrow">Nuevo producto</p>
                    <h3 class="menu-modal-title">Completa la ficha del producto</h3>
                </div>
                <button type="button" x-on:click="closeNewProductModal()" class="menu-modal-close">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="newProductForm" wire:submit.prevent="storeProduct">
                <div class="space-y-4">
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Nombre</label>
                        <input type="text" wire:model="newProductName" required class="app-input w-full rounded-2xl px-3 py-2">
                        @error('newProductName') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Descripción</label>
                        <textarea wire:model="newProductDescription" rows="3" class="app-input w-full rounded-2xl px-3 py-2"></textarea>
                        @error('newProductDescription') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Precio (S/)</label>
                        <input type="number" wire:model="newProductPrice" step="0.01" min="0" required class="app-input w-full rounded-2xl px-3 py-2">
                        @error('newProductPrice') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="menu-check-row">
                            <input type="checkbox" wire:model="newProductIsAvailable" class="menu-check-input">
                            <span class="text-sm font-bold text-[color:var(--app-ink)]">Disponible para vender</span>
                        </label>
                    </div>
                    <div x-data="{ tracksStock: @entangle('newProductTracksStock') }">
                        <label class="menu-check-row">
                            <input type="checkbox" wire:model.live="newProductTracksStock" x-model="tracksStock" class="menu-check-input">
                            <span class="text-sm font-bold text-[color:var(--app-ink)]">Controlar existencias</span>
                        </label>
                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">Si lo activas, cada pedido descontará unidades disponibles.</p>
                        <div x-show="tracksStock" x-cloak>
                            <label class="app-label mb-2 mt-4 block text-sm font-bold">Cantidad disponible</label>
                            <input type="number" wire:model="newProductStockQuantity" min="0" x-bind:disabled="!tracksStock" class="app-input w-full rounded-2xl px-3 py-2">
                            @error('newProductStockQuantity') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Imagen (opcional)</label>
                        <input type="file" wire:model="newProductImage" accept="image/*" class="block w-full text-sm text-[color:var(--app-muted)] file:mr-4 file:rounded-2xl file:border-0 file:bg-[color:var(--app-brand-soft)] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-[color:var(--app-brand-deep)] hover:file:bg-[rgba(29,99,201,0.18)]">
                        @error('newProductImage') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="menu-modal-actions mt-6">
                    <button type="submit" wire:loading.attr="disabled" wire:target="storeProduct,newProductImage" class="app-primary-btn flex-1 justify-center disabled:cursor-wait disabled:opacity-70">
                        <span wire:loading.remove wire:target="storeProduct,newProductImage">Crear Producto</span>
                        <span wire:loading wire:target="storeProduct,newProductImage">Guardando...</span>
                    </button>
                    <button type="button" x-on:click="closeNewProductModal()" class="app-muted-btn flex-1 justify-center">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <div id="editProductModal" x-cloak x-show="showEditProductModal" x-on:click.self="closeEditProductModal()" class="menu-modal-overlay">
        <div class="menu-modal-card menu-modal-card-wide">
            <div class="menu-modal-head">
                <div>
                    <p class="menu-eyebrow">Edicion</p>
                    <h3 class="menu-modal-title">Actualiza el producto</h3>
                </div>
                <button type="button" x-on:click="closeEditProductModal()" class="menu-modal-close">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="editProductForm" wire:submit.prevent="updateProduct">
                <div class="space-y-4">
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Nombre</label>
                        <input type="text" wire:model="editingProductName" id="editProductName" required class="app-input w-full rounded-2xl px-3 py-2">
                        @error('editingProductName') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Descripción</label>
                        <textarea wire:model="editingProductDescription" id="editProductDescription" rows="3" class="app-input w-full rounded-2xl px-3 py-2"></textarea>
                        @error('editingProductDescription') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Precio (S/)</label>
                        <input type="number" wire:model="editingProductPrice" id="editProductPrice" step="0.01" min="0" required class="app-input w-full rounded-2xl px-3 py-2">
                        @error('editingProductPrice') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="menu-check-row">
                            <input type="checkbox" wire:model="editingProductIsAvailable" id="editProductAvailable" class="menu-check-input">
                            <span class="text-sm font-bold text-[color:var(--app-ink)]">Disponible</span>
                        </label>
                    </div>
                    <div x-data="{ tracksStock: @entangle('editingProductTracksStock') }">
                        <label class="menu-check-row">
                            <input type="checkbox" wire:model.live="editingProductTracksStock" x-model="tracksStock" id="editProductTracksStock" class="menu-check-input">
                            <span class="text-sm font-bold text-[color:var(--app-ink)]">Controlar existencias</span>
                        </label>
                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">Descuenta unidades automáticamente al registrar pedidos.</p>
                        <div x-show="tracksStock" x-cloak>
                            <label class="app-label mb-2 mt-4 block text-sm font-bold">Cantidad disponible</label>
                            <input type="number" wire:model="editingProductStockQuantity" id="editProductStockQuantity" min="0" x-bind:disabled="!tracksStock" class="app-input w-full rounded-2xl px-3 py-2">
                            @error('editingProductStockQuantity') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="app-label mb-2 block text-sm font-bold">Nueva Imagen (opcional)</label>
                        <input type="file" wire:model="editingProductImage" name="image" accept="image/*" class="block w-full text-sm text-[color:var(--app-muted)] file:mr-4 file:rounded-2xl file:border-0 file:bg-[color:var(--app-brand-soft)] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-[color:var(--app-brand-deep)] hover:file:bg-[rgba(29,99,201,0.18)]">
                        @error('editingProductImage') <p class="mt-2 text-sm text-[color:var(--app-danger)]">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="menu-modal-actions mt-6">
                    <button type="submit" wire:loading.attr="disabled" wire:target="updateProduct,editingProductImage" class="app-primary-btn flex-1 justify-center disabled:cursor-wait disabled:opacity-70">
                        <span wire:loading.remove wire:target="updateProduct,editingProductImage">Actualizar</span>
                        <span wire:loading wire:target="updateProduct,editingProductImage">Guardando...</span>
                    </button>
                    <button type="button" x-on:click="closeEditProductModal()" class="app-muted-btn flex-1 justify-center">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
</div>