<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="system-kicker">Multi restaurante</p>
            <h2 class="text-3xl font-semibold leading-tight text-[color:var(--app-ink)]">{{ __('Mis restaurantes') }}</h2>
            <p class="text-sm text-[color:var(--app-muted)]">Cambia la sucursal activa y, si eres propietario, crea nuevos locales bajo tu misma cuenta.</p>
        </div>
    </x-slot>

    <div class="system-page grid gap-6 xl:grid-cols-[24rem,1fr]">
        <section class="app-shell-panel rounded-3xl p-6">
            @if($canCreateRestaurants)
            <div class="mb-6">
                <span class="app-heading-chip">Nuevo local</span>
                <h3 class="mt-3 text-lg font-semibold text-[color:var(--app-ink)]">Agregar otro restaurante</h3>
                <p class="mt-1 text-sm text-[color:var(--app-muted)]">Crea otro restaurante bajo tu misma cuenta y luego cambia entre ellos cuando lo necesites.</p>
            </div>

                <form method="POST" action="{{ route('restaurants.store') }}" class="space-y-5">
                    @csrf

                    <div>
                        <x-input-label for="name" :value="__('Nombre del restaurante')" class="text-sm font-semibold text-slate-700" />
                        <x-text-input id="name" name="name" type="text" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" :value="old('name')" required autofocus />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>

                    <div>
                        <x-input-label for="slug" :value="__('Slug publico (opcional)')" class="text-sm font-semibold text-slate-700" />
                        <x-text-input id="slug" name="slug" type="text" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" :value="old('slug')" />
                        <p class="mt-1 text-xs text-slate-500">Si lo dejas vacio, se genera automaticamente.</p>
                        <x-input-error class="mt-2" :messages="$errors->get('slug')" />
                    </div>

                    <div>
                        <x-input-label for="whatsapp_number" :value="__('WhatsApp (opcional)')" class="text-sm font-semibold text-slate-700" />
                        <x-text-input id="whatsapp_number" name="whatsapp_number" type="text" class="mt-2 block w-full rounded-2xl border-[color:var(--app-stroke)] bg-white px-4 py-3 shadow-none focus:border-[color:var(--app-brand)] focus:ring-0" :value="old('whatsapp_number')" placeholder="+34 600 000 000" />
                        <x-input-error class="mt-2" :messages="$errors->get('whatsapp_number')" />
                    </div>

                    <x-primary-button class="w-full justify-center py-3 text-sm">
                        {{ __('Crear restaurante') }}
                    </x-primary-button>
                </form>
            @else
                <div class="space-y-4">
                    <span class="app-heading-chip">Sucursales asignadas</span>
                    <h3 class="text-lg font-semibold text-[color:var(--app-ink)]">Cambio de contexto</h3>
                    <p class="text-sm text-[color:var(--app-muted)]">Tu acceso a esta vista es solo para alternar entre las sucursales que te asignaron. La creación de nuevos locales sigue reservada al propietario.</p>
                </div>
            @endif
        </section>

        <section class="space-y-5">
            <div class="app-shell-panel-soft overflow-hidden rounded-3xl">
                <div class="px-6 py-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-muted)]">Contexto activo</p>
                        <h3 class="mt-1 text-2xl font-semibold text-[color:var(--app-ink)]">{{ $currentRestaurant?->name ?? 'Sin restaurante activo' }}</h3>
                        <p class="mt-1 text-sm text-[color:var(--app-muted)]">Todo el panel de menu, mesas, pedidos y reportes opera sobre este restaurante.</p>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                @forelse($restaurants as $restaurant)
                    <article class="rounded-3xl border {{ $currentRestaurant && $currentRestaurant->id === $restaurant->id ? 'border-[color:var(--app-brand)] bg-[color:var(--app-brand-soft)]' : 'border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.96),rgba(241,247,252,0.94))]' }} p-5 shadow-[0_14px_30px_rgba(20,53,96,0.07)]">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="truncate text-lg font-semibold text-[color:var(--app-ink)]">{{ $restaurant->name }}</h4>
                                    <span class="app-badge">{{ auth()->user()->restaurantRoleLabel($restaurant) }}</span>
                                    @if($currentRestaurant && $currentRestaurant->id === $restaurant->id)
                                        <span class="app-badge app-badge-brand">Activo</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm text-[color:var(--app-muted)]">/{{ 'm/'.$restaurant->slug }}</p>
                                <p class="mt-2 text-sm text-[color:var(--app-muted)]">{{ $restaurant->whatsapp_number ?: 'Sin WhatsApp configurado' }}</p>
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    @if($restaurant->managerAssignment?->user)
                                        <span class="app-badge app-badge-success">Gerente asignado</span>
                                        <p class="text-xs font-medium text-[color:var(--app-muted)]">{{ $restaurant->managerAssignment->user->name }}</p>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-[rgba(217,119,6,0.14)] px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-amber-700">Sin gerente asignado</span>
                                        <p class="text-xs font-medium text-amber-700">Asigna uno para completar la operacion de la sucursal.</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3 text-sm text-[color:var(--app-muted)]">
                            <div class="rounded-2xl bg-white/66 px-4 py-3">
                                <p class="text-xs uppercase tracking-[0.18em] text-[color:var(--app-muted)]/80">Menu</p>
                                <p class="mt-1 font-semibold text-[color:var(--app-ink)]">{{ $restaurant->categories_count }} categorias · {{ $restaurant->products_count }} productos</p>
                            </div>
                            <div class="rounded-2xl bg-white/66 px-4 py-3">
                                <p class="text-xs uppercase tracking-[0.18em] text-[color:var(--app-muted)]/80">Operacion</p>
                                <p class="mt-1 font-semibold text-[color:var(--app-ink)]">{{ $restaurant->tables_count }} mesas · {{ $restaurant->orders_count }} pedidos</p>
                            </div>
                        </div>

                        <div class="mt-5 flex flex-wrap gap-3">
                            @if(! $currentRestaurant || $currentRestaurant->id !== $restaurant->id)
                                <form method="POST" action="{{ route('restaurants.switch', $restaurant) }}">
                                    @csrf
                                    <x-primary-button>
                                        {{ __('Cambiar a este restaurante') }}
                                    </x-primary-button>
                                </form>
                            @endif
                            @if(auth()->user()->ownsRestaurant($restaurant))
                                <form method="POST" action="{{ route('restaurants.manager-replace', $restaurant) }}">
                                    @csrf
                                    <button type="submit" class="app-muted-btn">
                                        Reemplazar gerente
                                    </button>
                                </form>
                            @endif
                            <a href="{{ route('public.menu', $restaurant) }}" target="_blank" rel="noopener noreferrer" class="app-muted-btn">
                                Ver carta publica
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="rounded-3xl border border-dashed border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.96),rgba(241,247,252,0.94))] px-6 py-10 text-center text-sm text-[color:var(--app-muted)] md:col-span-2">
                        No tienes restaurantes registrados todavia. Crea el primero desde el formulario lateral.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>