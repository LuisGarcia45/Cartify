<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-[color:var(--app-ink)]">
                    {{ __('Panel administrativo') }}
                </h2>
                <p class="text-sm text-[color:var(--app-muted)]">Control global del sistema, usuarios y restaurantes.</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 py-8">
        <section class="overflow-hidden rounded-3xl border border-[color:var(--app-stroke)] bg-[linear-gradient(135deg,rgba(27,86,184,0.18),rgba(14,165,160,0.1),rgba(255,255,255,0.94))] shadow-[0_22px_48px_rgba(15,50,104,0.1)]">
            <div class="grid gap-6 px-6 py-7 lg:grid-cols-[1.6fr,1fr] lg:px-8">
                <div class="space-y-3">
                    <span class="inline-flex rounded-full border border-[rgba(27,86,184,0.2)] bg-white/85 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.24em] text-[color:var(--app-brand-deep)]">Admin del proyecto</span>
                    <h3 class="max-w-2xl text-2xl font-semibold text-[color:var(--app-ink)]">Gestiona restaurantes, propietarios y accesos desde una seccion separada del panel operativo.</h3>
                    <p class="max-w-2xl text-sm leading-6 text-[color:var(--app-muted)]">Desde aqui puedes dar de alta nuevas cuentas de restaurante, revisar el crecimiento de la plataforma y mantener controladas las cuentas activas.</p>
                </div>

                <div class="grid gap-3 rounded-3xl border border-white/70 bg-white/78 p-4 backdrop-blur">
                    <a href="{{ route('admin.restaurants.index') }}" class="rounded-2xl border border-[color:var(--app-stroke)] bg-[linear-gradient(135deg,rgba(255,255,255,0.98),rgba(226,238,252,0.9))] px-4 py-4 transition hover:-translate-y-0.5 hover:shadow-[0_16px_30px_rgba(15,50,104,0.1)]">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-brand)]">Gestion</p>
                        <p class="mt-1 text-base font-semibold text-[color:var(--app-ink)]">Crear y administrar restaurantes</p>
                        <p class="mt-1 text-sm text-[color:var(--app-muted)]">Alta directa de propietario y restaurante en un mismo flujo.</p>
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="rounded-2xl border border-[color:var(--app-stroke)] bg-[linear-gradient(135deg,rgba(255,255,255,0.98),rgba(229,246,245,0.9))] px-4 py-4 transition hover:-translate-y-0.5 hover:shadow-[0_16px_30px_rgba(15,50,104,0.1)]">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-accent)]">Usuarios</p>
                        <p class="mt-1 text-base font-semibold text-[color:var(--app-ink)]">Supervisar cuentas registradas</p>
                        <p class="mt-1 text-sm text-[color:var(--app-muted)]">Consulta propietarios, admins y cuentas sin restaurante asociado.</p>
                    </a>
                </div>
            </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="app-stat-card rounded-3xl p-5">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-brand)]">Admins</p>
                <p class="mt-3 text-3xl font-semibold text-[color:var(--app-ink)]">{{ $stats['admins'] }}</p>
                <p class="mt-2 text-sm text-[color:var(--app-muted)]">Cuentas con acceso total al sistema.</p>
            </article>
            <article class="app-stat-card rounded-3xl p-5">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-accent)]">Propietarios</p>
                <p class="mt-3 text-3xl font-semibold text-[color:var(--app-ink)]">{{ $stats['owners'] }}</p>
                <p class="mt-2 text-sm text-[color:var(--app-muted)]">Usuarios de restaurante registrados.</p>
            </article>
            <article class="app-stat-card rounded-3xl p-5">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-amber-700">Restaurantes</p>
                <p class="mt-3 text-3xl font-semibold text-[color:var(--app-ink)]">{{ $stats['restaurants'] }}</p>
                <p class="mt-2 text-sm text-[color:var(--app-muted)]">Locales activos en la plataforma.</p>
            </article>
            <article class="app-stat-card rounded-3xl p-5">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-brand-deep)]">Pedidos activos</p>
                <p class="mt-3 text-3xl font-semibold text-[color:var(--app-ink)]">{{ $stats['active_orders'] }}</p>
                <p class="mt-2 text-sm text-[color:var(--app-muted)]">Ordenes operativas pendientes de cierre.</p>
            </article>
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            <div class="overflow-hidden rounded-3xl border border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.98),rgba(238,245,255,0.94))] shadow-[0_18px_38px_rgba(15,50,104,0.08)]">
                <div class="border-b border-[color:var(--app-stroke)] px-6 py-4">
                    <h3 class="text-lg font-semibold text-[color:var(--app-ink)]">Ultimos restaurantes</h3>
                    <p class="text-sm text-[color:var(--app-muted)]">Revision rapida de altas recientes.</p>
                </div>
                <div class="divide-y divide-[color:var(--app-stroke)]">
                    @forelse($latestRestaurants as $restaurant)
                        <div class="flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-[color:var(--app-ink)]">{{ $restaurant->name }}</p>
                                <p class="text-sm text-[color:var(--app-muted)]">{{ $restaurant->user?->name ?? 'Sin propietario' }} · {{ $restaurant->user?->email ?? 'Sin email' }}</p>
                                <p class="mt-1 text-xs uppercase tracking-[0.18em] text-[color:var(--app-brand)]">/{{ 'm/'.$restaurant->slug }}</p>
                            </div>
                            <div class="flex gap-4 text-sm text-[color:var(--app-muted)]">
                                <span>{{ $restaurant->tables_count }} mesas</span>
                                <span>{{ $restaurant->orders_count }} pedidos</span>
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-8 text-sm text-[color:var(--app-muted)]">Aun no hay restaurantes registrados.</div>
                    @endforelse
                </div>
            </div>

            <div class="overflow-hidden rounded-3xl border border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.98),rgba(240,248,247,0.94))] shadow-[0_18px_38px_rgba(15,50,104,0.08)]">
                <div class="border-b border-[color:var(--app-stroke)] px-6 py-4">
                    <h3 class="text-lg font-semibold text-[color:var(--app-ink)]">Ultimos usuarios</h3>
                    <p class="text-sm text-[color:var(--app-muted)]">Resumen de cuentas creadas recientemente.</p>
                </div>
                <div class="divide-y divide-[color:var(--app-stroke)]">
                    @forelse($latestUsers as $user)
                        <div class="flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-[color:var(--app-ink)]">{{ $user->name }}</p>
                                <p class="text-sm text-[color:var(--app-muted)]">{{ $user->email }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $user->isAdmin() ? 'bg-[rgba(27,86,184,0.16)] text-[color:var(--app-brand-deep)]' : 'bg-[rgba(15,50,104,0.1)] text-[color:var(--app-ink)]' }}">
                                    {{ $user->accessLevelLabel() }}
                                </span>
                                @if(! $user->isAdmin())
                                    <span class="inline-flex rounded-full bg-[rgba(245,158,11,0.16)] px-3 py-1 text-xs font-semibold text-amber-700">{{ $user->accessLevelBlock() }}</span>
                                @endif
                                @if($user->restaurants_count > 0)
                                    <span class="inline-flex rounded-full bg-[rgba(35,132,95,0.15)] px-3 py-1 text-xs font-semibold text-emerald-700">{{ $user->restaurants_count }} {{ \Illuminate\Support\Str::plural('restaurante', $user->restaurants_count) }}</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-8 text-sm text-[color:var(--app-muted)]">Aun no hay usuarios registrados.</div>
                    @endforelse
                </div>
            </div>
        </section>
    </div>
</x-app-layout>