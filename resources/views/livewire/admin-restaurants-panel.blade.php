<div
    class="grid gap-6 py-8 xl:grid-cols-[24rem,1fr]"
    x-data="{
        pendingRestaurantDelete: null,
        requestRestaurantDelete(id, name) {
            this.pendingRestaurantDelete = { id, name };
            $dispatch('open-modal', 'confirm-admin-restaurant-delete');
        },
        confirmRestaurantDelete() {
            if (!this.pendingRestaurantDelete) {
                return;
            }

            $wire.deleteRestaurant(this.pendingRestaurantDelete.id);
            $dispatch('close-modal', 'confirm-admin-restaurant-delete');
            this.pendingRestaurantDelete = null;
        }
    }"
>
    <section class="rounded-3xl border border-[color:var(--app-stroke)] bg-white p-6 shadow-sm">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Nueva alta</p>
            <h3 class="mt-2 text-lg font-semibold text-slate-950">Crear propietario y restaurante</h3>
            <p class="mt-1 text-sm text-slate-500">El usuario queda listo para iniciar sesion en el panel del restaurante.</p>
        </div>

        <form wire:submit.prevent="createRestaurant" class="space-y-5">
            <div>
                <x-input-label for="owner_name" :value="__('Nombre del propietario')" />
                <x-text-input id="owner_name" wire:model="ownerName" type="text" class="mt-1 block w-full" required autofocus />
                <x-input-error class="mt-2" :messages="$errors->get('ownerName')" />
            </div>

            <div>
                <x-input-label for="owner_email" :value="__('Email de acceso')" />
                <x-text-input id="owner_email" wire:model="ownerEmail" type="email" class="mt-1 block w-full" required />
                <x-input-error class="mt-2" :messages="$errors->get('ownerEmail')" />
            </div>

            <div>
                <x-input-label for="owner_access_level" :value="__('Plan asignado')" />
                <select id="owner_access_level" wire:model="ownerAccessLevel" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                    @foreach($planOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                <div class="mt-3 space-y-2 rounded-2xl border border-[color:var(--app-stroke)] bg-slate-50 p-3 text-xs text-slate-600">
                    @foreach($planDefinitions as $value => $definition)
                        @continue($value === \App\Models\User::ACCESS_LEVEL_SYSTEM_ADMIN)
                        <div>
                            <p class="font-semibold text-slate-800">{{ $definition['label'] }} · {{ $definition['block'] }}</p>
                            <p>{{ $definition['summary'] }}</p>
                        </div>
                    @endforeach
                </div>
                <x-input-error class="mt-2" :messages="$errors->get('ownerAccessLevel')" />
            </div>

            <div>
                <x-input-label for="owner_password" :value="__('Contrasena temporal')" />
                <x-text-input id="owner_password" wire:model="ownerPassword" type="password" class="mt-1 block w-full" required />
                <x-input-error class="mt-2" :messages="$errors->get('ownerPassword')" />
            </div>

            <div>
                <x-input-label for="owner_password_confirmation" :value="__('Confirmar contrasena')" />
                <x-text-input id="owner_password_confirmation" wire:model="ownerPasswordConfirmation" type="password" class="mt-1 block w-full" required />
            </div>

            <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Restaurante</p>
                <div class="mt-4 space-y-4">
                    <div>
                        <x-input-label for="restaurant_name" :value="__('Nombre del restaurante')" />
                        <x-text-input id="restaurant_name" wire:model="restaurantName" type="text" class="mt-1 block w-full" required />
                        <x-input-error class="mt-2" :messages="$errors->get('restaurantName')" />
                    </div>

                    <div>
                        <x-input-label for="restaurant_slug" :value="__('Slug publico (opcional)')" />
                        <x-text-input id="restaurant_slug" wire:model="restaurantSlug" type="text" class="mt-1 block w-full" />
                        <p class="mt-1 text-xs text-slate-500">Si lo dejas vacio, se generara automaticamente.</p>
                        <x-input-error class="mt-2" :messages="$errors->get('restaurantSlug')" />
                    </div>

                    <div>
                        <x-input-label for="whatsapp_number" :value="__('WhatsApp (opcional)')" />
                        <x-text-input id="whatsapp_number" wire:model="whatsappNumber" type="text" class="mt-1 block w-full" placeholder="+34 600 000 000" />
                        <x-input-error class="mt-2" :messages="$errors->get('whatsappNumber')" />
                    </div>
                </div>
            </div>

            <x-primary-button class="w-full justify-center" wire:loading.attr="disabled" wire:target="createRestaurant">
                <span wire:loading.remove wire:target="createRestaurant">{{ __('Crear restaurante') }}</span>
                <span wire:loading wire:target="createRestaurant">{{ __('Creando...') }}</span>
            </x-primary-button>
        </form>
    </section>

    <section class="overflow-hidden rounded-3xl border border-[color:var(--app-stroke)] bg-white shadow-sm">
        <div class="border-b border-[color:var(--app-stroke)] px-6 py-4">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-950">Restaurantes registrados</h3>
                    <p class="text-sm text-slate-500">Cada registro muestra propietario, slug publico y actividad base.</p>
                </div>
                <div class="text-sm text-slate-500">
                    {{ $restaurants->count() }} {{ Str::plural('restaurante', $restaurants->count()) }} registrados
                </div>
            </div>
        </div>

        <div class="divide-y divide-[color:var(--app-stroke)]">
            @forelse($restaurants as $restaurant)
                <article class="grid gap-4 px-6 py-5 lg:grid-cols-[1.3fr,auto] lg:items-center" wire:key="admin-restaurant-{{ $restaurant->id }}">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h4 class="truncate text-lg font-semibold text-slate-950">{{ $restaurant->name }}</h4>
                            <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">/{{ 'm/'.$restaurant->slug }}</span>
                        </div>
                        <p class="mt-2 text-sm text-slate-600">Propietario: {{ $restaurant->user?->name ?? 'Sin propietario' }} · {{ $restaurant->user?->email ?? 'Sin email' }}</p>
                        <div class="mt-3 flex flex-wrap gap-3 text-sm text-slate-500">
                            <span>{{ $restaurant->tables_count }} mesas</span>
                            <span>{{ $restaurant->orders_count }} pedidos</span>
                            <span>{{ $restaurant->whatsapp_number ?: 'Sin WhatsApp' }}</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3 lg:justify-end">
                        <a href="{{ route('public.menu', $restaurant) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-2xl border border-[color:var(--app-stroke)] px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                            Ver carta
                        </a>
                        <button type="button" x-on:click="requestRestaurantDelete({{ $restaurant->id }}, @js($restaurant->name))" class="inline-flex items-center rounded-2xl bg-[rgba(200,75,92,0.12)] px-4 py-2 text-sm font-medium text-[color:var(--app-danger)] transition hover:bg-[rgba(200,75,92,0.18)]">
                            Eliminar
                        </button>
                    </div>
                </article>
            @empty
                <div class="px-6 py-10 text-center text-sm text-slate-500">Todavia no hay restaurantes registrados desde el panel admin.</div>
            @endforelse
        </div>
    </section>

    <x-modal name="confirm-admin-restaurant-delete" focusable maxWidth="lg">
        <div class="p-6 sm:p-7" x-on:close="pendingRestaurantDelete = null">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[rgba(200,75,92,0.12)] text-[color:var(--app-danger)]">
                    <iconify-icon icon="mdi:store-remove-outline" class="text-[1.4rem]"></iconify-icon>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-danger)]">Eliminar restaurante</p>
                    <h3 class="mt-1 text-xl font-semibold text-[color:var(--app-ink)]">Confirma esta eliminación</h3>
                    <p class="mt-3 text-sm leading-6 text-[color:var(--app-muted)]">
                        El registro de <span class="font-semibold text-[color:var(--app-ink)]" x-text="pendingRestaurantDelete?.name ?? ''"></span> se eliminará del panel administrativo.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-end">
                <button type="button" x-on:click="pendingRestaurantDelete = null; $dispatch('close-modal', 'confirm-admin-restaurant-delete')" class="app-muted-btn justify-center px-5 py-3 text-sm font-medium">
                    Cancelar
                </button>
                <button type="button" x-on:click="confirmRestaurantDelete()" class="rounded-2xl bg-[linear-gradient(135deg,#d35b68,#b33c4b)] px-5 py-3 text-sm font-semibold text-white transition hover:brightness-105">
                    Eliminar restaurante
                </button>
            </div>
        </div>
    </x-modal>
</div>